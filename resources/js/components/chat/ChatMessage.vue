<template>
    <div class="chat-message" :class="['chat-message--' + message.role]" @mouseenter="hovered = true" @mouseleave="hovered = false">
        <!-- Avatar -->
        <div class="cm-avatar" :class="'cm-avatar--' + message.role">
            <svg v-if="message.role === 'assistant'" width="16" height="16" viewBox="0 0 640 640" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <path d="M240 88C240 74.7 229.3 64 216 64C202.7 64 192 74.7 192 88L192 128C156.7 128 128 156.7 128 192L88 192C74.7 192 64 202.7 64 216C64 229.3 74.7 240 88 240L128 240L128 296L88 296C74.7 296 64 306.7 64 320C64 333.3 74.7 344 88 344L128 344L128 400L88 400C74.7 400 64 410.7 64 424C64 437.3 74.7 448 88 448L128 448C128 483.3 156.7 512 192 512L192 552C192 565.3 202.7 576 216 576C229.3 576 240 565.3 240 552L240 512L296 512L296 552C296 565.3 306.7 576 320 576C333.3 576 344 565.3 344 552L344 512L400 512L400 552C400 565.3 410.7 576 424 576C437.3 576 448 565.3 448 552L448 512C483.3 512 512 483.3 512 448L552 448C565.3 448 576 437.3 576 424C576 410.7 565.3 400 552 400L512 400L512 344L552 344C565.3 344 576 333.3 576 320C576 306.7 565.3 296 552 296L512 296L512 240L552 240C565.3 240 576 229.3 576 216C576 202.7 565.3 192 552 192L512 192C512 156.7 483.3 128 448 128L448 88C448 74.7 437.3 64 424 64C410.7 64 400 74.7 400 88L400 128L344 128L344 88C344 74.7 333.3 64 320 64C306.7 64 296 74.7 296 88L296 128L240 128L240 88zM176 192C176 183.2 183.2 176 192 176L448 176C456.8 176 464 183.2 464 192L464 448C464 456.8 456.8 464 448 464L192 464C183.2 464 176 456.8 176 448L176 192zM400 236C389 236 380 245 380 256L380 384C380 395 389 404 400 404C411 404 420 395 420 384L420 256C420 245 411 236 400 236zM298.3 248C295.1 240.7 287.9 236 280 236C272.1 236 264.9 240.7 261.7 248L205.7 376C201.3 386.1 205.9 397.9 216 402.3C226.1 406.7 237.9 402.1 242.3 392L247.6 380L312.4 380L317.7 392C322.1 402.1 333.9 406.7 344 402.3C354.1 397.9 358.7 386.1 354.3 376L298.3 248zM280 305.9L294.9 340L265.1 340L280 305.9z"/>
            </svg>
            <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
            </svg>
        </div>

        <!-- Content -->
        <div class="cm-body">
            <div class="cm-role">{{ message.role === 'assistant' ? __('AI') : __('Tu') }}</div>
            <div class="cm-content">
                <StreamingIndicator v-if="message.isStreaming && !message.content" />
                <MarkdownRenderer v-else-if="message.role === 'assistant'" :content="message.content" />
                <div v-else class="cm-user-text">{{ userText(message) }}</div>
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

    methods: {
        userText(message) {
            if (message.displayText) { return message.displayText }
            if (typeof message.content === 'string') { return message.content }
            if (Array.isArray(message.content)) {
                return message.content.filter(b => b.type === 'text').map(b => b.text).join(' ')
            }
            return ''
        },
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
