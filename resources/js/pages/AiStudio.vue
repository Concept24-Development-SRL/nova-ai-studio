<template>
    <div class="nova-ai-studio-wrap">
        <div class="as-layout">
            <!-- API key error state -->
            <div v-if="apiStatus && apiStatus !== 'ok'" class="as-api-error">
                <div class="as-api-error-icon">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                </div>
                <h3 class="as-api-error-title">{{ apiStatus === 'missing' ? __('Cheie API lipsă') : __('Cheie API invalidă') }}</h3>
                <p class="as-api-error-msg">{{ apiMessage }}</p>
                <div class="as-api-error-help">
                    <code>OPENROUTER_API_KEY=sk-or-...</code>
                </div>
            </div>

            <!-- Normal state -->
            <template v-else>
                <CreditsBar
                    :credits="credits"
                    :last-cost="lastCost"
                    :session-cost="sessionCost"
                    :loading="loadingCredits"
                    @refresh="fetchCredits"
                />
                <TabNav :active="activeTab" @change="activeTab = $event" />
                <div class="as-content">
                    <KeepAlive>
                        <TextTab
                            v-if="activeTab === 'text'"
                            :models="textModels"
                            :loading-models="loadingModels"
                            @cost="addCost"
                        />
                    </KeepAlive>
                    <KeepAlive>
                        <ImageTab
                            v-if="activeTab === 'image'"
                            :models="imageModels"
                            :aspect-ratios="aspectRatios"
                            :sizes="imageSizes"
                            :loading-models="loadingModels"
                            @cost="addCost"
                        />
                    </KeepAlive>
                    <KeepAlive>
                        <VisionTab
                            v-if="activeTab === 'vision'"
                            :models="visionModels"
                            :loading-models="loadingModels"
                            @cost="addCost"
                        />
                    </KeepAlive>
                    <KeepAlive>
                        <ChatTab
                            v-if="activeTab === 'chat'"
                            :models="chatModels"
                            :loading-models="loadingModels"
                            @cost="addCost"
                        />
                    </KeepAlive>
                    <KeepAlive>
                        <VideoTab
                            v-if="activeTab === 'video'"
                            :models="videoModels"
                            @cost="addCost"
                        />
                    </KeepAlive>
                    <KeepAlive>
                        <PromptsTab v-if="activeTab === 'prompts'" />
                    </KeepAlive>
                </div>
            </template>
        </div>
    </div>
</template>

<script>
import CreditsBar from '../components/CreditsBar.vue'
import TabNav from '../components/TabNav.vue'
import TextTab from '../components/tabs/TextTab.vue'
import ImageTab from '../components/tabs/ImageTab.vue'
import VisionTab from '../components/tabs/VisionTab.vue'
import ChatTab from '../components/tabs/ChatTab.vue'
import VideoTab from '../components/tabs/VideoTab.vue'
import PromptsTab from '../components/tabs/PromptsTab.vue'

export default {
    components: { CreditsBar, TabNav, TextTab, ImageTab, VisionTab, ChatTab, VideoTab, PromptsTab },

    data() {
        return {
            apiStatus: null,
            apiMessage: '',
            activeTab: 'chat',
            credits: null,
            lastCost: null,
            sessionCost: 0,
            loadingCredits: false,
            loadingModels: false,
            textModels: [],
            imageModels: [],
            visionModels: [],
            videoModels: [],
            aspectRatios: [],
            imageSizes: [],
        }
    },

    computed: {
        chatModels() {
            const autoGroup = {
                label: this.__('⚡ Recomandat'),
                options: [{ id: 'openrouter/auto', name: this.__('⚡ Auto Router (Recomandat)') }],
            }
            return [autoGroup, ...this.textModels]
        },
    },

    async mounted() {
        await this.checkApiStatus()
        if (this.apiStatus === 'ok') {
            this.fetchModels()
            this.fetchCredits()
        }
    },

    methods: {
        async checkApiStatus() {
            try {
                const res = await Nova.request().get('/nova-vendor/nova-ai-studio/status')
                this.apiStatus = res.data.status || 'error'
                this.apiMessage = res.data.message || ''
            } catch (e) {
                this.apiStatus = 'error'
                this.apiMessage = 'Could not verify API key status.'
            }
        },

        async fetchModels() {
            this.loadingModels = true
            try {
                const [text, image, vision, video] = await Promise.all([
                    Nova.request().get('/nova-vendor/nova-ai-studio/models'),
                    Nova.request().get('/nova-vendor/nova-ai-studio/image-models'),
                    Nova.request().get('/nova-vendor/nova-ai-studio/vision-models'),
                    Nova.request().get('/nova-vendor/nova-ai-studio/video-models'),
                ])

                if (text.data.success) {
                    this.textModels = Object.entries(text.data.models || {}).map(([provider, options]) => ({
                        label: this.providerLabel(provider),
                        options,
                    }))
                }
                if (image.data.success) {
                    this.imageModels  = image.data.models || []
                    this.aspectRatios = image.data.aspect_ratios || []
                    this.imageSizes   = image.data.sizes || []
                }
                if (vision.data.success) {
                    this.visionModels = Object.entries(vision.data.models || {}).map(([provider, options]) => ({
                        label: this.providerLabel(provider),
                        options,
                    }))
                }
                if (video.data.success) {
                    this.videoModels = video.data.models || []
                }
            } catch (e) {
                console.error('AI Studio: failed to load models', e)
            } finally {
                this.loadingModels = false
            }
        },

        async fetchCredits() {
            this.loadingCredits = true
            try {
                const res = await Nova.request().get('/nova-vendor/nova-ai-studio/credits')
                if (res.data.success && res.data.credits !== undefined && res.data.credits !== null) {
                    const parsed = parseFloat(res.data.credits)
                    this.credits = isNaN(parsed) ? null : parsed
                }
            } catch (e) {
                // Credits are optional
            } finally {
                this.loadingCredits = false
            }
        },

        addCost(amount) {
            if (!amount) { return }
            this.lastCost    = amount
            this.sessionCost = Math.round((this.sessionCost + amount) * 1_000_000) / 1_000_000
            setTimeout(() => this.fetchCredits(), 1500)
        },

        providerLabel(provider) {
            const labels = {
                openai: 'OpenAI', anthropic: 'Anthropic', google: 'Google',
                'x-ai': 'xAI', perplexity: 'Perplexity',
            }
            return labels[provider] || provider
        },
    },
}
</script>

<style scoped>
.nova-ai-studio-wrap {
    height: calc(100vh - 64px);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.as-layout {
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;
}

.as-content {
    flex: 1;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

/* ─── API Error State ─── */
.as-api-error {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    flex: 1;
    padding: 3rem 2rem;
    text-align: center;
    gap: 0.75rem;
}

.as-api-error-icon { color: var(--ai-text-faint); }
.as-api-error-title { font-size: 1.2rem; font-weight: 700; color: var(--ai-text); margin: 0; }
.as-api-error-msg { font-size: 0.9rem; color: var(--ai-text-muted); margin: 0; max-width: 500px; line-height: 1.5; }

.as-api-error-help {
    margin-top: 0.5rem;
    padding: 0.5rem 1rem;
    background: var(--ai-bg-soft);
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-sm);
    font-size: 0.82rem;
    color: var(--ai-text-muted);
}
</style>
