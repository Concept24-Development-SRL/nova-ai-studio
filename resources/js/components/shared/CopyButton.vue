<template>
    <button class="copy-btn" :class="{ copied }" :title="copied ? __('Copiat!') : __('Copiază')" @click="copy">
        <svg v-if="!copied" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="9" y="9" width="13" height="13" rx="2" /><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
        </svg>
        <svg v-else width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12" />
        </svg>
        <span v-if="showLabel">{{ copied ? __('Copiat') : __('Copiază') }}</span>
    </button>
</template>

<script>
export default {
    props: {
        text: { type: String, default: '' },
        showLabel: { type: Boolean, default: false },
    },

    data() {
        return { copied: false }
    },

    methods: {
        async copy() {
            if (!this.text) { return }
            try {
                await navigator.clipboard.writeText(this.text)
                this.copied = true
                setTimeout(() => { this.copied = false }, 2000)
            } catch (e) {
                // fallback
                const el = document.createElement('textarea')
                el.value = this.text
                document.body.appendChild(el)
                el.select()
                document.execCommand('copy')
                document.body.removeChild(el)
                this.copied = true
                setTimeout(() => { this.copied = false }, 2000)
            }
        },
    },
}
</script>

<style scoped>
.copy-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.3rem 0.5rem;
    border-radius: var(--ai-radius-sm);
    border: none;
    background: transparent;
    color: var(--ai-text-muted);
    cursor: pointer;
    font-size: 0.78rem;
    transition: color .15s, background .15s;
    line-height: 1;
}

.copy-btn:hover { background: var(--ai-bg-muted); color: var(--ai-text); }
.copy-btn.copied { color: var(--ai-green); }
</style>
