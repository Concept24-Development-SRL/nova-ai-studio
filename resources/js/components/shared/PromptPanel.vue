<template>
    <el-dialog
        :model-value="visible"
        @update:model-value="$emit('update:visible', $event)"
        :title="__('Prompt-uri salvate')"
        width="640px"
        :close-on-click-modal="true"
        :append-to-body="false"
    >
        <!-- Tabs -->
        <div class="pp-tabs">
            <button class="pp-tab" :class="{ 'pp-tab--active': activeTab === 'mine' }" @click="activeTab = 'mine'">
                {{ __('Prompt-urile mele') }}
            </button>
            <button class="pp-tab" :class="{ 'pp-tab--active': activeTab === 'shared' }" @click="activeTab = 'shared'">
                {{ __('Prompt-uri partajate') }}
            </button>
        </div>

        <!-- Search -->
        <div class="pp-search-wrap">
            <input v-model="searchQuery" class="pp-search" :placeholder="__('Caută prompt-uri...')" />
        </div>

        <!-- Edit / Create form -->
        <div v-if="editMode" class="pp-form">
            <div class="pp-field">
                <label class="pp-label">{{ __('Titlu prompt') }}</label>
                <input v-model="form.title" class="pp-input" maxlength="255" />
            </div>
            <div class="pp-field">
                <label class="pp-label">{{ __('Conținut prompt') }}</label>
                <textarea v-model="form.content" class="pp-textarea" rows="6" maxlength="5000" />
            </div>
            <div class="pp-form-row">
                <div class="pp-field" style="flex:1">
                    <label class="pp-label">{{ __('Vizibil în') }}</label>
                    <div class="pp-checkboxes">
                        <label class="pp-checkbox"><input v-model="form.for_chat" type="checkbox"> Chat</label>
                        <label class="pp-checkbox"><input v-model="form.for_text" type="checkbox"> Text</label>
                        <label class="pp-checkbox"><input v-model="form.for_image" type="checkbox"> {{ __('Imagini') }}</label>
                        <label class="pp-checkbox"><input v-model="form.for_vision" type="checkbox"> {{ __('Analiză imagine') }}</label>
                    </div>
                </div>
                <div class="pp-field" style="flex:1">
                    <label class="pp-label">{{ __('Partajat') }}</label>
                    <select v-model="form.is_shared" class="pp-input">
                        <option :value="false">{{ __('Doar eu') }}</option>
                        <option :value="true">{{ __('Echipa') }}</option>
                    </select>
                </div>
            </div>
            <div class="pp-form-actions">
                <button class="pp-btn pp-btn--accent" @click="savePrompt" :disabled="saving || !form.title.trim() || !form.content.trim()">
                    {{ saving ? '...' : __('Salvează prompt') }}
                </button>
                <button class="pp-btn" @click="cancelEdit">{{ __('Anulează') }}</button>
            </div>
        </div>

        <!-- Prompt list -->
        <div v-else class="pp-list">
            <div v-if="loading" class="pp-loading">...</div>
            <template v-else>
                <div v-for="p in filteredPrompts" :key="p.id" class="pp-item">
                    <div class="pp-item-body" @click="usePrompt(p)">
                        <div class="pp-item-title">{{ p.title }}</div>
                        <div class="pp-item-preview">{{ p.content.substring(0, 120) }}{{ p.content.length > 120 ? '...' : '' }}</div>
                        <div class="pp-item-meta">
                            <span v-if="p.for_chat" class="pp-badge">Chat</span>
                            <span v-if="p.for_text" class="pp-badge">Text</span>
                            <span v-if="p.for_image" class="pp-badge">Image</span>
                            <span v-if="p.for_vision" class="pp-badge">Vision</span>
                            <span v-if="p.is_shared" class="pp-badge pp-badge--shared">{{ __('Partajat') }}</span>
                        </div>
                    </div>
                    <div v-if="p.user_id === currentUserId" class="pp-item-actions">
                        <button class="pp-icon-btn" @click.stop="editPrompt(p)" :title="__('Editează prompt')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                        </button>
                        <button class="pp-icon-btn pp-icon-btn--danger" @click.stop="deletePrompt(p.id)" :title="__('Șterge')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </div>
                </div>
                <div v-if="!filteredPrompts.length" class="pp-empty">{{ __('Niciun prompt salvat') }}</div>
            </template>
        </div>

        <template #footer>
            <button v-if="!editMode" class="pp-btn pp-btn--accent" @click="startCreate">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                {{ __('Prompt nou') }}
            </button>
        </template>
    </el-dialog>
</template>

<script>
import { ElDialog } from 'element-plus'

export default {
    name: 'PromptPanel',

    components: { ElDialog },

    props: {
        visible: { type: Boolean, default: false },
        scope: { type: String, default: '' },
    },

    emits: ['update:visible', 'use-prompt'],

    data() {
        return {
            prompts: [],
            loading: false,
            saving: false,
            activeTab: 'mine',
            searchQuery: '',
            editMode: false,
            editingId: null,
            form: { title: '', content: '', for_chat: true, for_text: true, for_image: false, for_vision: false, is_shared: false },
        }
    },

    computed: {
        currentUserId() {
            return this.$store?.getters?.currentUser?.id
        },

        filteredPrompts() {
            let list = this.prompts

            // Tab filter
            if (this.activeTab === 'mine') {
                list = list.filter(p => p.user_id === this.currentUserId)
            } else {
                list = list.filter(p => p.is_shared && p.user_id !== this.currentUserId)
            }

            // Search
            if (this.searchQuery.trim()) {
                const q = this.searchQuery.toLowerCase()
                list = list.filter(p =>
                    p.title.toLowerCase().includes(q) || p.content.toLowerCase().includes(q)
                )
            }

            return list
        },
    },

    watch: {
        visible(val) {
            if (val) {
                this.loadPrompts()
                this.editMode = false
            }
        },
    },

    methods: {
        async loadPrompts() {
            this.loading = true
            try {
                const params = this.scope ? `?scope=${this.scope}` : ''
                const res = await Nova.request().get(`/nova-vendor/nova-ai-studio/prompts${params}`)
                if (res.data.success) {
                    this.prompts = res.data.prompts || []
                }
            } catch (e) {
                console.error('Failed to load prompts', e)
            } finally {
                this.loading = false
            }
        },

        usePrompt(prompt) {
            this.$emit('use-prompt', { title: prompt.title, content: prompt.content })
            this.$emit('update:visible', false)
        },

        startCreate() {
            this.editingId = null
            const defaults = { for_chat: true, for_text: true, for_image: false, for_vision: false }
            if (this.scope === 'chat')   { defaults.for_text = false }
            if (this.scope === 'text')   { defaults.for_chat = false }
            if (this.scope === 'image')  { defaults.for_chat = false; defaults.for_text = false; defaults.for_image = true }
            if (this.scope === 'vision') { defaults.for_chat = false; defaults.for_text = false; defaults.for_vision = true }
            this.form = { title: '', content: '', ...defaults, is_shared: false }
            this.editMode = true
        },

        editPrompt(prompt) {
            this.editingId = prompt.id
            this.form = {
                title: prompt.title,
                content: prompt.content,
                for_chat: prompt.for_chat,
                for_text: prompt.for_text,
                for_image: prompt.for_image,
                for_vision: prompt.for_vision,
                is_shared: prompt.is_shared,
            }
            this.editMode = true
        },

        cancelEdit() {
            this.editMode = false
            this.editingId = null
        },

        async savePrompt() {
            if (this.saving) { return }
            this.saving = true
            try {
                if (this.editingId) {
                    await Nova.request().put(`/nova-vendor/nova-ai-studio/prompts/${this.editingId}`, this.form)
                } else {
                    await Nova.request().post('/nova-vendor/nova-ai-studio/prompts', this.form)
                }
                this.editMode = false
                this.editingId = null
                await this.loadPrompts()
            } catch (e) {
                console.error('Failed to save prompt', e)
            } finally {
                this.saving = false
            }
        },

        async deletePrompt(id) {
            try {
                await Nova.request().delete(`/nova-vendor/nova-ai-studio/prompts/${id}`)
                this.prompts = this.prompts.filter(p => p.id !== id)
            } catch (e) {
                console.error('Failed to delete prompt', e)
            }
        },
    },
}
</script>

<style scoped>
.pp-tabs {
    display: flex;
    gap: 0;
    border-bottom: 1px solid var(--ai-border);
    margin-bottom: 0.75rem;
}

.pp-tab {
    flex: 1;
    padding: 0.5rem;
    border: none;
    background: transparent;
    color: var(--ai-text-muted);
    font-size: 0.82rem;
    font-weight: 500;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    transition: color 0.15s, border-color 0.15s;
}

.pp-tab:hover { color: var(--ai-text); }
.pp-tab--active { color: var(--ai-accent); border-bottom-color: var(--ai-accent); }

.pp-search-wrap { margin-bottom: 0.75rem; }

.pp-search {
    width: 100%;
    padding: 0.4rem 0.6rem;
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-sm);
    background: var(--ai-bg-soft);
    color: var(--ai-text);
    font-size: 0.82rem;
    outline: none;
    box-sizing: border-box;
}

.pp-search:focus { border-color: var(--ai-accent); }

.pp-list {
    max-height: 400px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
}

.pp-item {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    padding: 0.6rem 0.75rem;
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-sm);
    transition: border-color 0.15s, background 0.15s;
}

.pp-item:hover { border-color: var(--ai-accent); background: var(--ai-bg-soft); }

.pp-item-body {
    flex: 1;
    min-width: 0;
    cursor: pointer;
}

.pp-item-title {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--ai-text);
    margin-bottom: 0.2rem;
}

.pp-item-preview {
    font-size: 0.78rem;
    color: var(--ai-text-muted);
    line-height: 1.4;
    white-space: pre-line;
    max-height: 3em;
    overflow: hidden;
}

.pp-item-meta {
    display: flex;
    gap: 0.3rem;
    margin-top: 0.3rem;
}

.pp-badge {
    display: inline-block;
    padding: 0.1rem 0.4rem;
    font-size: 0.68rem;
    font-weight: 600;
    border-radius: 10px;
    background: var(--ai-bg-muted);
    color: var(--ai-text-faint);
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.pp-badge--shared { background: var(--ai-accent-light); color: var(--ai-accent); }

.pp-item-actions {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    flex-shrink: 0;
}

.pp-icon-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    border: none;
    background: transparent;
    color: var(--ai-text-faint);
    border-radius: var(--ai-radius-sm);
    cursor: pointer;
    transition: background 0.15s, color 0.15s;
}

.pp-icon-btn:hover { background: var(--ai-bg-muted); color: var(--ai-text); }
.pp-icon-btn--danger:hover { background: #fee2e2; color: var(--ai-red); }
.dark .pp-icon-btn--danger:hover { background: #450a0a; }

.pp-empty {
    padding: 2rem;
    text-align: center;
    color: var(--ai-text-faint);
    font-size: 0.85rem;
}

.pp-loading { padding: 2rem; text-align: center; color: var(--ai-text-faint); }

/* ─── Form ─── */
.pp-form { display: flex; flex-direction: column; gap: 0.6rem; }
.pp-form-row { display: flex; gap: 0.6rem; }
.pp-field { display: flex; flex-direction: column; gap: 0.2rem; }

.pp-label {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--ai-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.pp-input, .pp-textarea {
    width: 100%;
    padding: 0.4rem 0.6rem;
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-sm);
    background: var(--ai-bg-soft);
    color: var(--ai-text);
    font-size: 0.85rem;
    font-family: inherit;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.15s;
}

.pp-input:focus, .pp-textarea:focus { border-color: var(--ai-accent); }
.pp-textarea { resize: vertical; }

.pp-checkboxes { display: flex; gap: 0.75rem; padding-top: 0.3rem; }

.pp-checkbox {
    display: flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.82rem;
    color: var(--ai-text-muted);
    cursor: pointer;
}

.pp-form-actions { display: flex; gap: 0.5rem; margin-top: 0.3rem; }

.pp-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.4rem 0.9rem;
    border: 1px solid var(--ai-border);
    background: var(--ai-bg);
    color: var(--ai-text-muted);
    border-radius: var(--ai-radius-sm);
    font-size: 0.82rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.15s;
}

.pp-btn:hover { background: var(--ai-bg-muted); }

.pp-btn--accent {
    background: var(--ai-accent);
    color: white;
    border-color: var(--ai-accent);
}

.pp-btn--accent:hover { background: var(--ai-accent-hover); }
.pp-btn--accent:disabled { opacity: 0.5; cursor: not-allowed; }
</style>
