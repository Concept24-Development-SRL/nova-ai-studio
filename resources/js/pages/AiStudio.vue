<template>
    <Head title="AI Studio" />

    <div class="nova-ai-studio-wrap">
        <div class="as-layout">
            <!-- Credits bar -->
            <CreditsBar
                :credits="credits"
                :last-cost="lastCost"
                :session-cost="sessionCost"
                :loading="loadingCredits"
                @refresh="fetchCredits"
            />

            <!-- Tab navigation -->
            <TabNav :active="activeTab" @change="activeTab = $event" />

            <!-- Tab content -->
            <div class="as-content">
                <TextTab
                    v-if="activeTab === 'text'"
                    :models="textModels"
                    :loading-models="loadingModels"
                    @cost="addCost"
                />
                <ImageTab
                    v-else-if="activeTab === 'image'"
                    :models="imageModels"
                    :aspect-ratios="aspectRatios"
                    :sizes="imageSizes"
                    :loading-models="loadingModels"
                    @cost="addCost"
                />
                <VisionTab
                    v-else-if="activeTab === 'vision'"
                    :models="visionModels"
                    :loading-models="loadingModels"
                    @cost="addCost"
                />
                <ChatTab
                    v-else-if="activeTab === 'chat'"
                    :models="chatModels"
                    :loading-models="loadingModels"
                    @cost="addCost"
                />
            </div>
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

export default {
    components: { CreditsBar, TabNav, TextTab, ImageTab, VisionTab, ChatTab },

    data() {
        return {
            activeTab: 'chat',
            credits: null,
            lastCost: null,
            sessionCost: 0,
            loadingCredits: false,
            loadingModels: false,
            textModels: [],
            imageModels: [],
            visionModels: [],
            aspectRatios: [],
            imageSizes: [],
        }
    },

    computed: {
        chatModels() {
            // Chat uses text models + openrouter/auto prepended
            const auto = { id: 'openrouter/auto', name: '⚡ Auto Router (Recomandat)' }
            return [auto, ...this.textModels.flatMap(g => g)]
        },
    },

    mounted() {
        this.fetchModels()
        this.fetchCredits()
    },

    methods: {
        async fetchModels() {
            this.loadingModels = true
            try {
                const [text, image, vision] = await Promise.all([
                    Nova.request().get('/nova-vendor/nova-ai-studio/models'),
                    Nova.request().get('/nova-vendor/nova-ai-studio/image-models'),
                    Nova.request().get('/nova-vendor/nova-ai-studio/vision-models'),
                ])

                if (text.data.success) {
                    // Convert grouped object to array of groups for el-select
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
                if (res.data.success) {
                    this.credits = res.data.credits
                }
            } catch (e) {
                // Credits are optional — silently fail
            } finally {
                this.loadingCredits = false
            }
        },

        addCost(amount) {
            if (!amount) { return }
            this.lastCost    = amount
            this.sessionCost = Math.round((this.sessionCost + amount) * 1_000_000) / 1_000_000
            // Refresh credits after each operation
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
</style>
