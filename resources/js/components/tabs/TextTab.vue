<template>
    <div class="text-tab">
        <div class="tt-form">
            <!-- Row 1: Template + Model -->
            <div class="tt-row tt-row--2">
                <div class="tt-field">
                    <label class="tt-label">Template</label>
                    <el-select v-model="template" class="tt-select">
                        <el-option v-for="t in templates" :key="t.value" :label="t.label" :value="t.value" />
                    </el-select>
                </div>
                <div class="tt-field">
                    <label class="tt-label">Model</label>
                    <ModelSelector v-model="model" :models="models" :loading="loadingModels" />
                </div>
            </div>

            <!-- Row 2: Style + add site name (seo only) -->
            <div class="tt-row tt-row--2">
                <div class="tt-field">
                    <label class="tt-label">Stil</label>
                    <el-select v-model="style" class="tt-select">
                        <el-option v-for="s in styles" :key="s.value" :label="s.label" :value="s.value" />
                    </el-select>
                </div>
                <div class="tt-field" style="justify-content: flex-end; align-items: flex-end;">
                    <label class="tt-label">&nbsp;</label>
                    <div class="tt-options">
                        <label v-if="template === 'seo_meta_title'" class="tt-checkbox">
                            <input v-model="addSiteName" type="checkbox">
                            Adaugă numele site-ului
                        </label>
                        <label class="tt-checkbox">
                            <input v-model="advanced" type="checkbox">
                            Opțiuni avansate
                        </label>
                    </div>
                </div>
            </div>

            <!-- Advanced: tokens + temperature -->
            <div v-if="advanced" class="tt-row tt-row--2">
                <div class="tt-field">
                    <label class="tt-label">Max tokens: <strong>{{ maxTokens }}</strong></label>
                    <input v-model.number="maxTokens" type="range" min="100" max="2000" step="50" class="tt-range">
                </div>
                <div class="tt-field">
                    <label class="tt-label">Temperatură: <strong>{{ temperature }}</strong></label>
                    <input v-model.number="temperature" type="range" min="0" max="2" step="0.1" class="tt-range">
                </div>
            </div>

            <!-- Prompt -->
            <div class="tt-field">
                <label class="tt-label">Prompt</label>
                <textarea
                    v-model="prompt"
                    class="tt-textarea"
                    rows="3"
                    :placeholder="promptPlaceholder"
                    @keydown.ctrl.enter="generate"
                    @keydown.meta.enter="generate"
                />
                <span class="tt-hint">Ctrl+Enter pentru a genera</span>
            </div>

            <!-- Generate button -->
            <button class="tt-btn-primary" :disabled="loading || !canGenerate" @click="generate">
                <svg v-if="loading" class="tt-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                {{ loading ? 'Se generează...' : 'Generează' }}
            </button>
        </div>

        <!-- Result -->
        <transition name="ai-fade">
            <div v-if="result" class="tt-result">
                <div class="tt-result-header">
                    <span class="tt-result-label">Rezultat</span>
                    <div class="tt-result-actions">
                        <span v-if="cost" class="tt-cost">-${{ formatCost(cost) }}</span>
                        <CopyButton :text="result" :show-label="true" />
                    </div>
                </div>
                <textarea v-model="result" class="tt-textarea tt-textarea--result" rows="6" />
            </div>
        </transition>

        <!-- Error -->
        <transition name="ai-fade">
            <div v-if="error" class="tt-error">{{ error }}</div>
        </transition>
    </div>
</template>

<script>
import ModelSelector from '../shared/ModelSelector.vue'
import CopyButton from '../shared/CopyButton.vue'

export default {
    components: { ModelSelector, CopyButton },

    props: {
        models: { type: Array, default: () => [] },
        loadingModels: { type: Boolean, default: false },
    },

    emits: ['cost'],

    data() {
        return {
            template: 'general',
            model: '',
            style: 'neutral',
            prompt: '',
            maxTokens: 500,
            temperature: 0.7,
            addSiteName: false,
            advanced: false,
            loading: false,
            result: '',
            error: '',
            cost: null,

            templates: [
                { value: 'general',             label: 'General' },
                { value: 'seo_meta_title',       label: 'SEO Meta Title' },
                { value: 'seo_meta_description', label: 'SEO Meta Description' },
                { value: 'social_media_post',    label: 'Post Social Media' },
                { value: 'article_title',        label: 'Titlu Articol' },
                { value: 'article_content',      label: 'Conținut Articol' },
                { value: 'button_name',          label: 'Buton / CTA' },
            ],

            styles: [
                { value: 'neutral',       label: 'Neutru, formal' },
                { value: 'persuasiv',     label: 'Persuasiv' },
                { value: 'conversational',label: 'Conversațional' },
                { value: 'profesional',   label: 'Profesional' },
                { value: 'tehnic',        label: 'Tehnic' },
                { value: 'creativ',       label: 'Creativ' },
                { value: 'seo-optimizat', label: 'SEO Optimizat' },
            ],
        }
    },

    computed: {
        canGenerate() {
            return this.model && this.prompt.trim()
        },

        promptPlaceholder() {
            const placeholders = {
                general:             'Descrie ce vrei să generezi...',
                seo_meta_title:      'Laptopuri gaming, procesoare Intel, livrare rapidă...',
                seo_meta_description:'Magazin online cu laptopuri gaming și accesorii...',
                social_media_post:   'Lansare colecție nouă de pantofi sport...',
                article_title:       'Tendințe în e-commerce 2025...',
                article_content:     'Cum să alegi cel mai bun laptop pentru gaming...',
                button_name:         'Adăugare produs în coș...',
            }
            return placeholders[this.template] || 'Introdu promptul...'
        },
    },

    watch: {
        models(val) {
            if (val.length && !this.model) {
                // Auto-select first model
                const first = val[0]?.options?.[0] || val[0]
                if (first) { this.model = first.id }
            }
        },
    },

    methods: {
        async generate() {
            if (!this.canGenerate || this.loading) { return }
            this.loading = true
            this.error   = ''
            this.result  = ''
            this.cost    = null

            try {
                const res = await Nova.request().post('/nova-vendor/nova-ai-studio/text/generate', {
                    template:     this.template,
                    model:        this.model,
                    prompt:       this.prompt,
                    style:        this.style,
                    max_tokens:   this.maxTokens,
                    temperature:  this.temperature,
                    add_site_name:this.addSiteName,
                })

                if (res.data.success) {
                    this.result = res.data.text
                    this.cost   = res.data.cost
                    if (res.data.cost) { this.$emit('cost', res.data.cost) }
                } else {
                    this.error = res.data.message || 'Eroare la generare.'
                }
            } catch (e) {
                this.error = e?.response?.data?.message || 'Eroare de conexiune.'
            } finally {
                this.loading = false
            }
        },

        formatCost(val) {
            return val < 0.001 ? val.toFixed(6) : val.toFixed(4)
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
</style>
