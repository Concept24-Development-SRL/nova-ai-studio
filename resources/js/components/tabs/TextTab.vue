<template>
    <div class="text-tab">
        <div class="tt-form">
            <!-- Row 1: Model + Style -->
            <div class="tt-row tt-row--2">
                <div class="tt-field">
                    <label class="tt-label">{{ __('Model') }}</label>
                    <ModelSelector v-model="model" :models="models" :loading="loadingModels" />
                </div>
                <div class="tt-field">
                    <label class="tt-label">{{ __('Stil') }}</label>
                    <el-select v-model="style" class="tt-select" :teleported="false">
                        <el-option v-for="s in styles" :key="s.value" :label="s.label" :value="s.value" />
                    </el-select>
                </div>
            </div>

            <!-- Row 2: Prompt Template (from saved prompts) + Advanced toggle -->
            <div class="tt-row tt-row--2">
                <div class="tt-field">
                    <label class="tt-label">{{ __('Prompt Template') }}</label>
                    <el-select
                        v-model="selectedPromptId"
                        class="tt-select"
                        :teleported="false"
                        clearable
                        filterable
                        :placeholder="__('Selectează un prompt...')"
                        @change="onPromptTemplateChange"
                    >
                        <el-option
                            v-for="p in savedPrompts"
                            :key="p.id"
                            :label="p.title"
                            :value="p.id"
                        />
                    </el-select>
                </div>
                <div class="tt-field" style="justify-content: flex-end; align-items: flex-end;">
                    <label class="tt-label">&nbsp;</label>
                    <div class="tt-options">
                        <label class="tt-checkbox">
                            <input v-model="advanced" type="checkbox">
                            {{ __('Opțiuni avansate') }}
                        </label>
                    </div>
                </div>
            </div>

            <!-- Advanced: tokens + temperature -->
            <div v-if="advanced" class="tt-row tt-row--2">
                <div class="tt-field">
                    <label class="tt-label">{{ __('Max tokens') }}: <strong>{{ maxTokens }}</strong></label>
                    <input v-model.number="maxTokens" type="range" min="100" max="2000" step="50" class="tt-range">
                    <span class="tt-helper">{{ tokensHelperText }}</span>
                </div>
                <div class="tt-field">
                    <label class="tt-label">{{ __('Temperatură') }}: <strong>{{ temperature }}</strong></label>
                    <input v-model.number="temperature" type="range" min="0" max="2" step="0.1" class="tt-range">
                    <span class="tt-helper">{{ temperatureLabel }}</span>
                </div>
            </div>

            <!-- Prompt -->
            <div class="tt-field">
                <label class="tt-label">{{ __('Prompt') }}</label>
                <textarea
                    v-model="prompt"
                    class="tt-textarea"
                    rows="5"
                    :placeholder="__('Descrie ce vrei să generezi...')"
                    @keydown.ctrl.enter="generate"
                    @keydown.meta.enter="generate"
                />
                <span class="tt-hint">{{ __('Ctrl+Enter pentru a genera') }}</span>
            </div>

            <!-- Generate button -->
            <div class="tt-buttons-row">
                <button class="tt-btn-primary" :disabled="loading || !canGenerate" @click="generate">
                    <svg v-if="loading" class="tt-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                    <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                    {{ loading ? __('Se generează...') : __('Generează') }}
                </button>
            </div>
        </div>

        <!-- Result -->
        <transition name="ai-fade">
            <div v-if="generated" class="tt-result">
                <div class="tt-result-header">
                    <span class="tt-result-label">{{ __('Rezultat') }}</span>
                    <div class="tt-result-actions">
                        <span v-if="cost" class="tt-cost">-${{ formatCost(cost) }}</span>
                        <CopyButton :text="result" :show-label="true" />
                        <button class="tt-btn-save" @click="showSavePrompt = true" :title="__('Salvează ca prompt')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                        </button>
                    </div>
                </div>
                <textarea v-model="result" class="tt-textarea tt-textarea--result" rows="8" />
            </div>
        </transition>

        <!-- Translation -->
        <transition name="ai-fade">
            <div v-if="generated" class="tt-translate">
                <div class="tt-translate-header">
                    <span class="tt-result-label">{{ __('Traduce rezultatul') }}</span>
                </div>
                <div class="tt-translate-row">
                    <!-- Language multiselect -->
                    <el-select
                        v-model="translateLangs"
                        multiple
                        collapse-tags
                        collapse-tags-tooltip
                        :teleported="false"
                        class="tt-translate-multiselect"
                        :placeholder="__('Selectează limbi...')"
                    >
                        <el-option v-for="lang in translateLanguages" :key="lang.code" :value="lang.code" :label="lang.label" />
                    </el-select>

                    <!-- Translation model selector (grouped, exclude Perplexity like astrotranslatable) -->
                    <el-select
                        v-model="translateModel"
                        filterable
                        :teleported="false"
                        class="tt-translate-model"
                        :placeholder="__('Model...')"
                    >
                        <el-option-group
                            v-for="group in models.filter(g => g.label !== 'Perplexity')"
                            :key="group.label"
                            :label="group.label"
                        >
                            <el-option
                                v-for="opt in group.options"
                                :key="opt.id"
                                :value="opt.id"
                                :label="opt.name"
                            />
                        </el-option-group>
                    </el-select>

                    <button class="tt-translate-btn" :disabled="translating || !translateLangs.length || !translateModel" @click="translate">
                        <svg v-if="translating" class="tt-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                        <svg v-else width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 8 6 6"/><path d="m4 14 6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="m22 22-5-10-5 10"/><path d="M14 18h6"/></svg>
                        {{ translating ? __('Se traduce...') : __('Traduce') }}
                    </button>
                </div>
                <!-- Per-language results -->
                <div v-for="res in translatedResults" :key="res.lang" class="tt-translate-result">
                    <div class="tt-result-header">
                        <span class="tt-result-label">{{ res.langLabel }}</span>
                        <div class="tt-result-actions">
                            <span v-if="res.loading" class="tt-translating-badge">
                                <svg class="tt-spin" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                            </span>
                            <span v-if="res.cost" class="tt-cost">-${{ formatCost(res.cost) }}</span>
                            <CopyButton v-if="res.text" :text="res.text" :show-label="true" />
                        </div>
                    </div>
                    <div v-if="res.error" class="tt-error" style="margin:0.5rem 0.75rem">{{ res.error }}</div>
                    <el-input
                        v-else
                        v-model="res.text"
                        type="textarea"
                        :autosize="{ minRows: 3 }"
                        class="tt-translate-textarea"
                    />
                </div>
            </div>
        </transition>

        <!-- Error -->
        <transition name="ai-fade">
            <div v-if="error" class="tt-error">{{ error }}</div>
        </transition>

        <!-- Save as Prompt dialog -->
        <el-dialog v-model="showSavePrompt" :title="__('Salvează ca prompt')" width="400px" :append-to-body="false">
            <div class="tt-field">
                <label class="tt-label">{{ __('Titlu prompt') }}</label>
                <input v-model="savePromptTitle" class="tt-textarea" style="resize:none;height:auto" />
            </div>
            <template #footer>
                <button class="tt-btn-primary" @click="saveAsPrompt" :disabled="!savePromptTitle.trim()">{{ __('Salvează prompt') }}</button>
            </template>
        </el-dialog>
    </div>
</template>

<script>
import { ElSelect, ElOption, ElOptionGroup, ElInput, ElDialog } from 'element-plus'
import ModelSelector from '../shared/ModelSelector.vue'
import CopyButton from '../shared/CopyButton.vue'

export default {
    components: { ElSelect, ElOption, ElOptionGroup, ElInput, ElDialog, ModelSelector, CopyButton },

    props: {
        models: { type: Array, default: () => [] },
        loadingModels: { type: Boolean, default: false },
    },

    emits: ['cost'],

    data() {
        return {
            model: '',
            style: 'persuasiv',
            prompt: '',
            maxTokens: 500,
            temperature: 0.7,
            advanced: false,
            loading: false,
            result: '',
            generated: false,
            error: '',
            cost: null,
            savedPrompts: [],
            selectedPromptId: null,
            translateLangs: ['en'],
            translateModel: '',
            translating: false,
            translatedResults: [],
            showSavePrompt: false,
            savePromptTitle: '',
            translateLanguages: [
                { code: 'en', label: 'English' },
                { code: 'ro', label: 'Română' },
                { code: 'de', label: 'Deutsch' },
                { code: 'fr', label: 'Français' },
                { code: 'es', label: 'Español' },
                { code: 'it', label: 'Italiano' },
                { code: 'hu', label: 'Magyar' },
                { code: 'bg', label: 'Български' },
                { code: 'pl', label: 'Polski' },
                { code: 'nl', label: 'Nederlands' },
                { code: 'pt', label: 'Português' },
                { code: 'cs', label: 'Čeština' },
                { code: 'ru', label: 'Русский' },
                { code: 'tr', label: 'Türkçe' },
                { code: 'ar', label: 'العربية' },
                { code: 'zh', label: '中文' },
                { code: 'ja', label: '日本語' },
                { code: 'ko', label: '한국어' },
            ],

            styles: [
                { value: 'neutral',       label: this.__('Neutru, formal') },
                { value: 'persuasiv',     label: this.__('Persuasiv') },
                { value: 'conversational',label: this.__('Conversațional') },
                { value: 'profesional',   label: this.__('Profesional') },
                { value: 'tehnic',        label: this.__('Tehnic') },
                { value: 'creativ',       label: this.__('Creativ') },
                { value: 'seo-optimizat', label: this.__('SEO Optimizat') },
            ],
        }
    },

    computed: {
        canGenerate() {
            return this.model && this.prompt.trim()
        },

        translateLangLabel() {
            return this.translateLanguages.find(l => l.code === this.translateLangs[0])?.label || ''
        },

        tokensHelperText() {
            return this.__('tokens_helper')
                .replace(':count', this.maxTokens)
                .replace(':words', Math.round(this.maxTokens * 0.75))
        },

        temperatureLabel() {
            if (this.temperature <= 0.3) return this.__('temperature_helper_precise')
            if (this.temperature <= 0.7) return this.__('temperature_helper_balanced')
            if (this.temperature <= 1.2) return this.__('temperature_helper_creative')
            return this.__('temperature_helper_wild')
        },

    },

    watch: {
        models: {
            handler(val) {
                if (val && val.length) {
                    if (!this.model) {
                        this.selectDefaultModel(val)
                    }
                    if (!this.translateModel) {
                        this.selectDefaultTranslateModel(val)
                    }
                }
            },
            immediate: true,
            deep: true,
        },
    },

    mounted() {
        this.loadSavedPrompts()
    },

    methods: {
        async loadSavedPrompts() {
            try {
                const res = await Nova.request().get('/nova-vendor/nova-ai-studio/prompts?scope=text')
                if (res.data.success) { this.savedPrompts = res.data.prompts || [] }
            } catch (e) { console.error('Failed to load prompts', e) }
        },

        onPromptTemplateChange(id) {
            if (!id) { return }
            const p = this.savedPrompts.find(s => s.id === id)
            if (p) { this.prompt = p.content }
        },

        selectDefaultModel(models) {
            // Prefer latest GPT standard model (not mini) from OpenAI group
            let preferred = null
            for (const group of models) {
                if (group.label === 'OpenAI') {
                    preferred = group.options?.find(m => !m.id.includes('mini')) || group.options?.[0]
                    break
                }
            }
            this.model = preferred?.id || models[0]?.options?.[0]?.id || models[0]?.id || ''
        },

        selectDefaultTranslateModel(models) {
            // Exclude Perplexity (like astrotranslatable-ai); prefer Google Flash Lite
            const nonPerplexity = models.filter(g => g.label !== 'Perplexity')
            const allOptions    = nonPerplexity.flatMap(g => g.options || [])
            const flashLite     = allOptions.find(m => m.id.includes('google') && m.id.includes('flash') && m.id.includes('lite'))
            this.translateModel = flashLite?.id || allOptions[allOptions.length - 1]?.id || ''
        },

        async generate() {
            if (!this.canGenerate || this.loading) { return }
            this.loading   = true
            this.error     = ''
            this.result    = ''
            this.generated = false
            this.cost      = null

            try {
                const res = await Nova.request().post('/nova-vendor/nova-ai-studio/text/generate', {
                    template:    'general',
                    model:       this.model,
                    prompt:      this.prompt,
                    style:       this.style,
                    max_tokens:  this.maxTokens,
                    temperature: this.temperature,
                })

                if (res.data.success) {
                    this.result    = res.data.text
                    this.cost      = res.data.cost
                    this.generated = true
                    if (res.data.cost) { this.$emit('cost', res.data.cost) }
                } else {
                    this.error = res.data.message || this.__('Eroare la generare.')
                }
            } catch (e) {
                this.error = e?.response?.data?.message || this.__('Eroare de conexiune.')
            } finally {
                this.loading = false
            }
        },

        formatCost(val) {
            return val < 0.001 ? val.toFixed(6) : val.toFixed(4)
        },

        async translate() {
            if (this.translating || !this.translateLangs.length || !this.result.trim()) { return }
            this.translating = true

            // Pre-populate results with loading state (one per selected language)
            this.translatedResults = this.translateLangs.map(lang => ({
                lang,
                langLabel: this.translateLanguages.find(l => l.code === lang)?.label || lang,
                text: '',
                cost: null,
                error: '',
                loading: true,
            }))

            // Fire all translations in parallel
            await Promise.all(
                this.translateLangs.map(async (lang) => {
                    const idx = this.translatedResults.findIndex(r => r.lang === lang)
                    try {
                        const res = await Nova.request().post('/nova-vendor/nova-ai-studio/text/translate', {
                            text:        this.result,
                            model:       this.translateModel,
                            target_lang: lang,
                        })
                        if (res.data.success) {
                            this.translatedResults[idx].text    = res.data.text
                            this.translatedResults[idx].cost    = res.data.cost
                            if (res.data.cost) { this.$emit('cost', res.data.cost) }
                        } else {
                            this.translatedResults[idx].error = res.data.message || this.__('Eroare la traducere.')
                        }
                    } catch (e) {
                        this.translatedResults[idx].error = e?.response?.data?.message || this.__('Eroare de conexiune.')
                    } finally {
                        this.translatedResults[idx].loading = false
                    }
                })
            )

            this.translating = false
        },

        async saveAsPrompt() {
            if (!this.savePromptTitle.trim()) { return }
            try {
                await Nova.request().post('/nova-vendor/nova-ai-studio/prompts', {
                    title: this.savePromptTitle,
                    content: this.prompt,
                    for_chat: false,
                    for_text: true,
                    for_vision: false,
                    is_shared: false,
                })
                this.showSavePrompt = false
                this.savePromptTitle = ''
                await this.loadSavedPrompts()
            } catch (e) {
                console.error('Failed to save prompt', e)
            }
        },
    },
}
</script>

<style scoped>
.text-tab {
    flex: 1;
    overflow-y: auto;
    padding: 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.tt-form { display: flex; flex-direction: column; gap: 0.875rem; }

.tt-row { display: grid; gap: 0.75rem; }
.tt-row--2 { grid-template-columns: 1fr 1fr; }

.tt-field { display: flex; flex-direction: column; gap: 0.3rem; }

.tt-label {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--ai-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.tt-select { width: 100%; }

.tt-textarea {
    width: 100%;
    padding: 0.6rem 0.75rem;
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-sm);
    background: var(--ai-bg-soft);
    color: var(--ai-text);
    font-size: 0.87rem;
    resize: vertical;
    transition: border-color .15s;
    font-family: inherit;
    box-sizing: border-box;
}

.tt-textarea:focus { outline: none; border-color: var(--ai-accent); }
.tt-textarea--result { background: var(--ai-bg); min-height: 120px; }

.tt-hint { font-size: 0.72rem; color: var(--ai-text-faint); }

.tt-options { display: flex; flex-direction: column; gap: 0.3rem; }

.tt-checkbox {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.82rem;
    color: var(--ai-text-muted);
    cursor: pointer;
}

.tt-range {
    width: 100%;
    height: 4px;
    accent-color: var(--ai-accent);
}

.tt-btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.55rem 1.25rem;
    background: var(--ai-accent);
    color: white;
    border: none;
    border-radius: var(--ai-radius-sm);
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: background .15s, transform .1s;
    align-self: flex-start;
}

.tt-btn-primary:hover:not(:disabled) { background: var(--ai-accent-hover); }
.tt-btn-primary:active:not(:disabled) { transform: scale(0.98); }
.tt-btn-primary:disabled { opacity: 0.55; cursor: not-allowed; }

@keyframes spin { to { transform: rotate(360deg); } }
.tt-spin { animation: spin 0.7s linear infinite; }

.tt-result {
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius);
    overflow: hidden;
    background: var(--ai-bg);
}

.tt-result-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.5rem 0.75rem;
    background: var(--ai-bg-soft);
    border-bottom: 1px solid var(--ai-border);
}

.tt-result-label { font-size: 0.78rem; font-weight: 600; color: var(--ai-text-muted); text-transform: uppercase; letter-spacing: 0.04em; }
.tt-result-actions { display: flex; align-items: center; gap: 0.5rem; }
.tt-cost { font-size: 0.75rem; color: var(--ai-red); font-weight: 500; }

.tt-error {
    padding: 0.6rem 0.875rem;
    background: #fee2e2;
    border: 1px solid #fca5a5;
    border-radius: var(--ai-radius-sm);
    color: #991b1b;
    font-size: 0.82rem;
}

.dark .tt-error { background: #450a0a; border-color: #7f1d1d; color: #fca5a5; }

.tt-helper { font-size: 0.72rem; color: var(--ai-accent); font-style: italic; margin-top: 0.2rem; line-height: 1.4; }

.tt-buttons-row { display: flex; gap: 0.5rem; align-items: center; }

.tt-btn-save {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border: none;
    background: transparent;
    color: var(--ai-text-muted);
    border-radius: var(--ai-radius-sm);
    cursor: pointer;
    transition: background 0.15s, color 0.15s;
}

.tt-btn-save:hover { background: var(--ai-bg-muted); color: var(--ai-accent); }

/* ─── Translation section ─── */
.tt-translate {
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius);
    overflow: hidden;
    background: var(--ai-bg);
}

.tt-translate-header {
    padding: 0.5rem 0.75rem;
    background: var(--ai-bg-soft);
    border-bottom: 1px solid var(--ai-border);
}

.tt-translate-row {
    display: flex;
    gap: 0.5rem;
    align-items: center;
    padding: 0.65rem 0.75rem;
}

.tt-translate-multiselect {
    flex: 1;
    min-width: 0;
}

.tt-translate-model {
    width: 180px;
    flex-shrink: 0;
}

.tt-translate-textarea {
    display: block;
    margin: 0;
}

/* Remove el-input border from the translate result area so it blends in */
.tt-translate-result .el-textarea__inner {
    border: none;
    border-radius: 0;
    padding: 0.6rem 0.75rem;
    background: var(--ai-bg);
    color: var(--ai-text);
    font-size: 0.87rem;
    font-family: inherit;
    resize: none;
}

.tt-translating-badge {
    display: inline-flex;
    align-items: center;
    color: var(--ai-text-faint);
}

.tt-translate-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.4rem 0.9rem;
    background: var(--ai-accent);
    color: white;
    border: none;
    border-radius: var(--ai-radius-sm);
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: background 0.15s;
    flex-shrink: 0;
}

.tt-translate-btn:hover:not(:disabled) { background: var(--ai-accent-hover); }
.tt-translate-btn:disabled { opacity: 0.55; cursor: not-allowed; }

.tt-translate-result { border-top: 1px solid var(--ai-border); }
</style>
