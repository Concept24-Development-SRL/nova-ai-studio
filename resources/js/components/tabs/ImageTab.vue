<template>
    <div class="image-tab">
        <div class="it-form">
            <!-- Model -->
            <div class="it-field">
                <label class="it-label">Model</label>
                <el-select v-model="model" filterable placeholder="Selectează model..." :loading="loadingModels" class="it-select">
                    <el-option v-for="m in models" :key="m.id" :label="m.name" :value="m.id" />
                </el-select>
            </div>

            <!-- Aspect ratio + Size -->
            <div class="it-row it-row--2">
                <div class="it-field">
                    <label class="it-label">Aspect ratio</label>
                    <el-select v-model="aspectRatio" placeholder="Auto" class="it-select" clearable>
                        <el-option v-for="r in aspectRatios" :key="r" :label="r" :value="r" />
                    </el-select>
                </div>
                <div class="it-field">
                    <label class="it-label">Rezoluție</label>
                    <el-select v-model="imageSize" placeholder="Auto" class="it-select" clearable>
                        <el-option v-for="s in sizes" :key="s" :label="s" :value="s" />
                    </el-select>
                </div>
            </div>

            <!-- Source image -->
            <div class="it-field">
                <label class="it-label">Imagine sursă <span class="it-optional">(opțional — pentru image-to-image)</span></label>
                <div
                    class="it-dropzone"
                    :class="{ 'it-dropzone--over': dragOver, 'it-dropzone--filled': sourcePreview }"
                    @dragover.prevent="dragOver = true"
                    @dragleave="dragOver = false"
                    @drop.prevent="onDrop"
                    @click="$refs.fileInput.click()"
                >
                    <img v-if="sourcePreview" :src="sourcePreview" class="it-preview-img" />
                    <template v-else>
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        <span>Trage imaginea sau click pentru upload</span>
                    </template>
                    <button v-if="sourcePreview" class="it-clear-img" @click.stop="clearSource">×</button>
                </div>
                <input ref="fileInput" type="file" accept="image/*" style="display:none" @change="onFileChange" />
            </div>

            <!-- Prompt -->
            <div class="it-field">
                <label class="it-label">Prompt</label>
                <textarea
                    v-model="prompt"
                    class="it-textarea"
                    rows="3"
                    placeholder="Descrie imaginea pe care vrei să o generezi..."
                    @keydown.ctrl.enter="generate"
                    @keydown.meta.enter="generate"
                />
            </div>

            <button class="it-btn-primary" :disabled="loading || !canGenerate" @click="generate">
                <svg v-if="loading" class="it-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                {{ loading ? 'Se generează... (poate dura 1-3 min)' : 'Generează imagine' }}
            </button>
        </div>

        <!-- Result image -->
        <transition name="ai-fade">
            <div v-if="resultImage" class="it-result">
                <div class="it-result-header">
                    <span class="it-result-label">Imagine generată</span>
                    <div class="it-result-actions">
                        <span v-if="cost" class="it-cost">-${{ formatCost(cost) }}</span>
                        <a :href="resultImage" download="generated.png" class="it-download-btn">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Descarcă
                        </a>
                    </div>
                </div>
                <div class="it-result-body">
                    <img :src="resultImage" class="it-generated-img" />
                </div>
            </div>
        </transition>

        <transition name="ai-fade">
            <div v-if="error" class="it-error">{{ error }}</div>
        </transition>
    </div>
</template>

<script>
export default {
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
            aspectRatio: '',
            imageSize: '',
            prompt: '',
            sourceImage: null,
            sourcePreview: null,
            dragOver: false,
            loading: false,
            resultImage: null,
            error: '',
            cost: null,
        }
    },

    computed: {
        canGenerate() {
            return this.model && this.prompt.trim()
        },
    },

    watch: {
        models(val) {
            if (val.length && !this.model) {
                this.model = val[0]?.id || ''
            }
        },
    },

    methods: {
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
            const reader = new FileReader()
            reader.onload = (e) => {
                this.sourceImage   = e.target.result
                this.sourcePreview = e.target.result
            }
            reader.readAsDataURL(file)
        },

        clearSource() {
            this.sourceImage   = null
            this.sourcePreview = null
            this.$refs.fileInput.value = ''
        },

        async generate() {
            if (!this.canGenerate || this.loading) { return }
            this.loading     = true
            this.error       = ''
            this.resultImage = null
            this.cost        = null

            try {
                const res = await Nova.request().post('/nova-vendor/nova-ai-studio/image/generate', {
                    model:        this.model,
                    prompt:       this.prompt,
                    aspect_ratio: this.aspectRatio || null,
                    image_size:   this.imageSize   || null,
                    source_image: this.sourceImage || null,
                })

                if (res.data.success) {
                    this.resultImage = res.data.image_url
                    this.cost        = res.data.cost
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
.image-tab { flex: 1; overflow-y: auto; padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem; }
.it-form { display: flex; flex-direction: column; gap: 0.875rem; }
.it-row { display: grid; gap: 0.75rem; }
.it-row--2 { grid-template-columns: 1fr 1fr; }
.it-field { display: flex; flex-direction: column; gap: 0.3rem; }
.it-label { font-size: 0.78rem; font-weight: 600; color: var(--ai-text-muted); text-transform: uppercase; letter-spacing: 0.04em; }
.it-optional { font-weight: 400; text-transform: none; letter-spacing: 0; }
.it-select { width: 100%; }

.it-dropzone {
    border: 2px dashed var(--ai-border);
    border-radius: var(--ai-radius);
    padding: 1.25rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    cursor: pointer;
    color: var(--ai-text-muted);
    font-size: 0.82rem;
    min-height: 80px;
    transition: border-color .15s, background .15s;
    position: relative;
    text-align: center;
}
.it-dropzone:hover, .it-dropzone--over { border-color: var(--ai-accent); background: var(--ai-accent-light); }
.it-dropzone--filled { padding: 0.5rem; }

.it-preview-img { max-height: 120px; max-width: 100%; border-radius: var(--ai-radius-sm); object-fit: contain; }

.it-clear-img {
    position: absolute;
    top: 0.4rem;
    right: 0.4rem;
    width: 22px;
    height: 22px;
    background: rgba(0,0,0,.6);
    color: white;
    border: none;
    border-radius: 50%;
    font-size: 14px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
}

.it-textarea { width: 100%; padding: 0.6rem 0.75rem; border: 1px solid var(--ai-border); border-radius: var(--ai-radius-sm); background: var(--ai-bg-soft); color: var(--ai-text); font-size: 0.87rem; resize: vertical; transition: border-color .15s; font-family: inherit; box-sizing: border-box; }
.it-textarea:focus { outline: none; border-color: var(--ai-accent); }

.it-btn-primary { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.55rem 1.25rem; background: var(--ai-accent); color: white; border: none; border-radius: var(--ai-radius-sm); font-size: 0.875rem; font-weight: 600; cursor: pointer; transition: background .15s; align-self: flex-start; }
.it-btn-primary:hover:not(:disabled) { background: var(--ai-accent-hover); }
.it-btn-primary:disabled { opacity: 0.55; cursor: not-allowed; }

@keyframes spin { to { transform: rotate(360deg); } }
.it-spin { animation: spin 0.7s linear infinite; }

.it-result { border: 1px solid var(--ai-border); border-radius: var(--ai-radius); overflow: hidden; }
.it-result-header { display: flex; align-items: center; justify-content: space-between; padding: 0.5rem 0.75rem; background: var(--ai-bg-soft); border-bottom: 1px solid var(--ai-border); }
.it-result-label { font-size: 0.78rem; font-weight: 600; color: var(--ai-text-muted); text-transform: uppercase; letter-spacing: 0.04em; }
.it-result-actions { display: flex; align-items: center; gap: 0.5rem; }
.it-cost { font-size: 0.75rem; color: var(--ai-red); font-weight: 500; }
.it-result-body { padding: 1rem; display: flex; justify-content: center; background: var(--ai-bg); }
.it-generated-img { max-width: 100%; max-height: 400px; border-radius: var(--ai-radius-sm); box-shadow: var(--ai-shadow-md); }

.it-download-btn { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.3rem 0.65rem; border-radius: var(--ai-radius-sm); border: 1px solid var(--ai-border); background: var(--ai-bg); color: var(--ai-text-muted); font-size: 0.78rem; cursor: pointer; text-decoration: none; transition: background .15s, color .15s; }
.it-download-btn:hover { background: var(--ai-bg-muted); color: var(--ai-text); }

.it-error { padding: 0.6rem 0.875rem; background: #fee2e2; border: 1px solid #fca5a5; border-radius: var(--ai-radius-sm); color: #991b1b; font-size: 0.82rem; }
.dark .it-error { background: #450a0a; border-color: #7f1d1d; color: #fca5a5; }
</style>
