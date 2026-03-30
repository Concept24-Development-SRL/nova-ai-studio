<template>
    <div class="credits-bar">
        <div class="cb-left">
            <span class="cb-label">{{ __('AI Studio') }}</span>
        </div>
        <div class="cb-right">
            <template v-if="loading && credits === null">
                <span class="cb-skeleton" />
            </template>
            <template v-if="credits !== null">
                <span class="cb-badge" :class="creditClass">
                    <svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor">
                        <circle cx="5" cy="5" r="4" />
                    </svg>
                    ${{ formattedCredits }}
                </span>
                <span class="cb-sep">·</span>
                <span class="cb-info">{{ __('Credite') }}</span>
            </template>

            <template v-if="lastCost">
                <span class="cb-sep">·</span>
                <span class="cb-cost">-${{ formatCost(lastCost) }}</span>
            </template>

            <template v-if="sessionCost > 0">
                <span class="cb-sep">·</span>
                <span class="cb-session">{{ __('Sesiune') }}: ${{ formatCost(sessionCost) }}</span>
            </template>

            <button class="cb-refresh" :class="{ spinning: loading }" @click="$emit('refresh')" :title="__('Reîncarcă credite')">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="23 4 23 10 17 10" /><polyline points="1 20 1 14 7 14" />
                    <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15" />
                </svg>
            </button>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        credits: { type: Number, default: null },
        lastCost: { type: Number, default: null },
        sessionCost: { type: Number, default: 0 },
        loading: { type: Boolean, default: false },
    },

    emits: ['refresh'],

    computed: {
        creditsValue() {
            return this.credits !== null ? parseFloat(this.credits) : null
        },

        formattedCredits() {
            return this.creditsValue !== null && !isNaN(this.creditsValue)
                ? this.creditsValue.toFixed(4)
                : '–'
        },

        creditClass() {
            if (this.creditsValue === null || isNaN(this.creditsValue)) { return 'neutral' }
            if (this.creditsValue < 0.1) { return 'danger' }
            if (this.creditsValue < 1) { return 'warning' }
            return 'success'
        },
    },

    methods: {
        formatCost(val) {
            if (!val) { return '0' }
            return val < 0.001 ? val.toFixed(6) : val.toFixed(4)
        },
    },
}
</script>

<style scoped>
.credits-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 1.25rem;
    height: 44px;
    background: var(--ai-bg);
    border-bottom: 1px solid var(--ai-border);
    flex-shrink: 0;
}

.cb-left {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.cb-label {
    font-size: 0.82rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--ai-text-muted);
}

.cb-right {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.78rem;
}

.cb-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.15rem 0.5rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.75rem;
}

.cb-badge.success { background: #d1fae5; color: #065f46; }
.cb-badge.warning { background: #fef3c7; color: #92400e; }
.cb-badge.danger  { background: #fee2e2; color: #991b1b; }
.cb-badge.neutral { background: var(--ai-bg-muted); color: var(--ai-text-muted); }

.dark .cb-badge.success { background: #064e3b; color: #6ee7b7; }
.dark .cb-badge.warning { background: #78350f; color: #fcd34d; }
.dark .cb-badge.danger  { background: #7f1d1d; color: #fca5a5; }

.cb-sep { color: var(--ai-border); }
.cb-info, .cb-session { color: var(--ai-text-muted); }
.cb-cost { color: var(--ai-red); font-weight: 500; }

.cb-skeleton {
    display: inline-block;
    width: 64px;
    height: 18px;
    background: var(--ai-bg-muted);
    border-radius: 20px;
    animation: shimmer 1.5s ease-in-out infinite;
}

.cb-refresh {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: none;
    background: transparent;
    color: var(--ai-text-faint);
    cursor: pointer;
    transition: color .15s, background .15s;
    margin-left: 0.2rem;
}

.cb-refresh:hover { background: var(--ai-bg-muted); color: var(--ai-text); }

.cb-refresh.spinning svg {
    animation: spin 0.8s linear infinite;
}

@keyframes spin { to { transform: rotate(360deg); } }
@keyframes shimmer {
    0%, 100% { opacity: 0.6; }
    50% { opacity: 1; }
}
</style>
