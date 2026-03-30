<template>
    <div class="vision-tab">
        <div class="vt-form">
            <!-- Model -->
            <div class="vt-field">
                <label class="vt-label">{{ __('Model Vision') }}</label>
                <ModelSelector v-model="model" :models="models" :loading="loadingModels" />
            </div>

            <!-- Upload image -->
            <div class="vt-field">
                <label class="vt-label">{{ __('Imaginea de analizat') }}</label>
                <div
                    class="vt-dropzone"
                    :class="{ 'vt-dropzone--over': dragOver, 'vt-dropzone--filled': imagePreview }"
                    @dragover.prevent="dragOver = true"
                    @dragleave="dragOver = false"
                    @drop.prevent="onDrop"
                    @click="$refs.fileInput.click()"
                >
                    <img v-if="imagePreview" :src="imagePreview" class="vt-preview-img" />
                    <template v-else>
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span>{{ __('Trage imaginea sau click pentru upload') }}</span>
                        <span class="vt-dropzone-hint">{{ __('Max 10MB — JPEG, PNG, WebP, GIF') }}</span>
                    </template>
                    <button v-if="imagePreview" class="vt-clear-img" @click.stop="clearImage">×</button>
                </div>
                <input ref="fileInput" type="file" accept="image/*" style="display:none" @change="onFileChange" />
            </div>

            <!-- Max tokens slider -->
            <div class="vt-field">
                <label class="vt-label">{{ __('Lungime descriere') }}: <strong>{{ maxTokens }} {{ __('tokens') }}</strong></label>
                <input v-model.number="maxTokens" type="range" min="100" max="4000" step="100" class="vt-range">
                <div class="vt-range-labels">
                    <span>{{ __('Scurt') }}</span><span>{{ __('Mediu') }}</span><span>{{ __('Detaliat') }}</span>
                </div>
                <span class="vt-helper">{{ visionTokensHelperText }}</span>
            </div>

            <!-- Prompt Template -->
            <div class="vt-field">
                <label class="vt-label">{{ __('Prompt Template') }}</label>
                <el-select
                    v-model="selectedPromptId"
                    class="vt-select"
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

            <!-- Prompt -->
            <div class="vt-field">
                <label class="vt-label">{{ __('Prompt personalizat') }} <span class="vt-optional">({{ __('opțional') }})</span></label>
                <textarea
                    v-model="prompt"
                    class="vt-textarea"
                    rows="3"
                    :placeholder="__('Descrie imaginea în detaliu. Concentrează-te pe detaliile tehnice, formă, culoare, materiale vizibile, caracteristici estetice...')"
                />
            </div>

            <button class="vt-btn-primary" :disabled="loading || !canAnalyze" @click="analyze">
                <svg v-if="loading" class="vt-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                {{ loading ? __('Se analizează...') : __('Analizează imaginea') }}
            </button>
        </div>

        <!-- Result -->
        <transition name="ai-fade">
            <div v-if="analysis" class="vt-result">
                <div class="vt-result-header">
                    <span class="vt-result-label">{{ __('Descriere imagine') }}</span>
                    <div class="vt-result-actions">
                        <span v-if="cost" class="vt-cost">-${{ formatCost(cost) }}</span>
                        <CopyButton :text="analysis" :show-label="true" />
                    </div>
                </div>
                <div class="vt-result-body">
                    <textarea v-model="analysis" class="vt-textarea vt-textarea--result" rows="16" />
                </div>
            </div>
        </transition>

        <transition name="ai-fade">
            <div v-if="error" class="vt-error">{{ error }}</div>
        </transition>
    </div>
</template>

<script>
import { ElSelect, ElOption } from 'element-plus'
import ModelSelector from '../shared/ModelSelector.vue'
import CopyButton from '../shared/CopyButton.vue'

export default {
    components: { ElSelect, ElOption, ModelSelector, CopyButton },

    props: {
        models: { type: Array, default: () => [] },
        loadingModels: { type: Boolean, default: false },
    },

    emits: ['cost'],

    data() {
        return {
            model: '',
            imageData: null,
            imagePreview: null,
            dragOver: false,
            maxTokens: 1000,
            prompt: '',
            savedPrompts: [],
            selectedPromptId: null,
            loading: false,
            analysis: '',
            error: '',
            cost: null,
        }
    },

    computed: {
        canAnalyze() {
            return this.model && this.imageData
        },

        visionTokensHelperText() {
            return this.__('vision_tokens_helper')
                .replace(':count', this.maxTokens)
                .replace(':chars', Math.round(this.maxTokens * 3.5))
                .replace(':words', Math.round(this.maxTokens * 0.75))
        },
    },

    watch: {
        models: {
            handler(val) {
                if (val && val.length && !this.model) {
                    const first = val[0]?.options?.[0] || val[0]
                    if (first) { this.model = first.id }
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
                const res = await Nova.request().get('/nova-vendor/nova-ai-studio/prompts?scope=vision')
                if (res.data.success) { this.savedPrompts = res.data.prompts || [] }
            } catch (e) { console.error('Failed to load prompts', e) }
        },

        onPromptTemplateChange(id) {
            if (!id) { return }
            const p = this.savedPrompts.find(s => s.id === id)
            if (p) { this.prompt = p.content }
        },

        onDrop(e) {
            this.dragOver = false
            const file = e.dataTransfer.files[0]
            if (file && file.type.startsWith('image/')) { this.readFile(file) }
        },

        onFileChange(e) {
            const file = e.target.files[0]
            if (file) { this.readFile(file) }
        },

        readFile(file) {
            if (file.size > 10 * 1024 * 1024) {
                this.error = this.__('Imaginea depășește 10MB.')
                return
            }
            const reader = new FileReader()
            reader.onload = (e) => {
                this.imageData    = e.target.result
                this.imagePreview = e.target.result
                this.error        = ''
            }
            reader.readAsDataURL(file)
        },

        clearImage() {
            this.imageData    = null
            this.imagePreview = null
            this.$refs.fileInput.value = ''
        },

        async analyze() {
            if (!this.canAnalyze || this.loading) { return }
            this.loading  = true
            this.error    = ''
            this.analysis = ''
            this.cost     = null

            try {
                const res = await Nova.request().post('/nova-vendor/nova-ai-studio/vision/analyze', {
                    model:      this.model,
                    image:      this.imageData,
                    prompt:     this.prompt || null,
                    max_tokens: this.maxTokens,
                })

                if (res.data.success) {
                    this.analysis = res.data.analysis
                    this.cost     = res.data.cost
                    if (res.data.cost) { this.$emit('cost', res.data.cost) }
                } else {
                    this.error = res.data.message || this.__('Eroare la analiză.')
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
    },
}
</script>

<style scoped>
.vision-tab { flex: 1; overflow-y: auto; padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem; }
.vt-form { display: flex; flex-direction: column; gap: 0.875rem; }
.vt-field { display: flex; flex-direction: column; gap: 0.3rem; }
.vt-label { font-size: 0.78rem; font-weight: 600; color: var(--ai-text-muted); text-transform: uppercase; letter-spacing: 0.04em; }
.vt-optional { font-weight: 400; text-transform: none; letter-spacing: 0; }

.vt-dropzone { border: 2px dashed var(--ai-border); border-radius: var(--ai-radius); padding: 2rem 1.5rem; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.5rem; cursor: pointer; color: var(--ai-text-muted); font-size: 0.82rem; min-height: 110px; transition: border-color .15s, background .15s; position: relative; text-align: center; }
.vt-dropzone:hover, .vt-dropzone--over { border-color: var(--ai-accent); background: var(--ai-accent-light); }
.vt-dropzone--filled { padding: 0.75rem; }
.vt-dropzone-hint { font-size: 0.72rem; color: var(--ai-text-faint); }
.vt-preview-img { max-height: 160px; max-width: 100%; border-radius: var(--ai-radius-sm); object-fit: contain; }
.vt-clear-img { position: absolute; top: 0.4rem; right: 0.4rem; width: 22px; height: 22px; background: rgba(0,0,0,.6); color: white; border: none; border-radius: 50%; font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; }

.vt-range { width: 100%; height: 4px; accent-color: var(--ai-accent); }
.vt-range-labels { display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--ai-text-faint); margin-top: 0.2rem; }

.vt-textarea { width: 100%; padding: 0.6rem 0.75rem; border: 1px solid var(--ai-border); border-radius: var(--ai-radius-sm); background: var(--ai-bg-soft); color: var(--ai-text); font-size: 0.87rem; resize: vertical; transition: border-color .15s; font-family: inherit; box-sizing: border-box; }
.vt-textarea:focus { outline: none; border-color: var(--ai-accent); }
.vt-textarea--result { background: var(--ai-bg); min-height: 280px; }

.vt-btn-primary { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.55rem 1.25rem; background: var(--ai-accent); color: white; border: none; border-radius: var(--ai-radius-sm); font-size: 0.875rem; font-weight: 600; cursor: pointer; transition: background .15s; align-self: flex-start; }
.vt-btn-primary:hover:not(:disabled) { background: var(--ai-accent-hover); }
.vt-btn-primary:disabled { opacity: 0.55; cursor: not-allowed; }
@keyframes spin { to { transform: rotate(360deg); } }
.vt-spin { animation: spin 0.7s linear infinite; }

.vt-result { border: 1px solid var(--ai-border); border-radius: var(--ai-radius); overflow: hidden; }
.vt-result-header { display: flex; align-items: center; justify-content: space-between; padding: 0.5rem 0.75rem; background: var(--ai-bg-soft); border-bottom: 1px solid var(--ai-border); }
.vt-result-label { font-size: 0.78rem; font-weight: 600; color: var(--ai-text-muted); text-transform: uppercase; letter-spacing: 0.04em; }
.vt-result-actions { display: flex; align-items: center; gap: 0.5rem; }
.vt-cost { font-size: 0.75rem; color: var(--ai-red); font-weight: 500; }
.vt-result-body { padding: 0.75rem; background: var(--ai-bg); }

.vt-error { padding: 0.6rem 0.875rem; background: #fee2e2; border: 1px solid #fca5a5; border-radius: var(--ai-radius-sm); color: #991b1b; font-size: 0.82rem; }
.dark .vt-error { background: #450a0a; border-color: #7f1d1d; color: #fca5a5; }

.vt-helper { font-size: 0.72rem; color: var(--ai-accent); font-style: italic; margin-top: 0.25rem; line-height: 1.4; }
.vt-select { width: 100%; }
</style>
