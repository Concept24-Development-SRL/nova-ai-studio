<template>
    <div class="chat-tab">
        <!-- Sidebar -->
        <div class="ct-sidebar" :class="{ 'ct-sidebar--collapsed': sidebarCollapsed }">
            <div class="ct-sidebar-header">
                <button class="ct-new-chat" @click="newConversation">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    {{ __('New Chat') }}
                    <span class="ct-shortcut">Ctrl+N</span>
                </button>
                <button class="ct-sidebar-toggle" @click="sidebarCollapsed = !sidebarCollapsed" :title="__('Ascunde sidebar')">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/>
                    </svg>
                </button>
            </div>

            <!-- Search -->
            <div class="ct-search-wrap">
                <svg class="ct-search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input v-model="searchQuery" type="text" class="ct-search" :placeholder="__('Caută conversații...')">
            </div>

            <!-- Conversation list -->
            <div class="ct-conv-list">
                <template v-for="group in groupedConversations" :key="group.label">
                    <div class="ct-group-label">{{ group.label }}</div>
                    <div
                        v-for="conv in group.items"
                        :key="conv.id"
                        class="ct-conv-item"
                        :class="{ 'ct-conv-item--active': conv.id === activeConversationId }"
                        @click="selectConversation(conv.id)"
                    >
                        <span class="ct-conv-title">{{ conv.title || __('Conversație nouă') }}</span>
                        <button class="ct-conv-delete" @click.stop="deleteConversation(conv.id)" :title="__('Șterge')">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            </svg>
                        </button>
                    </div>
                </template>
                <div v-if="groupedConversations.length === 0" class="ct-no-convs">
                    {{ __('Nicio conversație') }}
                </div>
            </div>
        </div>

        <!-- Sidebar collapsed toggle -->
        <button v-if="sidebarCollapsed" class="ct-sidebar-open" @click="sidebarCollapsed = false" :title="__('Arată sidebar')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/>
            </svg>
        </button>

        <!-- Main area -->
        <div class="ct-main">
            <!-- Top bar -->
            <div class="ct-topbar">
                <div class="ct-topbar-left">
                    <ModelSelector
                        v-model="currentModel"
                        :models="models"
                        :loading="loadingModels"
                        placeholder="Model..."
                    />
                </div>
                <div class="ct-topbar-title">{{ activeConversation?.title || __('Chat nou') }}</div>
                <div class="ct-topbar-right">
                    <button v-if="activeMessages.length" class="ct-clear-btn" @click="clearConversation" :title="__('Golește conversația')">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- System prompt (collapsible) -->
            <div class="ct-system-prompt">
                <button class="ct-system-toggle" @click="showSystemPrompt = !showSystemPrompt">
                    <svg :class="{ 'ct-chevron--open': showSystemPrompt }" class="ct-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"/>
                    </svg>
                    {{ __('System Prompt') }}
                </button>
                <div v-if="showSystemPrompt" class="ct-system-body">
                    <textarea
                        v-model="systemPrompt"
                        class="ct-system-textarea"
                        rows="3"
                        :placeholder="__('Instrucțiuni opționale pentru AI (ex: Ești un expert în e-commerce...)')"
                    />
                </div>
            </div>

            <!-- Saved prompts (collapsible, select only) -->
            <div class="ct-system-prompt">
                <button class="ct-system-toggle" @click="showPromptPanel = !showPromptPanel">
                    <svg :class="{ 'ct-chevron--open': showPromptPanel }" class="ct-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"/>
                    </svg>
                    {{ __('Prompt-uri salvate') }}
                    <span v-if="savedPrompts.length" class="ct-prompts-count">{{ savedPrompts.length }}</span>
                </button>
                <div v-if="showPromptPanel" class="ct-prompts-body">
                    <div class="ct-prompts-items">
                        <div v-for="p in savedPrompts" :key="p.id" class="ct-prompts-item" @click="usePromptFromPanel({ content: p.content })">
                            <div class="ct-prompts-item-text">
                                <span class="ct-prompts-item-title">{{ p.title }}</span>
                                <span class="ct-prompts-item-preview">{{ p.content.substring(0, 80) }}{{ p.content.length > 80 ? '...' : '' }}</span>
                            </div>
                            <div class="ct-prompts-item-pills">
                                <span v-if="p.is_shared" class="ct-prompts-pill ct-prompts-pill--shared">{{ __('Partajat') }}</span>
                            </div>
                        </div>
                        <div v-if="!savedPrompts.length" class="ct-prompts-empty">{{ __('Niciun prompt salvat') }}</div>
                    </div>
                </div>
            </div>

            <!-- Messages area -->
            <div ref="messagesContainer" class="ct-messages" @scroll="handleScroll">
                <!-- Empty state -->
                <div v-if="activeMessages.length === 0" class="ct-empty">
                    <div class="ct-empty-icon">
                        <svg width="40" height="40" viewBox="0 0 640 640" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                            <path d="M240 88C240 74.7 229.3 64 216 64C202.7 64 192 74.7 192 88L192 128C156.7 128 128 156.7 128 192L88 192C74.7 192 64 202.7 64 216C64 229.3 74.7 240 88 240L128 240L128 296L88 296C74.7 296 64 306.7 64 320C64 333.3 74.7 344 88 344L128 344L128 400L88 400C74.7 400 64 410.7 64 424C64 437.3 74.7 448 88 448L128 448C128 483.3 156.7 512 192 512L192 552C192 565.3 202.7 576 216 576C229.3 576 240 565.3 240 552L240 512L296 512L296 552C296 565.3 306.7 576 320 576C333.3 576 344 565.3 344 552L344 512L400 512L400 552C400 565.3 410.7 576 424 576C437.3 576 448 565.3 448 552L448 512C483.3 512 512 483.3 512 448L552 448C565.3 448 576 437.3 576 424C576 410.7 565.3 400 552 400L512 400L512 344L552 344C565.3 344 576 333.3 576 320C576 306.7 565.3 296 552 296L512 296L512 240L552 240C565.3 240 576 229.3 576 216C576 202.7 565.3 192 552 192L512 192C512 156.7 483.3 128 448 128L448 88C448 74.7 437.3 64 424 64C410.7 64 400 74.7 400 88L400 128L344 128L344 88C344 74.7 333.3 64 320 64C306.7 64 296 74.7 296 88L296 128L240 128L240 88zM176 192C176 183.2 183.2 176 192 176L448 176C456.8 176 464 183.2 464 192L464 448C464 456.8 456.8 464 448 464L192 464C183.2 464 176 456.8 176 448L176 192zM400 236C389 236 380 245 380 256L380 384C380 395 389 404 400 404C411 404 420 395 420 384L420 256C420 245 411 236 400 236zM298.3 248C295.1 240.7 287.9 236 280 236C272.1 236 264.9 240.7 261.7 248L205.7 376C201.3 386.1 205.9 397.9 216 402.3C226.1 406.7 237.9 402.1 242.3 392L247.6 380L312.4 380L317.7 392C322.1 402.1 333.9 406.7 344 402.3C354.1 397.9 358.7 386.1 354.3 376L298.3 248zM280 305.9L294.9 340L265.1 340L280 305.9z"/>
                        </svg>
                    </div>
                    <h3 class="ct-empty-title">{{ __('Cu ce te pot ajuta?') }}</h3>
                </div>

                <!-- Messages -->
                <ChatMessage v-for="msg in activeMessages" :key="msg.id" :message="msg" />

                <!-- Error message -->
                <div v-if="error" class="ct-error">
                    <span>{{ error }}</span>
                    <button class="ct-error-dismiss" @click="error = ''">&#10005;</button>
                </div>
            </div>

            <!-- Input area -->
            <div class="ct-input-area">
                <!-- Web search active pill -->
                <transition name="ct-ws-pill">
                    <div v-if="webSearchEnabled && !isPerplexityModel" class="ct-ws-pill">
                        <span class="ct-ws-dot"></span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                        </svg>
                        <span>{{ __('Web Search activ') }}</span>
                        <button class="ct-ws-close" @click="webSearchEnabled = false" :title="__('Dezactivează Web Search')">×</button>
                    </div>
                </transition>

                <div class="ct-input-row">

                    <!-- Textarea -->
                    <div class="ct-textarea-wrap">
                        <textarea
                            ref="inputArea"
                            v-model="inputText"
                            class="ct-textarea"
                            rows="1"
                            :placeholder="__('Scrie un mesaj...')"
                            @input="autoResize"
                            @keydown="handleKeydown"
                        />
                    </div>

                    <!-- Right controls -->
                    <div class="ct-input-controls">
                        <!-- Web search toggle — hidden for Perplexity (built-in search) -->
                        <button
                            v-if="!isPerplexityModel"
                            class="ct-icon-btn"
                            :class="{ 'ct-icon-btn--active': webSearchEnabled }"
                            :title="webSearchEnabled ? __('Web Search: activ') : __('Web Search: inactiv')"
                            @click="webSearchEnabled = !webSearchEnabled"
                        >
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                            </svg>
                        </button>

                        <!-- Send / Stop button -->
                        <button
                            v-if="isStreaming"
                            class="ct-stop-btn"
                            @click="abortStream"
                            :title="__('Oprește generarea')"
                        >
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                <rect x="4" y="4" width="16" height="16" rx="2"/>
                            </svg>
                            {{ __('Stop') }}
                        </button>
                        <button
                            v-else
                            class="ct-send-btn"
                            :disabled="!canSend"
                            @click="sendMessage"
                            :title="__('Trimite (Enter)')"
                        >
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="ct-input-footer">
                    <span class="ct-footer-hint">{{ __('AI poate face greșeli. Verifică informațiile importante.') }}</span>
                </div>
            </div>
        </div>

    </div>
</template>

<script>
import ModelSelector from '../shared/ModelSelector.vue'
import ChatMessage from '../chat/ChatMessage.vue'

function generateId() {
    return Date.now().toString(36) + Math.random().toString(36).substring(2, 8)
}

export default {
    name: 'ChatTab',

    components: { ModelSelector, ChatMessage },

    props: {
        models: { type: Array, default: () => [] },
        loadingModels: { type: Boolean, default: false },
    },

    emits: ['cost'],

    data() {
        return {
            conversations: [],
            activeConversationId: null,
            loadingConversations: true,
            showPromptPanel: false,
            savedPrompts: [],
            currentModel: 'x-ai/grok-4.1-fast',
            systemPrompt: '',
            showSystemPrompt: false,
            inputText: '',
            isStreaming: false,
            error: '',
            abortController: null,
            searchQuery: '',
            sidebarCollapsed: false,
            autoScrollEnabled: true,
            webSearchEnabled: false,
        }
    },

    computed: {
        activeConversation() {
            return this.conversations.find(c => c.id === this.activeConversationId) || null
        },

        activeMessages() {
            return this.activeConversation?.messages || []
        },

        canSend() {
            return this.inputText.trim() && this.currentModel && !this.isStreaming
        },

        isPerplexityModel() {
            return this.currentModel?.startsWith('perplexity/')
        },

        currentUserId() {
            return this.$store?.getters?.currentUser?.id
        },

        filteredConversations() {
            if (!this.searchQuery.trim()) {
                return this.conversations
            }
            const q = this.searchQuery.toLowerCase()
            return this.conversations.filter(c =>
                (c.title || '').toLowerCase().includes(q) ||
                c.messages.some(m => m.content.toLowerCase().includes(q))
            )
        },

        groupedConversations() {
            const now = new Date()
            const today = new Date(now.getFullYear(), now.getMonth(), now.getDate())
            const yesterday = new Date(today.getTime() - 86400000)
            const sevenDaysAgo = new Date(today.getTime() - 7 * 86400000)

            const groups = {}
            const sorted = [...this.filteredConversations].sort((a, b) =>
                new Date(b.createdAt) - new Date(a.createdAt)
            )

            for (const conv of sorted) {
                const date = new Date(conv.createdAt)
                let label

                if (date >= today) {
                    label = this.__('Astăzi')
                } else if (date >= yesterday) {
                    label = this.__('Ieri')
                } else if (date >= sevenDaysAgo) {
                    label = this.__('Ultimele 7 zile')
                } else {
                    const months = [
                        this.__('Ianuarie'), this.__('Februarie'), this.__('Martie'), this.__('Aprilie'), this.__('Mai'), this.__('Iunie'),
                        this.__('Iulie'), this.__('August'), this.__('Septembrie'), this.__('Octombrie'), this.__('Noiembrie'), this.__('Decembrie'),
                    ]
                    label = months[date.getMonth()] + ' ' + date.getFullYear()
                }

                if (!groups[label]) { groups[label] = [] }
                groups[label].push(conv)
            }

            return Object.entries(groups).map(([label, items]) => ({ label, items }))
        },
    },

    watch: {
        currentModel(val) {
            if (val?.startsWith('perplexity/') && this.webSearchEnabled) {
                this.webSearchEnabled = false
            }
        },

        showPromptPanel(val) {
            if (val && !this.savedPrompts.length) {
                this.loadSavedPrompts()
            }
        },

        activeMessages: {
            handler() {
                if (this.autoScrollEnabled) {
                    this.$nextTick(() => this.scrollToBottom())
                }
            },
            deep: true,
        },
    },

    async mounted() {
        await this.loadConversationsFromApi()

        if (this.conversations.length) {
            this.activeConversationId = this.conversations[0].id
            const conv = this.activeConversation
            if (conv) {
                this.systemPrompt = conv.systemPrompt || ''
            }
            await this.loadMessagesForConversation(this.conversations[0].id)
            // Only use conversation model if it has messages (started conversation)
            if (conv && conv.messages?.length && conv.model) {
                this.currentModel = conv.model
            }
        } else {
            await this.newConversation()
        }

        this._keyHandler = (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault()
                this.newConversation()
            }
        }
        document.addEventListener('keydown', this._keyHandler)
    },

    beforeUnmount() {
        document.removeEventListener('keydown', this._keyHandler)
        if (this.abortController) {
            this.abortController.abort()
        }
    },

    methods: {
        async loadConversationsFromApi() {
            this.loadingConversations = true
            try {
                const res = await Nova.request().get('/nova-vendor/nova-ai-studio/conversations')
                if (res.data.success) {
                    this.conversations = (res.data.conversations || []).map(c => ({
                        id: c.id,
                        title: c.title || '',
                        messages: [],
                        model: c.model || 'openrouter/auto',
                        systemPrompt: c.system_prompt || '',
                        createdAt: c.created_at,
                        _messagesLoaded: false,
                    }))
                }
            } catch (e) {
                console.error('Failed to load conversations', e)
            } finally {
                this.loadingConversations = false
            }
        },

        async loadMessagesForConversation(convId) {
            try {
                const res = await Nova.request().get(`/nova-vendor/nova-ai-studio/conversations/${convId}`)
                if (res.data.success) {
                    const conv = this.conversations.find(c => c.id === convId)
                    if (conv) {
                        conv.messages = (res.data.messages || []).map(m => ({
                            id: m.id,
                            role: m.role,
                            content: m.content,
                            displayText: m.display_text || '',
                            isStreaming: false,
                        }))
                        conv._messagesLoaded = true
                    }
                }
            } catch (e) {
                console.error('Failed to load messages', e)
            }
        },

        async newConversation() {
            try {
                const res = await Nova.request().post('/nova-vendor/nova-ai-studio/conversations', {
                    title: '',
                    model: this.currentModel,
                    system_prompt: '',
                })
                if (res.data.success) {
                    const c = res.data.conversation
                    this.conversations.unshift({
                        id: c.id,
                        title: '',
                        messages: [],
                        model: c.model || this.currentModel,
                        systemPrompt: '',
                        createdAt: c.created_at,
                        _messagesLoaded: true,
                    })
                    this.activeConversationId = c.id
                    this.systemPrompt = ''
                    this.inputText = ''
                    this.error = ''
                }
            } catch (e) {
                console.error('Failed to create conversation', e)
            }
            this.$nextTick(() => this.$refs.inputArea?.focus())
        },

        async selectConversation(id) {
            this.activeConversationId = id
            const conv = this.activeConversation
            if (conv) {
                this.systemPrompt = conv.systemPrompt || ''
                if (!conv._messagesLoaded) {
                    await this.loadMessagesForConversation(id)
                }
                // Use conversation model only if it has messages, otherwise default
                this.currentModel = (conv.messages?.length && conv.model)
                    ? conv.model
                    : 'x-ai/grok-4.1-fast'
            }
            this.error = ''
            this.$nextTick(() => this.scrollToBottom())
        },

        async deleteConversation(id) {
            const idx = this.conversations.findIndex(c => c.id === id)
            if (idx === -1) { return }
            this.conversations.splice(idx, 1)

            if (this.activeConversationId === id) {
                if (this.conversations.length) {
                    this.selectConversation(this.conversations[0].id)
                } else {
                    this.newConversation()
                }
            }
            try { await Nova.request().delete(`/nova-vendor/nova-ai-studio/conversations/${id}`) } catch (e) { console.error(e) }
        },

        async clearConversation() {
            if (!this.activeConversation) { return }
            const id = this.activeConversation.id
            this.activeConversation.messages = []
            this.activeConversation.title = ''
            try { await Nova.request().delete(`/nova-vendor/nova-ai-studio/conversations/${id}/messages`) } catch (e) { console.error(e) }
        },

        handleKeydown(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault()
                this.sendMessage()
            }
        },

        autoResize() {
            const el = this.$refs.inputArea
            if (!el) { return }
            el.style.height = 'auto'
            el.style.height = Math.min(el.scrollHeight, 200) + 'px'
        },

        handleScroll() {
            const el = this.$refs.messagesContainer
            if (!el) { return }
            const atBottom = el.scrollHeight - el.scrollTop - el.clientHeight < 50
            this.autoScrollEnabled = atBottom
        },

        scrollToBottom() {
            const el = this.$refs.messagesContainer
            if (!el) { return }
            el.scrollTop = el.scrollHeight
        },

        async sendMessage() {
            if (!this.canSend) { return }

            const conv = this.activeConversation
            if (!conv) { return }

            const userText = this.inputText.trim()
            this.inputText = ''
            this.error     = ''
            this.$nextTick(() => this.autoResize())

            // Save model & system prompt to conversation
            conv.model        = this.currentModel
            conv.systemPrompt = this.systemPrompt

            // Add user message
            conv.messages.push({
                id:          generateId(),
                role:        'user',
                content:     userText,
                displayText: userText,
                isStreaming: false,
            })

            // Add assistant placeholder
            const assistantMsgId = generateId()
            conv.messages.push({
                id: assistantMsgId,
                role: 'assistant',
                content: '',
                isStreaming: true,
            })
            this.autoScrollEnabled = true
            this.persist()

            // Build messages payload — use text content for multimodal, strip isStreaming/id
            const messagesPayload = conv.messages
                .filter(m => !m.isStreaming)
                .map(m => ({ role: m.role, content: m.content }))

            this.isStreaming = true
            this.abortController = new AbortController()

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || ''

                const response = await fetch('/nova-vendor/nova-ai-studio/chat/stream', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'text/event-stream',
                    },
                    body: JSON.stringify({
                        model: this.currentModel,
                        messages: messagesPayload,
                        system_prompt: this.systemPrompt || null,
                        max_tokens: 4000,
                        temperature: 0.7,
                        web_search: this.webSearchEnabled,
                    }),
                    signal: this.abortController.signal,
                })

                if (!response.ok) {
                    const errorData = await response.json().catch(() => ({}))
                    throw new Error(errorData.message || `HTTP ${response.status}`)
                }

                const reader = response.body.getReader()
                const decoder = new TextDecoder()
                let buffer = ''

                while (true) {
                    const { done, value } = await reader.read()
                    if (done) { break }

                    buffer += decoder.decode(value, { stream: true })
                    const lines = buffer.split('\n')
                    buffer = lines.pop() // keep incomplete line in buffer

                    for (const line of lines) {
                        const trimmed = line.trim()
                        if (!trimmed || !trimmed.startsWith('data: ')) { continue }
                        const data = trimmed.slice(6)
                        if (data === '[DONE]') { continue }

                        try {
                            const parsed = JSON.parse(data)
                            // Access through reactive proxy by index for guaranteed Vue 3 reactivity
                            const msgIdx = conv.messages.findIndex(m => m.id === assistantMsgId)
                            if (msgIdx === -1) { continue }

                            if (parsed.type === 'delta') {
                                conv.messages[msgIdx].content += parsed.content
                                if (this.autoScrollEnabled) {
                                    this.$nextTick(() => this.scrollToBottom())
                                }
                            } else if (parsed.type === 'done') {
                                conv.messages[msgIdx].isStreaming = false
                                if (parsed.cost) { this.$emit('cost', parsed.cost) }
                            } else if (parsed.type === 'cost') {
                                if (parsed.cost) { this.$emit('cost', parsed.cost) }
                            } else if (parsed.type === 'error') {
                                conv.messages[msgIdx].isStreaming = false
                                this.error = parsed.message || this.__('Eroare la generare.')
                            }
                        } catch {
                            // Ignore malformed SSE lines
                        }
                    }
                }

                // Ensure isStreaming = false on loop end
                const finalIdx = conv.messages.findIndex(m => m.id === assistantMsgId)
                if (finalIdx !== -1) { conv.messages[finalIdx].isStreaming = false }

                // Auto-title: use first ~50 chars of first user message
                if (!conv.title && conv.messages.length >= 2) {
                    const firstUserMsg = conv.messages.find(m => m.role === 'user')
                    if (firstUserMsg) {
                        const titleText = firstUserMsg.displayText ||
                            (typeof firstUserMsg.content === 'string'
                                ? firstUserMsg.content
                                : (Array.isArray(firstUserMsg.content)
                                    ? firstUserMsg.content.filter(b => b.type === 'text').map(b => b.text).join(' ')
                                    : ''))
                        conv.title = titleText.substring(0, 50) + (titleText.length > 50 ? '...' : '')
                    }
                }
            } catch (e) {
                const errIdx = conv.messages.findIndex(m => m.id === assistantMsgId)
                if (errIdx !== -1) { conv.messages[errIdx].isStreaming = false }
                if (e.name !== 'AbortError') {
                    this.error = e.message || this.__('Eroare de conexiune.')
                    // Remove empty assistant message on error
                    if (errIdx !== -1 && !conv.messages[errIdx].content) {
                        conv.messages.splice(errIdx, 1)
                    }
                }
            } finally {
                this.isStreaming = false
                this.abortController = null
                this.persist()
            }
        },

        abortStream() {
            if (this.abortController) {
                this.abortController.abort()
            }
        },


        async persist() {
            const conv = this.activeConversation
            if (!conv) { return }
            try {
                await Nova.request().post(`/nova-vendor/nova-ai-studio/conversations/${conv.id}/messages`, {
                    title: conv.title,
                    model: conv.model,
                    system_prompt: conv.systemPrompt,
                    messages: conv.messages.filter(m => !m.isStreaming).map(m => ({
                        role: m.role,
                        content: typeof m.content === 'string' ? m.content : JSON.stringify(m.content),
                        display_text: m.displayText || null,
                    })),
                })
            } catch (e) {
                console.error('Failed to persist conversation', e)
            }
        },

        usePromptFromPanel({ content }) {
            this.inputText = content
            this.$nextTick(() => {
                this.autoResize()
                this.$refs.inputArea?.focus()
            })
        },

        async loadSavedPrompts() {
            try {
                const res = await Nova.request().get('/nova-vendor/nova-ai-studio/prompts?scope=chat')
                if (res.data.success) { this.savedPrompts = res.data.prompts || [] }
            } catch (e) { console.error(e) }
        },

    },
}
</script>

<style scoped>
.chat-tab {
    flex: 1;
    display: flex;
    overflow: hidden;
    position: relative;
}

/* ─── Sidebar ─── */
.ct-sidebar {
    width: 260px;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    background: var(--ai-bg-soft);
    border-right: 1px solid var(--ai-border);
    transition: width 0.2s, opacity 0.2s;
    overflow: hidden;
}

.ct-sidebar--collapsed {
    width: 0;
    border-right: none;
    opacity: 0;
    pointer-events: none;
}

.ct-sidebar-header {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.75rem;
    border-bottom: 1px solid var(--ai-border);
}

.ct-new-chat {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.45rem 0.65rem;
    background: var(--ai-bg);
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-sm);
    color: var(--ai-text);
    font-size: 0.82rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.15s, border-color 0.15s;
}

.ct-new-chat:hover {
    background: var(--ai-bg-muted);
    border-color: var(--ai-text-faint);
}

.ct-shortcut {
    margin-left: auto;
    font-size: 0.68rem;
    color: var(--ai-text-faint);
    background: var(--ai-bg-muted);
    padding: 0.1rem 0.35rem;
    border-radius: 3px;
    font-family: monospace;
}

.ct-sidebar-toggle,
.ct-sidebar-open {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border: none;
    background: transparent;
    color: var(--ai-text-muted);
    border-radius: var(--ai-radius-sm);
    cursor: pointer;
    transition: background 0.15s, color 0.15s;
}

.ct-sidebar-toggle:hover,
.ct-sidebar-open:hover {
    background: var(--ai-bg-muted);
    color: var(--ai-text);
}

.ct-sidebar-open {
    position: absolute;
    top: 0.75rem;
    left: 0.5rem;
    z-index: 5;
    background: var(--ai-bg-soft);
    border: 1px solid var(--ai-border);
}

/* Search */
.ct-search-wrap {
    position: relative;
    padding: 0.5rem 0.75rem;
}

.ct-search-icon {
    position: absolute;
    left: 1.1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--ai-text-faint);
    pointer-events: none;
}

.ct-search {
    width: 100%;
    padding: 0.35rem 0.5rem 0.35rem 1.75rem;
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-sm);
    background: var(--ai-bg);
    color: var(--ai-text);
    font-size: 0.78rem;
    outline: none;
    transition: border-color 0.15s;
    box-sizing: border-box;
}

.ct-search:focus {
    border-color: var(--ai-accent);
}

/* Conversation list */
.ct-conv-list {
    flex: 1;
    overflow-y: auto;
    padding: 0.25rem 0.5rem;
}

.ct-group-label {
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--ai-text-faint);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.6rem 0.5rem 0.25rem;
}

.ct-conv-item {
    display: flex;
    align-items: center;
    padding: 0.45rem 0.5rem;
    border-radius: var(--ai-radius-sm);
    cursor: pointer;
    transition: background 0.1s;
    gap: 0.3rem;
}

.ct-conv-item:hover {
    background: var(--ai-bg-muted);
}

.ct-conv-item--active {
    background: var(--ai-bg-muted);
    font-weight: 500;
}

.ct-conv-title {
    flex: 1;
    font-size: 0.82rem;
    color: var(--ai-text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.ct-conv-delete {
    display: none;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border: none;
    background: transparent;
    color: var(--ai-text-faint);
    border-radius: 3px;
    cursor: pointer;
    flex-shrink: 0;
}

.ct-conv-item:hover .ct-conv-delete { display: flex; }
.ct-conv-delete:hover { background: var(--ai-red); color: white; }

.ct-no-convs {
    padding: 1rem;
    text-align: center;
    font-size: 0.8rem;
    color: var(--ai-text-faint);
}

/* ─── Main area ─── */
.ct-main {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    position: relative;
}

/* Top bar */
.ct-topbar {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.5rem 1rem;
    border-bottom: 1px solid var(--ai-border);
    background: var(--ai-bg);
    min-height: 42px;
}

.ct-topbar-left {
    width: 340px;
    flex-shrink: 0;
}

.ct-topbar-title {
    flex: 1;
    text-align: center;
    font-size: 0.85rem;
    font-weight: 500;
    color: var(--ai-text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.ct-topbar-right {
    display: flex;
    align-items: center;
    gap: 0.3rem;
}

.ct-clear-btn {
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

.ct-clear-btn:hover { background: var(--ai-bg-muted); color: var(--ai-red); }

/* System prompt */
.ct-system-prompt {
    padding: 0 1rem;
    border-bottom: 1px solid var(--ai-border-soft);
}

.ct-system-toggle {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.45rem 0;
    border: none;
    background: transparent;
    color: var(--ai-text-muted);
    font-size: 0.78rem;
    font-weight: 500;
    cursor: pointer;
    transition: color 0.15s;
}

.ct-system-toggle:hover { color: var(--ai-text); }

.ct-chevron {
    transition: transform 0.15s;
}

.ct-chevron--open {
    transform: rotate(90deg);
}

.ct-system-body {
    padding-bottom: 0.5rem;
}

.ct-system-textarea {
    width: 100%;
    padding: 0.5rem 0.65rem;
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-sm);
    background: var(--ai-bg-soft);
    color: var(--ai-text);
    font-size: 0.82rem;
    resize: vertical;
    font-family: inherit;
    outline: none;
    transition: border-color 0.15s;
    box-sizing: border-box;
}

.ct-system-textarea:focus { border-color: var(--ai-accent); }

/* ─── Saved Prompts (collapsible) ─── */
.ct-prompts-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 18px;
    padding: 0 0.3rem;
    background: var(--ai-accent-light);
    color: var(--ai-accent);
    border-radius: 10px;
    font-size: 0.68rem;
    font-weight: 600;
    margin-left: 0.35rem;
}

.ct-prompts-body { padding-bottom: 0.5rem;
    border-bottom: 1px solid var(--ai-border-soft);
}

.ct-prompts-items {
    max-height: 200px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.ct-prompts-item {
    display: flex;
    align-items: flex-start;
    gap: 0.4rem;
    padding: 0.4rem 0.5rem;
    border-radius: var(--ai-radius-sm);
    cursor: pointer;
    transition: background 0.1s;
}

.ct-prompts-item:hover { background: var(--ai-bg-muted); }

.ct-prompts-item-text {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
}

.ct-prompts-item-title {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--ai-text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.ct-prompts-item-preview {
    font-size: 0.7rem;
    color: var(--ai-text-faint);
    line-height: 1.3;
    max-height: 2.6em;
    overflow: hidden;
}

.ct-prompts-item-pills {
    display: flex;
    gap: 0.25rem;
    flex-shrink: 0;
    align-items: center;
}

.ct-prompts-pill {
    display: inline-block;
    padding: 0.08rem 0.4rem;
    font-size: 0.65rem;
    font-weight: 600;
    border-radius: 10px;
    background: var(--ai-bg-muted);
    color: var(--ai-text-faint);
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.ct-prompts-pill--shared { background: var(--ai-accent-light); color: var(--ai-accent); }

.ct-prompts-empty {
    padding: 0.75rem;
    text-align: center;
    font-size: 0.78rem;
    color: var(--ai-text-faint);
}

/* ─── Messages area ─── */
.ct-messages {
    flex: 1;
    overflow-y: auto;
    padding: 1rem 0;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

/* Empty state */
.ct-empty {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem;
}

.ct-empty-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--ai-accent-light);
    color: var(--ai-accent);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1rem;
}

.ct-empty-title {
    font-size: 1.15rem;
    font-weight: 600;
    color: var(--ai-text);
    margin: 0 0 1.5rem;
}

.ct-suggestions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.6rem;
    max-width: 500px;
    width: 100%;
}

.ct-suggestion {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.75rem 1rem;
    background: var(--ai-bg-soft);
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius);
    color: var(--ai-text);
    font-size: 0.82rem;
    cursor: pointer;
    transition: background 0.15s, border-color 0.15s;
    text-align: left;
}

.ct-suggestion:hover {
    background: var(--ai-bg-muted);
    border-color: var(--ai-accent);
}

.ct-suggestion-icon { font-size: 1.1rem; }
.ct-suggestion-text { flex: 1; }

/* Error */
.ct-error {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 0.5rem 1.25rem;
    padding: 0.55rem 0.75rem;
    background: #fee2e2;
    border: 1px solid #fca5a5;
    border-radius: var(--ai-radius-sm);
    color: #991b1b;
    font-size: 0.82rem;
}

.dark .ct-error { background: #450a0a; border-color: #7f1d1d; color: #fca5a5; }

.ct-error-dismiss {
    border: none;
    background: transparent;
    color: inherit;
    cursor: pointer;
    font-size: 1rem;
    padding: 0 0.2rem;
    opacity: 0.6;
}

.ct-error-dismiss:hover { opacity: 1; }

/* ─── Input area ─── */
.ct-input-area {
    padding: 0.75rem 1rem;
    border-top: 1px solid var(--ai-border);
    background: var(--ai-bg);
}

.ct-input-row {
    display: flex;
    align-items: flex-end;
    gap: 0.5rem;
    background: var(--ai-bg-soft);
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-lg);
    padding: 0.4rem 0.5rem;
    transition: border-color 0.15s;
}

.ct-input-row:focus-within {
    border-color: var(--ai-accent);
}

/* Textarea */
.ct-textarea-wrap {
    flex: 1;
}

.ct-textarea {
    width: 100%;
    border: none;
    background: transparent;
    color: var(--ai-text);
    font-size: 0.87rem;
    font-family: inherit;
    resize: none;
    outline: none;
    padding: 0.35rem 0;
    line-height: 1.5;
    max-height: 200px;
    overflow-y: auto;
    box-sizing: border-box;
}

.ct-textarea::placeholder {
    color: var(--ai-text-faint);
}

/* Input controls */
.ct-input-controls {
    display: flex;
    align-items: center;
    gap: 0.3rem;
}

.ct-icon-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border: none;
    background: transparent;
    color: var(--ai-text-faint);
    border-radius: 50%;
    cursor: pointer;
    transition: background 0.15s, color 0.15s;
}

.ct-icon-btn:hover { background: var(--ai-bg-muted); color: var(--ai-text-muted); }

.ct-icon-btn--active {
    color: var(--ai-accent);
    background: var(--ai-accent-light);
    box-shadow: 0 0 0 2px var(--ai-accent-light), 0 0 8px rgba(99, 102, 241, 0.25);
}

.ct-icon-btn--active:hover {
    background: var(--ai-accent-light);
    color: var(--ai-accent-hover);
}

/* ─── Web Search active pill ─── */
.ct-ws-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.22rem 0.45rem 0.22rem 0.4rem;
    background: var(--ai-accent-light);
    border: 1px solid var(--ai-accent);
    border-radius: 20px;
    font-size: 0.72rem;
    font-weight: 500;
    color: var(--ai-accent);
    margin-bottom: 0.45rem;
    user-select: none;
}

.ct-ws-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #10b981;
    flex-shrink: 0;
    animation: ct-ws-pulse 2s ease-in-out infinite;
}

@keyframes ct-ws-pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: 0.45; transform: scale(0.85); }
}

.ct-ws-close {
    background: none;
    border: none;
    cursor: pointer;
    color: var(--ai-accent);
    font-size: 0.95rem;
    line-height: 1;
    padding: 0 0 0 0.1rem;
    opacity: 0.6;
    transition: opacity 0.15s;
}

.ct-ws-close:hover { opacity: 1; }

/* Pill transition — fade + slide up (150ms enter, 100ms exit) */
.ct-ws-pill-enter-active { transition: opacity 0.15s ease-out, transform 0.15s ease-out; }
.ct-ws-pill-leave-active { transition: opacity 0.1s ease-in,  transform 0.1s ease-in; }
.ct-ws-pill-enter-from,
.ct-ws-pill-leave-to    { opacity: 0; transform: translateY(4px) scale(0.9); }

.ct-send-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border: none;
    background: var(--ai-accent);
    color: white;
    border-radius: 50%;
    cursor: pointer;
    transition: background 0.15s, transform 0.1s;
}

.ct-send-btn:hover:not(:disabled) { background: var(--ai-accent-hover); }
.ct-send-btn:active:not(:disabled) { transform: scale(0.93); }
.ct-send-btn:disabled { opacity: 0.4; cursor: not-allowed; }

.ct-stop-btn {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.3rem 0.7rem;
    border: 1px solid var(--ai-border);
    background: var(--ai-bg);
    color: var(--ai-text);
    border-radius: var(--ai-radius-lg);
    font-size: 0.78rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.15s;
}

.ct-stop-btn:hover { background: var(--ai-bg-muted); }

/* Footer */
.ct-input-footer {
    text-align: center;
    padding-top: 0.4rem;
}

.ct-footer-hint {
    font-size: 0.7rem;
    color: var(--ai-text-faint);
}
</style>
