<template>
    <div class="image-tab">
        <div class="it-form">
            <!-- Model -->
            <div class="it-field">
                <label class="it-label">{{ __('Model') }}</label>
                <el-select v-model="model" filterable :teleported="false" :placeholder="__('Selectează model...')" :loading="loadingModels" class="it-select">
                    <el-option v-for="m in models" :key="m.id" :label="m.name" :value="m.id" />
                </el-select>
            </div>

            <!-- Aspect ratio + Size + Variants -->
            <div class="it-row it-row--3">
                <div class="it-field">
                    <label class="it-label">{{ __('Aspect ratio') }}</label>
                    <el-select v-model="aspectRatio" placeholder="Auto" class="it-select" :teleported="false" clearable>
                        <el-option v-for="r in aspectRatios" :key="r" :label="r" :value="r" />
                    </el-select>
                </div>
                <div class="it-field">
                    <label class="it-label">{{ __('Rezoluție') }}</label>
                    <el-select v-model="imageSize" placeholder="Auto" class="it-select" :teleported="false" clearable>
                        <el-option v-for="s in sizes" :key="s" :label="s" :value="s" />
                    </el-select>
                </div>
                <div class="it-field">
                    <label class="it-label">{{ __('Variante') }}</label>
                    <el-select v-model.number="variants" class="it-select" :teleported="false">
                        <el-option v-for="n in 4" :key="n" :label="n" :value="n" />
                    </el-select>
                </div>
            </div>

            <!-- Source images (max varies per model) -->
            <div class="it-field">
                <label class="it-label">{{ __('Imagini sursă') }} <span class="it-optional">({{ __('opțional — pentru image-to-image') }})</span>
                    <span v-if="sourceImages.length > 0" class="it-optional"> ({{ sourceImages.length }}/{{ maxSourceImages }})</span>
                </label>
                <div v-if="sourceImages.length > 0" class="it-source-grid">
                    <div v-for="(img, idx) in sourceImages" :key="idx" class="it-source-thumb">
                        <img :src="img" />
                        <button type="button" class="it-source-remove" @click="removeSourceImage(idx)">×</button>
                    </div>
                </div>
                <div
                    v-if="sourceImages.length < maxSourceImages"
                    class="it-dropzone"
                    @dragover.prevent
                    @drop.prevent="onDrop"
                    @click="$refs.fileInput.click()"
                >
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    <span>{{ __('Trage imaginea sau click pentru upload') }}</span>
                </div>
                <input ref="fileInput" type="file" accept="image/*" multiple style="display:none" @change="onFileChange" />
            </div>

            <!-- Prompt Template -->
            <div class="it-field">
                <label class="it-label">{{ __('Prompt Template') }} <span class="it-optional">({{ __('opțional') }})</span></label>
                <el-select
                    v-model="selectedPromptId"
                    class="it-select"
                    :teleported="false"
                    clearable
                    filterable
                    :placeholder="__('Selectează un prompt salvat...')"
                    @change="onPromptTemplateChange"
                >
                    <el-option v-for="p in savedPrompts" :key="p.id" :label="p.title" :value="p.id" />
                </el-select>
            </div>

            <!-- Prompt -->
            <div class="it-field">
                <label class="it-label">{{ __('Prompt') }}</label>
                <textarea
                    v-model="prompt"
                    class="it-textarea"
                    rows="3"
                    :placeholder="__('Descrie imaginea pe care vrei să o generezi...')"
                    @keydown.ctrl.enter="generate"
                    @keydown.meta.enter="generate"
                />
                <span class="it-hint">{{ __('Ctrl+Enter pentru a genera') }}</span>
            </div>

            <button class="it-btn-primary" :disabled="loading || !canGenerate" @click="generate">
                <svg v-if="loading" class="it-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                {{ loading ? __('Se generează... (poate dura 1-3 min)') : __('Generează imagine') }}
            </button>
        </div>

        <!-- Error -->
        <transition name="ai-fade">
            <div v-if="error" class="it-error">{{ error }}</div>
        </transition>

        <!-- Generated images gallery -->
        <transition name="ai-fade">
            <div v-if="generatedImages.length > 0" ref="gallery" class="it-gallery">
                <div class="it-gallery-header">
                    <span class="it-gallery-title">
                        {{ __('Imagini generate') }}
                        <span class="it-gallery-count">{{ generatedImages.length }}</span>
                    </span>
                    <button class="it-btn-danger" @click="clearAll">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        {{ __('Șterge toate') }}
                    </button>
                </div>

                <div class="it-grid">
                    <div
                        v-for="(img, index) in generatedImages"
                        :key="img.id"
                        class="it-card"
                        :class="{ 'it-card--new': img.isNew }"
                    >
                        <div class="it-card-img-wrap">
                            <img :src="img.url" class="it-card-img" loading="lazy" />

                            <!-- Overlay buttons -->
                            <div class="it-card-overlay">
                                <button class="it-overlay-btn" :title="__('Descarcă')" @click="downloadImage(img.url, img.id)">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                </button>
                                <button class="it-overlay-btn it-overlay-btn--remove" :title="__('Elimină')" @click="removeImage(img.id)">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                </button>
                            </div>

                            <!-- Badges -->
                            <span v-if="img.isNew" class="it-badge-new">{{ __('NOU') }}</span>
                            <span class="it-badge-index">#{{ generatedImages.length - index }}</span>
                        </div>

                        <div class="it-card-meta">
                            <div class="it-card-meta-row">
                                <span class="it-card-time">{{ formatTime(img.timestamp) }}</span>
                                <button
                                    v-if="img.prompt"
                                    type="button"
                                    class="it-card-prompt-btn"
                                    :class="{ 'is-active': activePromptId === img.id }"
                                    :title="__('Arată prompt')"
                                    @click.stop="togglePromptPopover(img.id)"
                                >
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                                </button>
                            </div>
                            <div class="it-card-meta-row it-card-meta-row--model">
                                <span class="it-card-model" :title="img.model">{{ shortModel(img.modelName || img.model) }}</span>
                                <span v-if="img.cost != null" class="it-card-cost">{{ formatCost(img.cost) }}</span>
                            </div>

                            <!-- Prompt popover -->
                            <transition name="ai-fade">
                                <div
                                    v-if="activePromptId === img.id"
                                    class="it-prompt-popover"
                                    @click.stop
                                >
                                    <div class="it-prompt-popover-header">
                                        <span class="it-prompt-popover-title">{{ __('Prompt') }}</span>
                                        <button
                                            type="button"
                                            class="it-prompt-popover-copy"
                                            :title="__('Copiază')"
                                            @click="copyPrompt(img.prompt)"
                                        >
                                            <svg v-if="copiedPromptId !== img.id" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                            <svg v-else width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                        </button>
                                        <button
                                            type="button"
                                            class="it-prompt-popover-close"
                                            :title="__('Închide')"
                                            @click="activePromptId = null"
                                        >
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                        </button>
                                    </div>
                                    <div class="it-prompt-popover-body">{{ img.prompt }}</div>
                                </div>
                            </transition>
                        </div>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>

<script>
import { ElSelect, ElOption } from 'element-plus'

export default {
    components: { ElSelect, ElOption },

    props: {
        models: { type: Array, default: () => [] },
        aspectRatios: { type: Array, default: () => [] },
        sizes: { type: Array, default: () => [] },
        loadingModels: { type: Boolean, default: false },
    },

    emits: ['cost'],

    data() {
        return {
            model: '',
            aspectRatio: '1:1',
            imageSize: '1K',
            variants: 1,
            prompt: '',
            sourceImages: [],
            loading: false,
            generatedImages: [],
            error: '',
            activePromptId: null,
            copiedPromptId: null,
            savedPrompts: [],
            selectedPromptId: null,
        }
    },

    computed: {
        canGenerate() {
            return this.model && this.prompt.trim()
        },
        maxSourceImages() {
            const m = this.models.find(x => x.id === this.model)
            const n = parseInt(m?.max_source_images, 10)
            return Number.isFinite(n) && n > 0 ? n : 3
        },
    },

    watch: {
        models: {
            handler(val) {
                if (val && val.length && !this.model) {
                    const preferred = val.find(m => m.id === 'google/gemini-3.1-flash-image-preview')
                    this.model = preferred?.id || val[0]?.id || ''
                }
            },
            immediate: true,
        },
        maxSourceImages(newMax) {
            if (this.sourceImages.length > newMax) {
                this.sourceImages = this.sourceImages.slice(0, newMax)
            }
        },
    },

    methods: {
        async loadPrompts() {
            try {
                const res = await Nova.request().get('/nova-vendor/nova-ai-studio/prompts?scope=image')
                if (res.data.success) { this.savedPrompts = res.data.prompts || [] }
            } catch (e) {
                console.error('Failed to load image prompts', e)
            }
        },

        onPromptTemplateChange(id) {
            const p = this.savedPrompts.find(x => x.id === id)
            if (p) { this.prompt = p.content }
        },

        onDrop(e) {
            const files = Array.from(e.dataTransfer.files).filter(f => f.type.startsWith('image/'))
            files.forEach(file => {
                if (this.sourceImages.length < this.maxSourceImages) { this.readFile(file) }
            })
        },

        onFileChange(e) {
            const files = Array.from(e.target.files)
            files.forEach(file => {
                if (this.sourceImages.length < this.maxSourceImages) { this.readFile(file) }
            })
            e.target.value = ''
        },

        readFile(file) {
            const reader = new FileReader()
            reader.onload = (e) => {
                if (this.sourceImages.length < this.maxSourceImages) {
                    this.sourceImages.push(e.target.result)
                }
            }
            reader.readAsDataURL(file)
        },

        removeSourceImage(index) {
            this.sourceImages.splice(index, 1)
        },

        async generate() {
            if (!this.canGenerate || this.loading) { return }
            this.loading = true
            this.error   = ''

            const variantCount = Math.max(1, Math.min(4, parseInt(this.variants, 10) || 1))
            const basePayload  = {
                model:         this.model,
                aspect_ratio:  this.aspectRatio || null,
                image_size:    this.imageSize   || null,
                source_images: this.sourceImages.length > 0 ? this.sourceImages : null,
            }

            // Deterministic image models (Gemini Flash Image) need real input variation per call,
            // not just a different seed parameter. Append a hidden variation hint to the prompt.
            const variationHints = [
                '',
                ' Vary the composition, camera angle and lighting from any previous attempt.',
                ' Try a different camera angle, color palette and material arrangement than before.',
                ' Offer an alternative layout with different camera perspective and mood.',
            ]

            const wasEmpty  = this.generatedImages.length === 0
            const modelName = this.currentModelName()
            const batchId   = Date.now()

            try {
                const results = await Promise.allSettled(
                    Array.from({ length: variantCount }, (_, i) => {
                        const variantPayload = {
                            ...basePayload,
                            prompt:      this.prompt + (variantCount > 1 ? (variationHints[i] || '') : ''),
                            seed:        variantCount > 1 ? Math.floor(Math.random() * 2_000_000_000) : undefined,
                            temperature: variantCount > 1 ? 0.9 : undefined,
                        }
                        return Nova.request().post('/nova-vendor/nova-ai-studio/image/generate', variantPayload)
                    })
                )

                const newCards = []
                const errors   = []
                let totalCost  = 0
                let cardSeq    = 0

                results.forEach((result, variantIdx) => {
                    if (result.status === 'rejected') {
                        errors.push(result.reason?.response?.data?.message || this.__('Eroare de conexiune.'))
                        return
                    }

                    const data = result.value.data
                    if (!data.success) {
                        errors.push(data.message || this.__('Eroare la generare.'))
                        return
                    }

                    const urls = Array.isArray(data.images) && data.images.length
                        ? data.images
                        : (data.image_url ? [data.image_url] : [])

                    if (urls.length === 0) { return }

                    const callCost     = data.cost ?? null
                    const perImageCost = callCost != null ? callCost / urls.length : null
                    if (callCost) { totalCost += callCost }

                    urls.forEach((url) => {
                        newCards.push({
                            id:        batchId + (++cardSeq),
                            batchId,
                            url,
                            prompt:    this.prompt,
                            model:     this.model,
                            modelName,
                            cost:      perImageCost,
                            timestamp: new Date(),
                            isNew:     true,
                            variant:   variantIdx + 1,
                            variantOf: variantCount,
                        })
                    })
                })

                if (newCards.length === 0) {
                    this.error = errors[0] || this.__('Modelul nu a returnat nicio imagine.')
                    return
                }

                // Clear "new" flag from previous batches
                this.generatedImages.forEach(img => { img.isNew = false })
                this.generatedImages = [...newCards, ...this.generatedImages]

                if (totalCost > 0) { this.$emit('cost', totalCost) }

                // Surface partial failures without blocking the successful images
                if (errors.length > 0) {
                    const okCount = newCards.length
                    this.error = `${okCount}/${variantCount} ${this.__('variante generate')}. ${errors[0]}`
                }

                this.$nextTick(() => {
                    if (wasEmpty && this.$refs.gallery) {
                        this.$refs.gallery.scrollIntoView({ behavior: 'smooth', block: 'start' })
                    }
                })
            } catch (e) {
                this.error = e?.response?.data?.message || this.__('Eroare de conexiune.')
            } finally {
                this.loading = false
            }
        },

        downloadImage(url, id) {
            const a = document.createElement('a')
            a.href = url
            a.download = `imagine-ai-${id}.png`
            document.body.appendChild(a)
            a.click()
            document.body.removeChild(a)
        },

        removeImage(id) {
            this.generatedImages = this.generatedImages.filter(img => img.id !== id)
        },

        clearAll() {
            this.generatedImages = []
        },

        formatTime(date) {
            if (!date) { return '' }
            return new Date(date).toLocaleTimeString('ro-RO', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
        },

        currentModelName() {
            const m = this.models.find(x => x.id === this.model)
            return m?.name || this.model
        },

        shortModel(label) {
            if (!label) { return '' }
            // Strip provider prefix (up to first "/") and common suffixes
            const noPrefix = label.includes('/') ? label.split('/').pop() : label
            return noPrefix.replace(/-image-preview$/i, '').replace(/-preview$/i, '')
        },

        formatCost(cost) {
            const n = parseFloat(cost)
            if (!isFinite(n) || n <= 0) { return '' }
            if (n < 0.0001) { return '<$0.0001' }
            return '$' + n.toFixed(4)
        },

        togglePromptPopover(id) {
            this.activePromptId = this.activePromptId === id ? null : id
        },

        copyPrompt(text) {
            if (!text) { return }
            const done = () => {
                this.copiedPromptId = this.activePromptId
                setTimeout(() => { this.copiedPromptId = null }, 1500)
            }
            if (navigator.clipboard?.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(() => {})
            } else {
                const ta = document.createElement('textarea')
                ta.value = text
                document.body.appendChild(ta)
                ta.select()
                try { document.execCommand('copy'); done() } catch (e) {}
                document.body.removeChild(ta)
            }
        },

        onDocumentClick() {
            if (this.activePromptId !== null) { this.activePromptId = null }
        },

        onDocumentKeydown(e) {
            if (e.key === 'Escape' && this.activePromptId !== null) { this.activePromptId = null }
        },
    },

    mounted() {
        document.addEventListener('click', this.onDocumentClick)
        document.addEventListener('keydown', this.onDocumentKeydown)
        this.loadPrompts()
    },

    activated() {
        // Refresh prompts when the tab is re-shown via KeepAlive,
        // so newly-created prompts from PromptsTab appear here.
        this.loadPrompts()
    },

    beforeUnmount() {
        document.removeEventListener('click', this.onDocumentClick)
        document.removeEventListener('keydown', this.onDocumentKeydown)
    },
}
</script>

<style scoped>
.image-tab { flex: 1; min-height: 0; overflow-y: auto; overflow-x: hidden; scrollbar-gutter: stable; scrollbar-width: thin; padding: 1.25rem; }
.image-tab > * + * { margin-top: 1rem; }
.image-tab::-webkit-scrollbar { width: 10px; }
.image-tab::-webkit-scrollbar-track { background: transparent; }
.image-tab::-webkit-scrollbar-thumb { background: var(--ai-border); border-radius: 5px; border: 2px solid transparent; background-clip: padding-box; }
.image-tab::-webkit-scrollbar-thumb:hover { background-color: var(--ai-text-faint); background-clip: padding-box; }
.it-form { display: flex; flex-direction: column; gap: 0.875rem; }
.it-row { display: grid; gap: 0.75rem; }
.it-row--2 { grid-template-columns: 1fr 1fr; }
.it-row--3 { grid-template-columns: 1fr 1fr 1fr; }
.it-field { display: flex; flex-direction: column; gap: 0.3rem; }
.it-label { font-size: 0.78rem; font-weight: 600; color: var(--ai-text-muted); text-transform: uppercase; letter-spacing: 0.04em; }
.it-optional { font-weight: 400; text-transform: none; letter-spacing: 0; }
.it-hint { font-size: 0.72rem; color: var(--ai-text-faint); }
.it-select { width: 100%; }

.it-source-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 8px; margin-bottom: 8px; }
.it-source-thumb { position: relative; border: 1px solid var(--ai-border); border-radius: 6px; overflow: hidden; aspect-ratio: 1; }
.it-source-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
.it-source-remove { position: absolute; top: 4px; right: 4px; width: 22px; height: 22px; border-radius: 50%; border: none; background: rgba(239, 68, 68, 0.9); color: #fff; font-size: 12px; line-height: 1; cursor: pointer; display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity .15s; }
.it-source-thumb:hover .it-source-remove { opacity: 1; }

.it-dropzone { border: 2px dashed var(--ai-border); border-radius: var(--ai-radius); padding: 1.25rem; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.5rem; cursor: pointer; color: var(--ai-text-muted); font-size: 0.82rem; min-height: 80px; transition: border-color .15s, background .15s; position: relative; text-align: center; }
.it-dropzone:hover { border-color: var(--ai-accent); background: var(--ai-accent-light); }

.it-textarea { width: 100%; padding: 0.6rem 0.75rem; border: 1px solid var(--ai-border); border-radius: var(--ai-radius-sm); background: var(--ai-bg-soft); color: var(--ai-text); font-size: 0.87rem; resize: vertical; transition: border-color .15s; font-family: inherit; box-sizing: border-box; }
.it-textarea:focus { outline: none; border-color: var(--ai-accent); }

.it-btn-primary { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.55rem 1.25rem; background: var(--ai-accent); color: white; border: none; border-radius: var(--ai-radius-sm); font-size: 0.875rem; font-weight: 600; cursor: pointer; transition: background .15s; align-self: flex-start; }
.it-btn-primary:hover:not(:disabled) { background: var(--ai-accent-hover); }
.it-btn-primary:disabled { opacity: 0.55; cursor: not-allowed; }

.it-btn-danger { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.65rem; background: transparent; color: var(--ai-red); border: 1px solid currentColor; border-radius: var(--ai-radius-sm); font-size: 0.78rem; cursor: pointer; transition: background .15s; }
.it-btn-danger:hover { background: #fee2e2; }
.dark .it-btn-danger:hover { background: #450a0a; }

@keyframes spin { to { transform: rotate(360deg); } }
.it-spin { animation: spin 0.7s linear infinite; }

/* Gallery */
.it-gallery { border: 1px solid var(--ai-border); border-radius: var(--ai-radius); overflow: hidden; }

.it-gallery-header { display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0.875rem; background: var(--ai-bg-soft); border-bottom: 1px solid var(--ai-border); }
.it-gallery-title { font-size: 0.78rem; font-weight: 600; color: var(--ai-text-muted); text-transform: uppercase; letter-spacing: 0.04em; display: flex; align-items: center; gap: 0.5rem; }
.it-gallery-count { display: inline-flex; align-items: center; justify-content: center; min-width: 20px; height: 20px; background: var(--ai-accent); color: white; border-radius: 10px; font-size: 0.72rem; font-weight: 700; padding: 0 5px; }

.it-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.875rem; padding: 0.875rem; background: var(--ai-bg); }

.it-card { border: 1px solid var(--ai-border); border-radius: var(--ai-radius-sm); overflow: hidden; background: var(--ai-bg-soft); transition: box-shadow .2s; }
.it-card:hover { box-shadow: var(--ai-shadow-md); }
.it-card--new { border-color: var(--ai-accent); }

.it-card-img-wrap { position: relative; background: var(--ai-bg-muted); width: 100%; padding-bottom: 100%; overflow: hidden; }
.it-card-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; display: block; background: var(--ai-bg-muted); }

.it-card-overlay { position: absolute; inset: 0; background: rgba(0,0,0,0); display: flex; align-items: center; justify-content: center; gap: 0.5rem; opacity: 0; transition: opacity .2s, background .2s; }
.it-card:hover .it-card-overlay { opacity: 1; background: rgba(0,0,0,.45); }

.it-overlay-btn { display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; background: white; color: #1f2937; border: none; border-radius: 50%; cursor: pointer; transition: transform .15s; }
.it-overlay-btn:hover { transform: scale(1.1); }
.it-overlay-btn--remove { background: #ef4444; color: white; }

.it-badge-new { position: absolute; top: 0.4rem; left: 0.4rem; background: var(--ai-accent); color: white; font-size: 0.65rem; font-weight: 700; padding: 0.15rem 0.4rem; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.05em; }
.it-badge-index { position: absolute; bottom: 0.4rem; right: 0.4rem; background: rgba(0,0,0,.55); color: white; font-size: 0.7rem; font-weight: 600; padding: 0.15rem 0.4rem; border-radius: 4px; }

.it-card-meta { position: relative; padding: 0.5rem 0.625rem; display: flex; flex-direction: column; gap: 0.25rem; }
.it-card-meta-row { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; min-width: 0; }
.it-card-time { font-size: 0.7rem; color: var(--ai-text-faint); }
.it-card-prompt-btn { display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; padding: 0; border: none; background: transparent; color: var(--ai-text-faint); border-radius: 4px; cursor: pointer; transition: color .15s, background .15s; }
.it-card-prompt-btn:hover, .it-card-prompt-btn.is-active { color: var(--ai-accent); background: var(--ai-accent-light); }
.it-card-model { font-size: 0.72rem; color: var(--ai-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; flex: 1; }
.it-card-cost { font-size: 0.72rem; font-weight: 600; color: var(--ai-text); white-space: nowrap; flex-shrink: 0; }

.it-prompt-popover { position: absolute; left: 0.5rem; right: 0.5rem; bottom: calc(100% + 0.35rem); z-index: 10; background: var(--ai-bg); border: 1px solid var(--ai-border); border-radius: var(--ai-radius-sm); box-shadow: var(--ai-shadow-md, 0 4px 12px rgba(0,0,0,.15)); overflow: hidden; }
.it-prompt-popover-header { display: flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.5rem; background: var(--ai-bg-soft); border-bottom: 1px solid var(--ai-border); }
.it-prompt-popover-title { flex: 1; font-size: 0.7rem; font-weight: 600; color: var(--ai-text-muted); text-transform: uppercase; letter-spacing: 0.04em; }
.it-prompt-popover-copy, .it-prompt-popover-close { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; padding: 0; border: none; background: transparent; color: var(--ai-text-muted); border-radius: 4px; cursor: pointer; transition: color .15s, background .15s; }
.it-prompt-popover-copy:hover, .it-prompt-popover-close:hover { color: var(--ai-text); background: var(--ai-bg-muted); }
.it-prompt-popover-body { padding: 0.5rem 0.625rem; font-size: 0.78rem; line-height: 1.4; color: var(--ai-text); white-space: pre-wrap; word-break: break-word; max-height: 180px; overflow-y: auto; }

.it-error { padding: 0.6rem 0.875rem; background: #fee2e2; border: 1px solid #fca5a5; border-radius: var(--ai-radius-sm); color: #991b1b; font-size: 0.82rem; }
.dark .it-error { background: #450a0a; border-color: #7f1d1d; color: #fca5a5; }
</style>
