<template>
    <div class="video-tab">
        <div class="vt-form">
            <!-- Model -->
            <div class="vt-field">
                <label class="vt-label">{{ __('Model') }}</label>
                <el-select v-model="model" filterable :teleported="false" :placeholder="__('Selectează model...')" class="vt-select">
                    <el-option v-for="m in models" :key="m.id" :label="m.name" :value="m.id" />
                </el-select>
            </div>

            <!-- Duration + Resolution + Aspect Ratio -->
            <div class="vt-row vt-row--3">
                <div class="vt-field">
                    <label class="vt-label">{{ __('Durată') }}</label>
                    <el-select v-model="duration" :teleported="false" :placeholder="__('Selectează...')" class="vt-select">
                        <el-option v-for="d in availableDurations" :key="d" :label="d + 's'" :value="d" />
                    </el-select>
                </div>
                <div class="vt-field">
                    <label class="vt-label">{{ __('Rezoluție') }}</label>
                    <el-select v-model="resolution" :teleported="false" placeholder="Auto" class="vt-select" clearable>
                        <el-option v-for="r in availableResolutions" :key="r" :label="r" :value="r" />
                    </el-select>
                </div>
                <div class="vt-field">
                    <label class="vt-label">{{ __('Aspect ratio') }}</label>
                    <el-select v-model="aspectRatio" :teleported="false" placeholder="Auto" class="vt-select" clearable>
                        <el-option v-for="a in availableAspectRatios" :key="a" :label="a" :value="a" />
                    </el-select>
                </div>
            </div>

            <!-- Generate audio toggle -->
            <div v-if="selectedModelConfig && selectedModelConfig.supports_audio" class="vt-field vt-field--inline">
                <label class="vt-toggle">
                    <input type="checkbox" v-model="generateAudio" />
                    <span class="vt-toggle-slider"></span>
                </label>
                <span class="vt-toggle-label">{{ __('Generare audio') }}</span>
            </div>

            <!-- Input reference image (optional) -->
            <div class="vt-field">
                <label class="vt-label">
                    {{ __('Imagine referință') }}
                    <span class="vt-optional">({{ __('opțional — pentru image-to-video') }})</span>
                    <span v-if="inputReferences.length > 0" class="vt-optional"> ({{ inputReferences.length }}/{{ maxInputReferences }})</span>
                </label>
                <div v-if="inputReferences.length > 0" class="vt-source-grid">
                    <div v-for="(img, idx) in inputReferences" :key="idx" class="vt-source-thumb">
                        <img :src="img" />
                        <button type="button" class="vt-source-remove" @click="removeInputReference(idx)">&times;</button>
                    </div>
                </div>
                <div
                    v-if="inputReferences.length < maxInputReferences"
                    class="vt-dropzone"
                    @dragover.prevent
                    @drop.prevent="onDrop"
                    @click="$refs.fileInput.click()"
                >
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    <span>{{ __('Trage imaginea sau click pentru upload') }}</span>
                </div>
                <input ref="fileInput" type="file" accept="image/*" multiple style="display:none" @change="onFileChange" />
            </div>

            <!-- Prompt -->
            <div class="vt-field">
                <label class="vt-label">{{ __('Prompt') }}</label>
                <textarea
                    v-model="prompt"
                    class="vt-textarea"
                    rows="3"
                    :placeholder="__('Descrie video-ul pe care vrei să-l generezi...')"
                    @keydown.ctrl.enter="generate"
                    @keydown.meta.enter="generate"
                />
                <span class="vt-hint">{{ __('Ctrl+Enter pentru a genera') }}</span>
            </div>

            <button class="vt-btn-primary" :disabled="submitting || !canGenerate" @click="generate">
                <svg v-if="submitting" class="vt-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>
                {{ submitting ? __('Se trimite...') : __('Generează video') }}
            </button>
        </div>

        <!-- Error -->
        <transition name="ai-fade">
            <div v-if="error" class="vt-error">{{ error }}</div>
        </transition>

        <!-- Jobs gallery -->
        <div v-if="jobs.length > 0" class="vt-gallery">
            <div class="vt-gallery-header">
                <span class="vt-gallery-title">
                    {{ __('Video-uri generate') }}
                    <span class="vt-gallery-count">{{ jobs.length }}</span>
                </span>
                <button class="vt-delete-all-btn" @click="deleteAllJobs">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                    {{ __('Șterge toate') }}
                </button>
            </div>

            <div class="vt-jobs">
                <div
                    v-for="job in paginatedJobs"
                    :key="job.id"
                    class="vt-job-card"
                    :class="'vt-job--' + job.status"
                >
                    <!-- Clickable header — toggles video collapse -->
                    <div class="vt-job-header" @click="toggleExpand(job)">
                        <div class="vt-job-header-left">
                            <span class="vt-status-badge" :class="'vt-status--' + job.status">
                                <svg v-if="isActive(job)" class="vt-spin-small" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                                {{ statusLabel(job.status) }}
                            </span>
                            <span class="vt-job-model">{{ modelName(job.model) }}</span>
                            <span v-if="job.duration" class="vt-job-detail">{{ job.duration }}s</span>
                            <span v-if="job.resolution" class="vt-job-detail">{{ job.resolution }}</span>
                            <span v-if="job.aspect_ratio" class="vt-job-detail">{{ job.aspect_ratio }}</span>
                            <span v-if="job.generate_audio" class="vt-job-detail">🔊</span>
                        </div>
                        <div class="vt-job-header-right">
                            <span v-if="job.cost" class="vt-job-cost">${{ job.cost.toFixed(4) }}</span>
                            <span class="vt-job-time-inline">{{ formatTime(job.created_at) }}</span>
                            <!-- Delete -->
                            <button
                                class="vt-delete-btn"
                                :title="__('Șterge job')"
                                @click.stop="deleteJob(job)"
                            >
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                            </button>
                            <!-- Chevron -->
                            <svg class="vt-chevron" :class="{ 'vt-chevron--open': expandedJobs[job.id] }" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </div>
                    </div>

                    <!-- Prompt preview (collapsed) -->
                    <div v-if="!expandedJobs[job.id]" class="vt-job-prompt vt-job-prompt--truncated" :title="job.prompt">{{ job.prompt }}</div>

                    <!-- Expandable content -->
                    <div v-if="expandedJobs[job.id]" class="vt-job-expand">
                        <!-- Full prompt -->
                        <div class="vt-job-prompt vt-job-prompt--full">{{ job.prompt }}</div>

                        <!-- Actions bar -->
                        <div class="vt-job-actions-bar">
                            <button
                                v-if="isActive(job)"
                                class="vt-action-btn"
                                :title="__('Reîmprospătare status')"
                                :disabled="job._refreshing"
                                @click.stop="manualRefresh(job)"
                            >
                                <svg :class="{ 'vt-spin-small': job._refreshing }" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                                <span>{{ __('Reîmprospătare status') }}</span>
                            </button>
                            <a
                                v-if="job.status === 'completed'"
                                :href="downloadUrl(job.openrouter_job_id)"
                                class="vt-action-btn vt-action-btn--download"
                                :title="__('Descarcă video')"
                                download
                                @click.stop
                            >
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                <span>{{ __('Descarcă video') }}</span>
                            </a>
                        </div>

                        <!-- Video player -->
                        <div v-if="job.status === 'completed' && job.video_url" class="vt-job-player">
                            <video controls preload="metadata" class="vt-video" playsinline>
                                <source :src="proxyUrl(job.openrouter_job_id)" type="video/mp4" />
                            </video>
                        </div>

                        <!-- Error message -->
                        <div v-if="job.status === 'failed' && job.error" class="vt-job-error">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            {{ job.error }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="totalPages > 1" class="vt-pagination">
                <button class="vt-page-btn" :disabled="currentPage === 1" @click="currentPage--">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <span class="vt-page-info">{{ currentPage }} / {{ totalPages }}</span>
                <button class="vt-page-btn" :disabled="currentPage === totalPages" @click="currentPage++">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
        </div>
    </div>
</template>

<script>
import { ElSelect, ElOption } from 'element-plus'

export default {
    components: { ElSelect, ElOption },

    props: {
        models: { type: Array, default: () => [] },
    },

    emits: ['cost'],

    data() {
        return {
            model: '',
            prompt: '',
            duration: null,
            resolution: '',
            aspectRatio: '',
            generateAudio: true,
            inputReferences: [],
            submitting: false,
            error: '',
            jobs: [],
            expandedJobs: {},
            pollingTimers: {},
            currentPage: 1,
            perPage: 5,
        }
    },

    computed: {
        selectedModelConfig() {
            return this.models.find(m => m.id === this.model) || null
        },

        availableDurations() {
            return this.selectedModelConfig?.durations || []
        },

        availableResolutions() {
            return this.selectedModelConfig?.resolutions || []
        },

        availableAspectRatios() {
            return this.selectedModelConfig?.aspect_ratios || []
        },

        maxInputReferences() {
            return this.selectedModelConfig?.max_input_references || 0
        },

        canGenerate() {
            return this.model && this.prompt.trim() && this.duration
        },

        totalPages() {
            return Math.ceil(this.jobs.length / this.perPage)
        },

        paginatedJobs() {
            const start = (this.currentPage - 1) * this.perPage
            return this.jobs.slice(start, start + this.perPage)
        },
    },

    watch: {
        models: {
            handler(val) {
                if (val && val.length && !this.model) {
                    const preferred = val.find(m => m.id.includes('bytedance') || m.id.includes('seedance'))
                    this.model = preferred?.id || val[0].id
                }
            },
            immediate: true,
        },

        model() {
            // Reset options when model changes
            const cfg = this.selectedModelConfig
            if (cfg) {
                this.duration = cfg.durations?.[0] || null
                this.resolution = ''
                this.aspectRatio = ''
                this.generateAudio = cfg.supports_audio || false
                // Trim excess input references
                if (this.inputReferences.length > (cfg.max_input_references || 0)) {
                    this.inputReferences = this.inputReferences.slice(0, cfg.max_input_references || 0)
                }
            }
        },
    },

    async mounted() {
        await this.loadJobs()
    },

    beforeUnmount() {
        this.clearAllPolling()
    },

    methods: {
        // ─── Job Loading ───

        async loadJobs() {
            try {
                const res = await Nova.request().get('/nova-vendor/nova-ai-studio/video/jobs')
                if (res.data.success) {
                    this.jobs = (res.data.jobs || []).map(j => ({ ...j, _refreshing: false }))
                    // Resume polling for active jobs
                    this.jobs.filter(j => this.isActive(j)).forEach(j => this.startPolling(j.openrouter_job_id))
                }
            } catch (e) {
                console.error('AI Studio: failed to load video jobs', e)
            }
        },

        // ─── Generation ───

        async generate() {
            if (!this.canGenerate || this.submitting) { return }
            this.submitting = true
            this.error = ''

            try {
                const payload = {
                    model:          this.model,
                    prompt:         this.prompt,
                    duration:       this.duration,
                    resolution:     this.resolution || null,
                    aspect_ratio:   this.aspectRatio || null,
                    generate_audio: this.generateAudio,
                }

                if (this.inputReferences.length > 0) {
                    payload.input_references = this.inputReferences
                }

                const res = await Nova.request().post('/nova-vendor/nova-ai-studio/video/generate', payload)

                if (res.data.success) {
                    const job = { ...res.data.job, _refreshing: false }
                    this.jobs = [job, ...this.jobs]
                    this.currentPage = 1
                    this.startPolling(job.openrouter_job_id)
                } else {
                    this.error = res.data.message || this.__('Eroare la trimiterea job-ului.')
                }
            } catch (e) {
                this.error = e?.response?.data?.message || this.__('Eroare de conexiune.')
            } finally {
                this.submitting = false
            }
        },

        // ─── Polling ───

        startPolling(jobId) {
            if (this.pollingTimers[jobId]) { return }
            this.pollingTimers[jobId] = setInterval(() => this.pollJob(jobId), 10000)
        },

        stopPolling(jobId) {
            if (this.pollingTimers[jobId]) {
                clearInterval(this.pollingTimers[jobId])
                delete this.pollingTimers[jobId]
            }
        },

        clearAllPolling() {
            Object.keys(this.pollingTimers).forEach(id => this.stopPolling(id))
        },

        async pollJob(jobId) {
            try {
                const res = await Nova.request().get(`/nova-vendor/nova-ai-studio/video/status/${jobId}`)
                if (res.data.success) {
                    this.updateJob(res.data.job)
                }
            } catch (e) {
                console.error('AI Studio: poll failed for', jobId, e)
            }
        },

        updateJob(updatedJob) {
            const idx = this.jobs.findIndex(j => j.openrouter_job_id === updatedJob.openrouter_job_id)
            if (idx !== -1) {
                this.jobs.splice(idx, 1, { ...updatedJob, _refreshing: false })
            }

            if (!this.isActive(updatedJob)) {
                this.stopPolling(updatedJob.openrouter_job_id)

                if (updatedJob.status === 'completed' && updatedJob.cost) {
                    this.$emit('cost', updatedJob.cost)
                }
            }
        },

        // ─── Manual Refresh ───

        async manualRefresh(job) {
            const idx = this.jobs.findIndex(j => j.openrouter_job_id === job.openrouter_job_id)
            if (idx !== -1) {
                this.jobs[idx]._refreshing = true
            }

            try {
                const res = await Nova.request().get(`/nova-vendor/nova-ai-studio/video/status/${job.openrouter_job_id}`)
                if (res.data.success) {
                    this.updateJob(res.data.job)
                }
            } catch (e) {
                if (idx !== -1) {
                    this.jobs[idx]._refreshing = false
                }
            }
        },

        // ─── Image upload ───

        onDrop(e) {
            const files = Array.from(e.dataTransfer.files).filter(f => f.type.startsWith('image/'))
            files.forEach(file => {
                if (this.inputReferences.length < this.maxInputReferences) { this.readFile(file) }
            })
        },

        onFileChange(e) {
            const files = Array.from(e.target.files)
            files.forEach(file => {
                if (this.inputReferences.length < this.maxInputReferences) { this.readFile(file) }
            })
            e.target.value = ''
        },

        readFile(file) {
            const reader = new FileReader()
            reader.onload = (e) => {
                if (this.inputReferences.length < this.maxInputReferences) {
                    this.inputReferences.push(e.target.result)
                }
            }
            reader.readAsDataURL(file)
        },

        removeInputReference(index) {
            this.inputReferences.splice(index, 1)
        },

        // ─── Delete Job ───

        async deleteAllJobs() {
            if (!confirm(this.__('Sigur vrei să ștergi toate video-urile?'))) { return }

            try {
                const res = await Nova.request().delete('/nova-vendor/nova-ai-studio/video/jobs')
                if (res.data.success) {
                    this.clearAllPolling()
                    this.jobs = []
                    this.currentPage = 1
                }
            } catch (e) {
                console.error('AI Studio: failed to delete all video jobs', e)
            }
        },

        async deleteJob(job) {
            if (!confirm(this.__('Sigur vrei să ștergi acest video?'))) { return }

            try {
                const res = await Nova.request().delete(`/nova-vendor/nova-ai-studio/video/jobs/${job.openrouter_job_id}`)
                if (res.data.success) {
                    this.stopPolling(job.openrouter_job_id)
                    this.jobs = this.jobs.filter(j => j.id !== job.id)
                    // Adjust page if needed
                    if (this.currentPage > this.totalPages && this.totalPages > 0) {
                        this.currentPage = this.totalPages
                    }
                }
            } catch (e) {
                console.error('AI Studio: failed to delete video job', e)
            }
        },

        // ─── Collapse ───

        toggleExpand(job) {
            this.expandedJobs = { ...this.expandedJobs, [job.id]: !this.expandedJobs[job.id] }
        },

        // ─── Helpers ───

        isActive(job) {
            return ['pending', 'in_progress'].includes(job.status)
        },

        statusLabel(status) {
            const labels = {
                pending:     this.__('În așteptare'),
                in_progress: this.__('Se procesează'),
                completed:   this.__('Finalizat'),
                failed:      this.__('Eșuat'),
                cancelled:   this.__('Anulat'),
                expired:     this.__('Expirat'),
            }
            return labels[status] || status
        },

        modelName(modelId) {
            const m = this.models.find(m => m.id === modelId)
            return m?.name || modelId
        },

        proxyUrl(jobId) {
            return `/nova-vendor/nova-ai-studio/video/download/${jobId}`
        },

        downloadUrl(jobId) {
            return `/nova-vendor/nova-ai-studio/video/download/${jobId}`
        },

        formatTime(date) {
            if (!date) { return '' }
            return new Date(date).toLocaleString('ro-RO', {
                day: '2-digit', month: '2-digit', year: 'numeric',
                hour: '2-digit', minute: '2-digit',
            })
        },
    },
}
</script>

<style scoped>
.video-tab { flex: 1; min-height: 0; overflow-y: auto; padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem; }
.vt-form { display: flex; flex-direction: column; gap: 0.875rem; }
.vt-row { display: grid; gap: 0.75rem; }
.vt-row--3 { grid-template-columns: 1fr 1fr 1fr; }
.vt-field { display: flex; flex-direction: column; gap: 0.3rem; }
.vt-field--inline { flex-direction: row; align-items: center; gap: 0.5rem; }
.vt-label { font-size: 0.78rem; font-weight: 600; color: var(--ai-text-muted); text-transform: uppercase; letter-spacing: 0.04em; }
.vt-optional { font-weight: 400; text-transform: none; letter-spacing: 0; }
.vt-hint { font-size: 0.72rem; color: var(--ai-text-faint); }
.vt-select { width: 100%; }

/* Toggle switch */
.vt-toggle { position: relative; display: inline-block; width: 36px; height: 20px; flex-shrink: 0; }
.vt-toggle input { opacity: 0; width: 0; height: 0; }
.vt-toggle-slider { position: absolute; cursor: pointer; inset: 0; background: var(--ai-bg-muted); border: 1px solid var(--ai-border); border-radius: 20px; transition: background .2s; }
.vt-toggle-slider::before { content: ''; position: absolute; width: 14px; height: 14px; left: 2px; bottom: 2px; background: white; border-radius: 50%; transition: transform .2s; }
.vt-toggle input:checked + .vt-toggle-slider { background: var(--ai-accent); border-color: var(--ai-accent); }
.vt-toggle input:checked + .vt-toggle-slider::before { transform: translateX(16px); }
.vt-toggle-label { font-size: 0.82rem; color: var(--ai-text); }

/* Source images — compact thumbnails */
.vt-source-grid { display: flex; gap: 8px; margin-bottom: 8px; }
.vt-source-thumb { position: relative; border: 1px solid var(--ai-border); border-radius: 6px; overflow: hidden; width: 120px; height: 120px; flex-shrink: 0; }
.vt-source-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
.vt-source-remove { position: absolute; top: 4px; right: 4px; width: 22px; height: 22px; border-radius: 50%; border: none; background: rgba(239, 68, 68, 0.9); color: #fff; font-size: 12px; line-height: 1; cursor: pointer; display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity .15s; }
.vt-source-thumb:hover .vt-source-remove { opacity: 1; }

.vt-dropzone { border: 2px dashed var(--ai-border); border-radius: var(--ai-radius); padding: 0.75rem; display: flex; flex-direction: row; align-items: center; justify-content: center; gap: 0.5rem; cursor: pointer; color: var(--ai-text-muted); font-size: 0.82rem; min-height: 48px; transition: border-color .15s, background .15s; text-align: center; }
.vt-dropzone:hover { border-color: var(--ai-accent); background: var(--ai-accent-light); }

.vt-textarea { width: 100%; padding: 0.6rem 0.75rem; border: 1px solid var(--ai-border); border-radius: var(--ai-radius-sm); background: var(--ai-bg-soft); color: var(--ai-text); font-size: 0.87rem; resize: vertical; transition: border-color .15s; font-family: inherit; box-sizing: border-box; }
.vt-textarea:focus { outline: none; border-color: var(--ai-accent); }

.vt-btn-primary { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.55rem 1.25rem; background: var(--ai-accent); color: white; border: none; border-radius: var(--ai-radius-sm); font-size: 0.875rem; font-weight: 600; cursor: pointer; transition: background .15s; align-self: flex-start; }
.vt-btn-primary:hover:not(:disabled) { background: var(--ai-accent-hover); }
.vt-btn-primary:disabled { opacity: 0.55; cursor: not-allowed; }

@keyframes spin { to { transform: rotate(360deg); } }
.vt-spin { animation: spin 0.7s linear infinite; }
.vt-spin-small { animation: spin 1s linear infinite; }

.vt-error { padding: 0.6rem 0.875rem; background: #fee2e2; border: 1px solid #fca5a5; border-radius: var(--ai-radius-sm); color: #991b1b; font-size: 0.82rem; }
.dark .vt-error { background: #450a0a; border-color: #7f1d1d; color: #fca5a5; }

/* ─── Gallery ─── */
.vt-gallery { border: 1px solid var(--ai-border); border-radius: var(--ai-radius); }

.vt-gallery-header { display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0.875rem; background: var(--ai-bg-soft); border-bottom: 1px solid var(--ai-border); }
.vt-gallery-title { font-size: 0.78rem; font-weight: 600; color: var(--ai-text-muted); text-transform: uppercase; letter-spacing: 0.04em; display: flex; align-items: center; gap: 0.5rem; }
.vt-gallery-count { display: inline-flex; align-items: center; justify-content: center; min-width: 20px; height: 20px; background: var(--ai-accent); color: white; border-radius: 10px; font-size: 0.72rem; font-weight: 700; padding: 0 5px; }

.vt-delete-all-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border: 1px solid var(--ai-border);
    border-radius: 5px;
    background: transparent;
    color: var(--ai-text-muted);
    font-size: 0.7rem;
    font-weight: 500;
    cursor: pointer;
    transition: color .15s, background .15s, border-color .15s;
}
.vt-delete-all-btn:hover { color: #ef4444; border-color: #ef4444; background: #fee2e2; }
.dark .vt-delete-all-btn:hover { color: #fca5a5; border-color: #7f1d1d; background: #450a0a; }

.vt-jobs { display: flex; flex-direction: column; gap: 0.75rem; padding: 0.875rem; }

/* ─── Job Card ─── */
.vt-job-card {
    border: 1px solid var(--ai-border);
    border-radius: 8px;
    overflow: hidden;
    background: var(--ai-bg);
    transition: box-shadow .2s;
}
.vt-job-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.vt-job--completed { border-left: 3px solid #22c55e; }
.vt-job--failed { border-left: 3px solid #ef4444; }
.vt-job--pending { border-left: 3px solid #f59e0b; }
.vt-job--in_progress { border-left: 3px solid #3b82f6; }
.vt-job--cancelled { border-left: 3px solid var(--ai-border); }
.vt-job--expired { border-left: 3px solid var(--ai-border); }

/* ─── Job header (clickable, collapse toggle) ─── */
.vt-job-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 10px 12px;
    cursor: pointer;
    user-select: none;
    transition: background .15s;
}
.vt-job-header:hover { background: var(--ai-bg-muted); }

.vt-job-header-left {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    min-width: 0;
}
.vt-job-header-right {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.vt-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.68rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 4px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    flex-shrink: 0;
}
.vt-status--pending { background: #fef3c7; color: #92400e; }
.vt-status--in_progress { background: #dbeafe; color: #1e40af; }
.vt-status--completed { background: #dcfce7; color: #166534; }
.vt-status--failed { background: #fee2e2; color: #991b1b; }
.vt-status--cancelled { background: var(--ai-bg-muted); color: var(--ai-text-muted); }
.vt-status--expired { background: var(--ai-bg-muted); color: var(--ai-text-muted); }
.dark .vt-status--pending { background: #451a03; color: #fde68a; }
.dark .vt-status--in_progress { background: #1e3a5f; color: #93c5fd; }
.dark .vt-status--completed { background: #052e16; color: #86efac; }
.dark .vt-status--failed { background: #450a0a; color: #fca5a5; }

.vt-job-model { font-size: 0.75rem; font-weight: 600; color: var(--ai-text); white-space: nowrap; }
.vt-job-detail {
    font-size: 0.68rem;
    color: var(--ai-text-muted);
    padding: 1px 6px;
    background: var(--ai-bg-muted);
    border-radius: 3px;
    font-weight: 500;
    white-space: nowrap;
}
.vt-job-cost { font-size: 0.72rem; color: var(--ai-accent); font-weight: 600; white-space: nowrap; }
.vt-job-time-inline { font-size: 0.68rem; color: var(--ai-text-faint); white-space: nowrap; }

.vt-delete-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border: none;
    border-radius: 6px;
    background: transparent;
    color: var(--ai-text-faint);
    cursor: pointer;
    opacity: 0.5;
    transition: color .15s, background .15s, opacity .15s;
    flex-shrink: 0;
}
.vt-delete-btn:hover { opacity: 1; color: #ef4444; background: #fee2e2; }
.dark .vt-delete-btn:hover { color: #fca5a5; background: #450a0a; }

.vt-chevron {
    color: var(--ai-text-muted);
    transition: transform .2s ease;
    flex-shrink: 0;
}
.vt-chevron--open { transform: rotate(180deg); }

/* ─── Prompt ─── */
.vt-job-prompt { padding: 0 12px 8px; font-size: 0.78rem; color: var(--ai-text-muted); line-height: 1.4; }
.vt-job-prompt--truncated { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.vt-job-prompt--full { padding: 10px 12px; white-space: pre-wrap; word-break: break-word; }

/* ─── Expandable area ─── */
.vt-job-expand {
    border-top: 1px solid var(--ai-border);
}

.vt-job-actions-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
}

.vt-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    height: 32px;
    background: var(--ai-bg);
    border: 1px solid var(--ai-border);
    border-radius: 6px;
    color: var(--ai-text-muted);
    font-size: 0.72rem;
    cursor: pointer;
    transition: all .15s;
    text-decoration: none;
}
.vt-action-btn:hover { color: var(--ai-accent); border-color: var(--ai-accent); background: var(--ai-accent-light); }
.vt-action-btn:disabled { opacity: 0.38; cursor: not-allowed; }
.vt-action-btn--download { color: var(--ai-accent); }
.vt-action-btn--download:hover { background: var(--ai-accent-light); }

/* ─── Video player ─── */
.vt-job-player {
    padding: 8px 12px 12px;
    border-top: 1px solid var(--ai-border);
    background: var(--ai-bg-soft);
    display: flex;
    justify-content: center;
}
.vt-video {
    display: block;
    max-width: 100%;
    max-height: 320px;
    border-radius: 6px;
}

/* ─── Error ─── */
.vt-job-error {
    display: flex;
    align-items: flex-start;
    gap: 6px;
    padding: 8px 12px 10px;
    font-size: 0.78rem;
    color: #dc2626;
    border-top: 1px solid #fecaca;
    background: #fef2f2;
}
.vt-job-error svg { flex-shrink: 0; margin-top: 1px; }
.dark .vt-job-error { color: #fca5a5; background: #1c0a0a; border-top-color: #450a0a; }

/* ─── Pagination ─── */
.vt-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 10px 12px;
    border-top: 1px solid var(--ai-border);
    background: var(--ai-bg-soft);
}
.vt-page-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border: 1px solid var(--ai-border);
    border-radius: 6px;
    background: var(--ai-bg);
    color: var(--ai-text-muted);
    cursor: pointer;
    transition: all .15s;
}
.vt-page-btn:hover:not(:disabled) { color: var(--ai-accent); border-color: var(--ai-accent); }
.vt-page-btn:disabled { opacity: 0.3; cursor: not-allowed; }
.vt-page-info { font-size: 0.78rem; font-weight: 600; color: var(--ai-text-muted); }
</style>
