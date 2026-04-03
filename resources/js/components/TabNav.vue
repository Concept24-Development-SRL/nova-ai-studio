<template>
    <div class="tab-nav">
        <button
            v-for="tab in tabs"
            :key="tab.id"
            class="tn-tab"
            :class="{ active: active === tab.id }"
            @click="$emit('change', tab.id)"
        >
            <span class="tn-icon" v-html="tab.icon" />
            <span class="tn-label">{{ tab.label }}</span>
            <span v-if="tab.badge" class="tn-badge">{{ tab.badge }}</span>
        </button>
    </div>
</template>

<script>
export default {
    props: {
        active: { type: String, default: 'chat' },
    },

    emits: ['change'],

    data() {
        return {
            tabs: [
                {
                    id: 'chat',
                    label: this.__('Chat'),
                    icon: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
                },
                {
                    id: 'text',
                    label: this.__('Text'),
                    icon: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>',
                },
                {
                    id: 'image',
                    label: this.__('Imagini'),
                    icon: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>',
                },
                {
                    id: 'vision',
                    label: this.__('Analiză imagine'),
                    icon: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
                },
                {
                    id: 'video',
                    label: this.__('Video'),
                    icon: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>',
                    badge: 'experimental',
                },
                {
                    id: 'prompts',
                    label: this.__('Prompt-uri'),
                    icon: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>',
                },
            ],
        }
    },
}
</script>

<style scoped>
.tab-nav {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.5rem 1rem;
    background: var(--ai-bg);
    border-bottom: 1px solid var(--ai-border);
    flex-shrink: 0;
}

.tn-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.35rem 0.85rem;
    border-radius: 6px;
    border: none;
    background: transparent;
    color: var(--ai-text-muted);
    font-size: 0.83rem;
    font-weight: 500;
    cursor: pointer;
    transition: color .15s, background .15s;
    line-height: 1;
}

.tn-tab:hover {
    background: var(--ai-bg-muted);
    color: var(--ai-text);
}

.tn-tab.active {
    background: var(--ai-accent-light);
    color: var(--ai-accent);
    font-weight: 600;
}

.tn-icon {
    display: flex;
    align-items: center;
    flex-shrink: 0;
}

.tn-label {
    white-space: nowrap;
}

.tn-badge {
    font-size: 0.58rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.08rem 0.3rem;
    border-radius: 3px;
    background: #f59e0b;
    color: white;
    line-height: 1.2;
}
</style>
