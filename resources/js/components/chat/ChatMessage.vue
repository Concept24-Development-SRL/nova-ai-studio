<template>
    <div class="chat-message" :class="['chat-message--' + message.role]" @mouseenter="hovered = true" @mouseleave="hovered = false">
        <!-- Avatar -->
        <div class="cm-avatar" :class="'cm-avatar--' + message.role">
            <svg v-if="message.role === 'assistant'" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 2a4 4 0 0 1 4 4v1a3 3 0 0 1 3 3v1a2 2 0 0 1-2 2h-1v3a4 4 0 0 1-8 0v-3H7a2 2 0 0 1-2-2v-1a3 3 0 0 1 3-3V6a4 4 0 0 1 4-4z"/>
            </svg>
            <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
            </svg>
        </div>

        <!-- Content -->
        <div class="cm-body">
            <div class="cm-role">{{ message.role === 'assistant' ? 'AI' : 'Tu' }}</div>
            <div class="cm-content">
                <StreamingIndicator v-if="message.isStreaming && !message.content" />
                <MarkdownRenderer v-else-if="message.role === 'assistant'" :content="message.content" />
                <div v-else class="cm-user-text">{{ message.content }}</div>
            </div>
            <!-- Actions -->
            <transition name="ai-fade">
                <div v-if="hovered && message.content && !message.isStreaming" class="cm-actions">
                    <CopyButton :text="message.content" />
                </div>
            </transition>
        </div>
    </div>
</template>

<script>
import MarkdownRenderer from '../shared/MarkdownRenderer.vue'
import CopyButton from '../shared/CopyButton.vue'
import StreamingIndicator from './StreamingIndicator.vue'

export default {
    name: 'ChatMessage',

    components: { MarkdownRenderer, CopyButton, StreamingIndicator },

    props: {
        message: {
            type: Object,
            required: true,
            // { role: 'user'|'assistant', content: string, isStreaming: boolean }
        },
    },

    data() {
        return { hovered: false }
    },
}
</script>

<style scoped>
.chat-message {
    display: flex;
    gap: 0.75rem;
    padding: 1rem 1.25rem;
    border-radius: var(--ai-radius);
    transition: background 0.15s;
}

.chat-message--assistant {
    background: var(--ai-bg-soft);
}

.chat-message--user {
    background: transparent;
}

.chat-message:hover {
    background: var(--ai-bg-muted);
}

.cm-avatar {
    flex-shrink: 0;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-top: 2px;
}

.cm-avatar--assistant {
    background: var(--ai-accent-light);
    color: var(--ai-accent);
}

.cm-avatar--user {
    background: var(--ai-bg-muted);
    color: var(--ai-text-muted);
}

.cm-body {
    flex: 1;
    min-width: 0;
}

.cm-role {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--ai-text-muted);
    margin-bottom: 0.25rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.cm-content {
    font-size: 0.9rem;
    line-height: 1.6;
    color: var(--ai-text);
}

.cm-user-text {
    white-space: pre-wrap;
    word-break: break-word;
}

.cm-actions {
    margin-top: 0.4rem;
}
</style>
