<template>
    <div class="chat-tab">
        <!-- Sidebar -->
        <div class="ct-sidebar" :class="{ 'ct-sidebar--collapsed': sidebarCollapsed }">
            <div class="ct-sidebar-header">
                <button class="ct-new-chat" @click="newConversation">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    New Chat
                    <span class="ct-shortcut">Ctrl+N</span>
                </button>
                <button class="ct-sidebar-toggle" @click="sidebarCollapsed = !sidebarCollapsed" title="Ascunde sidebar">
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
                <input v-model="searchQuery" type="text" class="ct-search" placeholder="Caută conversații...">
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
                        <span class="ct-conv-title">{{ conv.title || 'Conversație nouă' }}</span>
                        <button class="ct-conv-delete" @click.stop="deleteConversation(conv.id)" title="Șterge">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            </svg>
                        </button>
                    </div>
                </template>
                <div v-if="groupedConversations.length === 0" class="ct-no-convs">
                    Nicio conversație
                </div>
            </div>
        </div>

        <!-- Sidebar collapsed toggle -->
        <button v-if="sidebarCollapsed" class="ct-sidebar-open" @click="sidebarCollapsed = false" title="Arată sidebar">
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
                <div class="ct-topbar-title">{{ activeConversation?.title || 'Chat nou' }}</div>
                <div class="ct-topbar-right">
                    <button v-if="activeMessages.length" class="ct-clear-btn" @click="clearConversation" title="Golește conversația">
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
                    System Prompt
                </button>
                <div v-if="showSystemPrompt" class="ct-system-body">
                    <textarea
                        v-model="systemPrompt"
                        class="ct-system-textarea"
                        rows="3"
                        placeholder="Instrucțiuni opționale pentru AI (ex: Ești un expert în e-commerce...)"
                    />
                </div>
            </div>

            <!-- Messages area -->
            <div ref="messagesContainer" class="ct-messages" @scroll="handleScroll">
                <!-- Empty state -->
                <div v-if="activeMessages.length === 0" class="ct-empty">
                    <div class="ct-empty-icon">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2a4 4 0 0 1 4 4v1a3 3 0 0 1 3 3v1a2 2 0 0 1-2 2h-1v3a4 4 0 0 1-8 0v-3H7a2 2 0 0 1-2-2v-1a3 3 0 0 1 3-3V6a4 4 0 0 1 4-4z"/>
                        </svg>
                    </div>
                    <h3 class="ct-empty-title">Cu ce te pot ajuta?</h3>
                    <div class="ct-suggestions">
                        <button v-for="s in suggestions" :key="s.text" class="ct-suggestion" @click="useSuggestion(s.text)">
                            <span class="ct-suggestion-icon">{{ s.icon }}</span>
                            <span class="ct-suggestion-text">{{ s.text }}</span>
                        </button>
                    </div>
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
                <div class="ct-input-row">
                    <!-- Plus menu -->
                    <div class="ct-plus-wrap">
                        <button class="ct-plus-btn" @click="showPlusMenu = !showPlusMenu">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                        </button>
                        <transition name="ai-fade">
                            <div v-if="showPlusMenu" class="ct-plus-menu">
                                <button v-for="item in plusMenuItems" :key="item.label" class="ct-plus-item" @click="plusItemClick(item)">
                                    <span class="ct-plus-item-icon">{{ item.icon }}</span>
                                    {{ item.label }}
                                    <span v-if="item.comingSoon" class="ct-coming-soon">soon</span>
                                </button>
                            </div>
                        </transition>
                    </div>

                    <!-- Textarea -->
                    <div class="ct-textarea-wrap">
                        <textarea
                            ref="inputArea"
                            v-model="inputText"
                            class="ct-textarea"
                            rows="1"
                            placeholder="Scrie un mesaj..."
                            @input="autoResize"
                            @keydown="handleKeydown"
                        />
                    </div>

                    <!-- Right controls -->
                    <div class="ct-input-controls">
                        <!-- Mic button -->
                        <button class="ct-icon-btn" title="Microphone (coming soon)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/>
                            </svg>
                        </button>

                        <!-- Send / Stop button -->
                        <button
                            v-if="isStreaming"
                            class="ct-stop-btn"
                            @click="abortStream"
                            title="Oprește generarea"
                        >
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                <rect x="4" y="4" width="16" height="16" rx="2"/>
                            </svg>
                            Stop
                        </button>
                        <button
                            v-else
                            class="ct-send-btn"
                            :disabled="!canSend"
                            @click="sendMessage"
                            title="Trimite (Enter)"
                        >
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="ct-input-footer">
                    <span class="ct-footer-hint">AI poate face greșeli. Verifică informațiile importante.</span>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import ModelSelector from '../shared/ModelSelector.vue'
import ChatMessage from '../chat/ChatMessage.vue'

const STORAGE_KEY = 'nova_ai_studio_conversations'

function generateId() {
    return Date.now().toString(36) + Math.random().toString(36).substring(2, 8)
}

function loadConversations() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY)) || []
    } catch {
        return []
    }
}

function saveConversations(conversations) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(conversations))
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
            conversations: loadConversations(),
            activeConversationId: null,
            currentModel: 'openrouter/auto',
            systemPrompt: '',
            showSystemPrompt: false,
            inputText: '',
            isStreaming: false,
            error: '',
            abortController: null,
            searchQuery: '',
            sidebarCollapsed: false,
            showPlusMenu: false,
            autoScrollEnabled: true,

            suggestions: [
                { icon: '🛒', text: 'Optimizează descriere produs' },
                { icon: '📧', text: 'Scrie un email marketing' },
                { icon: '📊', text: 'Analizează competitori' },
                { icon: '🏷️', text: 'Generează titluri SEO' },
            ],

            plusMenuItems: [
                { icon: '🖼️', label: 'Image', comingSoon: true },
                { icon: '🎮', label: 'Interactive App', comingSoon: true },
                { icon: '🌐', label: 'Landing Page', comingSoon: true },
                { icon: '🕹️', label: '2D Game', comingSoon: true },
                { icon: '🎲', label: '3D Game', comingSoon: true },
                { icon: '📦', label: 'Create Artifact', comingSoon: true },
            ],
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
                    label = 'Astăzi'
                } else if (date >= yesterday) {
                    label = 'Ieri'
                } else if (date >= sevenDaysAgo) {
                    label = 'Ultimele 7 zile'
                } else {
                    const months = [
                        'Ianuarie', 'Februarie', 'Martie', 'Aprilie', 'Mai', 'Iunie',
                        'Iulie', 'August', 'Septembrie', 'Octombrie', 'Noiembrie', 'Decembrie',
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
        activeMessages: {
            handler() {
                if (this.autoScrollEnabled) {
                    this.$nextTick(() => this.scrollToBottom())
                }
            },
            deep: true,
        },
    },

    mounted() {
        // Select most recent conversation or create new one
        if (this.conversations.length) {
            this.activeConversationId = this.conversations[0].id
            const conv = this.activeConversation
            if (conv) {
                this.currentModel = conv.model || 'openrouter/auto'
                this.systemPrompt = conv.systemPrompt || ''
            }
        } else {
            this.newConversation()
        }

        // Keyboard shortcut
        this._keyHandler = (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault()
                this.newConversation()
            }
        }
        document.addEventListener('keydown', this._keyHandler)

        // Click outside to close plus menu
        this._clickOutside = (e) => {
            if (this.showPlusMenu && !e.target.closest('.ct-plus-wrap')) {
                this.showPlusMenu = false
            }
        }
        document.addEventListener('click', this._clickOutside)
    },

    beforeUnmount() {
        document.removeEventListener('keydown', this._keyHandler)
        document.removeEventListener('click', this._clickOutside)
        if (this.abortController) {
            this.abortController.abort()
        }
    },

    methods: {
        newConversation() {
            const conv = {
                id: generateId(),
                title: '',
                messages: [],
                model: this.currentModel,
                systemPrompt: '',
                createdAt: new Date().toISOString(),
            }
            this.conversations.unshift(conv)
            this.activeConversationId = conv.id
            this.systemPrompt = ''
            this.inputText = ''
            this.error = ''
            this.persist()
            this.$nextTick(() => {
                this.$refs.inputArea?.focus()
            })
        },

        selectConversation(id) {
            this.activeConversationId = id
            const conv = this.activeConversation
            if (conv) {
                this.currentModel = conv.model || 'openrouter/auto'
                this.systemPrompt = conv.systemPrompt || ''
            }
            this.error = ''
            this.$nextTick(() => this.scrollToBottom())
        },

        deleteConversation(id) {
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
            this.persist()
        },

        clearConversation() {
            if (!this.activeConversation) { return }
            this.activeConversation.messages = []
            this.activeConversation.title = ''
            this.persist()
        },

        useSuggestion(text) {
            this.inputText = text
            this.$nextTick(() => {
                this.autoResize()
                this.$refs.inputArea?.focus()
            })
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
            this.error = ''
            this.$nextTick(() => this.autoResize())

            // Save model & system prompt to conversation
            conv.model = this.currentModel
            conv.systemPrompt = this.systemPrompt

            // Add user message
            conv.messages.push({
                id: generateId(),
                role: 'user',
                content: userText,
                isStreaming: false,
            })

            // Add assistant placeholder
            const assistantMsg = {
                id: generateId(),
                role: 'assistant',
                content: '',
                isStreaming: true,
            }
            conv.messages.push(assistantMsg)
            this.autoScrollEnabled = true
            this.persist()

            // Build messages payload (exclude isStreaming, id)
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

                            if (parsed.type === 'delta') {
                                assistantMsg.content += parsed.content
                            } else if (parsed.type === 'done') {
                                assistantMsg.isStreaming = false
                                if (parsed.cost) {
                                    this.$emit('cost', parsed.cost)
                                }
                            } else if (parsed.type === 'error') {
                                assistantMsg.isStreaming = false
                                this.error = parsed.message || 'Eroare la generare.'
                            }
                        } catch {
                            // Ignore malformed SSE lines
                        }
                    }
                }

                assistantMsg.isStreaming = false

                // Auto-title: use first ~50 chars of first user message
                if (!conv.title && conv.messages.length >= 2) {
                    const firstUserMsg = conv.messages.find(m => m.role === 'user')
                    if (firstUserMsg) {
                        conv.title = firstUserMsg.content.substring(0, 50) + (firstUserMsg.content.length > 50 ? '...' : '')
                    }
                }
            } catch (e) {
                assistantMsg.isStreaming = false
                if (e.name !== 'AbortError') {
                    this.error = e.message || 'Eroare de conexiune.'
                    // Remove empty assistant message on error
                    if (!assistantMsg.content) {
                        const idx = conv.messages.indexOf(assistantMsg)
                        if (idx !== -1) { conv.messages.splice(idx, 1) }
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

        plusItemClick(item) {
            this.showPlusMenu = false
            // All items are coming soon — no action
        },

        persist() {
            saveConversations(this.conversations)
        },
    },
}
</script>

<style scoped>
.chat-tab {
    flex: 1;
    display: flex;
    overflow: hidden;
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
    width: 220px;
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

/* Plus menu */
.ct-plus-wrap {
    position: relative;
}

.ct-plus-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border: none;
    background: transparent;
    color: var(--ai-text-muted);
    border-radius: 50%;
    cursor: pointer;
    transition: background 0.15s, color 0.15s;
}

.ct-plus-btn:hover { background: var(--ai-bg-muted); color: var(--ai-text); }

.ct-plus-menu {
    position: absolute;
    bottom: calc(100% + 8px);
    left: 0;
    min-width: 200px;
    background: var(--ai-bg);
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius);
    box-shadow: var(--ai-shadow-md);
    padding: 0.3rem;
    z-index: 20;
}

.ct-plus-item {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    width: 100%;
    padding: 0.5rem 0.65rem;
    border: none;
    background: transparent;
    color: var(--ai-text);
    font-size: 0.82rem;
    cursor: pointer;
    border-radius: var(--ai-radius-sm);
    transition: background 0.1s;
    text-align: left;
}

.ct-plus-item:hover { background: var(--ai-bg-muted); }

.ct-plus-item-icon { font-size: 1rem; }

.ct-coming-soon {
    margin-left: auto;
    font-size: 0.65rem;
    color: var(--ai-text-faint);
    background: var(--ai-bg-muted);
    padding: 0.1rem 0.35rem;
    border-radius: 3px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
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
