<template>
    <div class="prompts-tab">
        <!-- Toolbar -->
        <div class="pt-toolbar">
            <div class="pt-toolbar-left">
                <input v-model="searchQuery" class="pt-search" :placeholder="__('Caută prompt-uri...')" />
                <div class="pt-filters">
                    <button class="pt-filter" :class="{ active: scopeFilter === '' }" @click="scopeFilter = ''">{{ __('Toate') }}</button>
                    <button class="pt-filter" :class="{ active: scopeFilter === 'chat' }" @click="scopeFilter = 'chat'">Chat</button>
                    <button class="pt-filter" :class="{ active: scopeFilter === 'text' }" @click="scopeFilter = 'text'">Text</button>
                    <button class="pt-filter" :class="{ active: scopeFilter === 'image' }" @click="scopeFilter = 'image'">{{ __('Imagini') }}</button>
                    <button class="pt-filter" :class="{ active: scopeFilter === 'vision' }" @click="scopeFilter = 'vision'">{{ __('Analiză imagine') }}</button>
                </div>
            </div>
            <div class="pt-toolbar-right">
                <div class="pt-owner-tabs">
                    <button class="pt-owner-tab" :class="{ active: ownerFilter === 'mine' }" @click="ownerFilter = 'mine'">{{ __('Prompt-urile mele') }}</button>
                    <button class="pt-owner-tab" :class="{ active: ownerFilter === 'shared' }" @click="ownerFilter = 'shared'">{{ __('Prompt-uri partajate') }}</button>
                </div>
                <button class="pt-btn-add" @click="startCreate">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    {{ __('Prompt nou') }}
                </button>
            </div>
        </div>

        <!-- Content: List + Form -->
        <div class="pt-content">
            <!-- List -->
            <div class="pt-list-wrap">
                <div v-if="loading" class="pt-loading">...</div>
                <div v-else-if="!filteredPrompts.length" class="pt-empty">{{ __('Niciun prompt salvat') }}</div>
                <div v-else class="pt-list">
                    <div
                        v-for="p in filteredPrompts"
                        :key="p.id"
                        class="pt-item"
                        :class="{ 'pt-item--active': selectedId === p.id }"
                        @click="selectPrompt(p)"
                    >
                        <div class="pt-item-title">{{ p.title }}</div>
                        <div class="pt-item-preview">{{ p.content.substring(0, 100) }}{{ p.content.length > 100 ? '...' : '' }}</div>
                        <div class="pt-item-meta">
                            <span v-if="p.for_chat" class="pt-badge">Chat</span>
                            <span v-if="p.for_text" class="pt-badge">Text</span>
                            <span v-if="p.for_image" class="pt-badge">Image</span>
                            <span v-if="p.for_vision" class="pt-badge">Vision</span>
                            <span v-if="p.is_shared" class="pt-badge pt-badge--shared">{{ __('Partajat') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail / Edit panel -->
            <div class="pt-detail">
                <template v-if="editMode">
                    <div class="pt-form">
                        <div class="pt-form-header">
                            {{ editingId ? __('Editează prompt') : __('Prompt nou') }}
                        </div>
                        <div class="pt-field">
                            <label class="pt-label">{{ __('Titlu prompt') }}</label>
                            <input v-model="form.title" class="pt-input" maxlength="255" />
                        </div>
                        <div class="pt-field">
                            <label class="pt-label">{{ __('Conținut prompt') }}</label>
                            <textarea v-model="form.content" class="pt-textarea" rows="12" maxlength="5000" />
                        </div>
                        <div class="pt-field">
                            <label class="pt-label">{{ __('Vizibil în') }}</label>
                            <div class="pt-checkboxes">
                                <label class="pt-checkbox"><input v-model="form.for_chat" type="checkbox"> Chat</label>
                                <label class="pt-checkbox"><input v-model="form.for_text" type="checkbox"> Text</label>
                                <label class="pt-checkbox"><input v-model="form.for_image" type="checkbox"> {{ __('Imagini') }}</label>
                                <label class="pt-checkbox"><input v-model="form.for_vision" type="checkbox"> {{ __('Analiză imagine') }}</label>
                            </div>
                        </div>
                        <div class="pt-field">
                            <label class="pt-label">{{ __('Partajat') }}</label>
                            <div class="pt-checkboxes">
                                <label class="pt-checkbox"><input v-model="form.is_shared" type="checkbox"> {{ __('Vizibil pentru echipă') }}</label>
                            </div>
                        </div>
                        <div class="pt-form-actions">
                            <button class="pt-btn pt-btn--accent" @click="savePrompt" :disabled="saving || !form.title.trim() || !form.content.trim()">
                                {{ saving ? '...' : __('Salvează prompt') }}
                            </button>
                            <button class="pt-btn" @click="cancelEdit">{{ __('Anulează') }}</button>
                        </div>
                    </div>
                </template>
                <template v-else-if="selectedPrompt">
                    <div class="pt-view">
                        <div class="pt-view-header">
                            <h3 class="pt-view-title">{{ selectedPrompt.title }}</h3>
                            <div v-if="selectedPrompt.user_id === currentUserId" class="pt-view-actions">
                                <button class="pt-btn pt-btn--small" @click="editPrompt(selectedPrompt)">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                    {{ __('Editează') }}
                                </button>
                                <button class="pt-btn pt-btn--danger pt-btn--small" @click="confirmDelete(selectedPrompt.id)">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    {{ __('Șterge') }}
                                </button>
                            </div>
                        </div>
                        <div class="pt-view-meta">
                            <span v-if="selectedPrompt.for_chat" class="pt-badge">Chat</span>
                            <span v-if="selectedPrompt.for_text" class="pt-badge">Text</span>
                            <span v-if="selectedPrompt.for_image" class="pt-badge">Image</span>
                            <span v-if="selectedPrompt.for_vision" class="pt-badge">Vision</span>
                            <span v-if="selectedPrompt.is_shared" class="pt-badge pt-badge--shared">{{ __('Partajat') }}</span>
                        </div>
                        <div class="pt-view-content">{{ selectedPrompt.content }}</div>
                    </div>
                </template>
                <template v-else>
                    <div class="pt-empty-detail">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="opacity:0.3"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                        <p>{{ __('Selectează un prompt din listă') }}</p>
                    </div>
                </template>
            </div>
        </div>

        <!-- Delete confirmation -->
        <el-dialog v-model="showDeleteConfirm" :title="__('Confirmă ștergerea')" width="380px" :append-to-body="false">
            <p style="margin:0;font-size:0.9rem">{{ __('Ești sigur că vrei să ștergi acest prompt?') }}</p>
            <template #footer>
                <button class="pt-btn" @click="showDeleteConfirm = false">{{ __('Anulează') }}</button>
                <button class="pt-btn pt-btn--danger" @click="deletePrompt" style="margin-left:0.5rem">{{ __('Șterge') }}</button>
            </template>
        </el-dialog>
    </div>
</template>

<script>
import { ElDialog } from 'element-plus'

export default {
    components: { ElDialog },

    data() {
        return {
            prompts: [],
            loading: false,
            saving: false,
            searchQuery: '',
            scopeFilter: '',
            ownerFilter: 'mine',
            selectedId: null,
            editMode: false,
            editingId: null,
            form: { title: '', content: '', for_chat: true, for_text: true, for_image: false, for_vision: false, is_shared: false },
            showDeleteConfirm: false,
            deleteTargetId: null,
        }
    },

    computed: {
        currentUserId() {
            return this.$store?.getters?.currentUser?.id
        },

        selectedPrompt() {
            return this.prompts.find(p => p.id === this.selectedId) || null
        },

        filteredPrompts() {
            let list = this.prompts

            // Owner filter
            if (this.ownerFilter === 'mine') {
                list = list.filter(p => p.user_id === this.currentUserId)
            } else {
                list = list.filter(p => p.is_shared)
            }

            // Scope filter
            if (this.scopeFilter === 'chat') { list = list.filter(p => p.for_chat) }
            if (this.scopeFilter === 'text') { list = list.filter(p => p.for_text) }
            if (this.scopeFilter === 'image') { list = list.filter(p => p.for_image) }
            if (this.scopeFilter === 'vision') { list = list.filter(p => p.for_vision) }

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

    mounted() {
        this.loadPrompts()
    },

    methods: {
        async loadPrompts() {
            this.loading = true
            try {
                const res = await Nova.request().get('/nova-vendor/nova-ai-studio/prompts')
                if (res.data.success) {
                    this.prompts = res.data.prompts || []
                }
            } catch (e) {
                console.error('Failed to load prompts', e)
            } finally {
                this.loading = false
            }
        },

        selectPrompt(p) {
            this.selectedId = p.id
            this.editMode = false
        },

        startCreate() {
            this.editingId = null
            this.selectedId = null
            this.form = { title: '', content: '', for_chat: true, for_text: true, for_image: false, for_vision: false, is_shared: false }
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
                let res
                if (this.editingId) {
                    res = await Nova.request().put(`/nova-vendor/nova-ai-studio/prompts/${this.editingId}`, this.form)
                } else {
                    res = await Nova.request().post('/nova-vendor/nova-ai-studio/prompts', this.form)
                }
                this.editMode = false
                if (res.data.prompt) {
                    this.selectedId = res.data.prompt.id
                }
                this.editingId = null
                await this.loadPrompts()
            } catch (e) {
                console.error('Failed to save prompt', e)
            } finally {
                this.saving = false
            }
        },

        confirmDelete(id) {
            this.deleteTargetId = id
            this.showDeleteConfirm = true
        },

        async deletePrompt() {
            try {
                await Nova.request().delete(`/nova-vendor/nova-ai-studio/prompts/${this.deleteTargetId}`)
                this.prompts = this.prompts.filter(p => p.id !== this.deleteTargetId)
                if (this.selectedId === this.deleteTargetId) { this.selectedId = null }
                this.showDeleteConfirm = false
                this.deleteTargetId = null
            } catch (e) {
                console.error('Failed to delete prompt', e)
            }
        },
    },
}
</script>

<style scoped>
.prompts-tab {
    flex: 1;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

/* ─── Toolbar ─── */
.pt-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    border-bottom: 1px solid var(--ai-border);
    flex-shrink: 0;
    flex-wrap: wrap;
}

.pt-toolbar-left { display: flex; align-items: center; gap: 0.75rem; }
.pt-toolbar-right { display: flex; align-items: center; gap: 0.75rem; }

.pt-search {
    width: 220px;
    padding: 0.35rem 0.6rem;
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-sm);
    background: var(--ai-bg-soft);
    color: var(--ai-text);
    font-size: 0.82rem;
    outline: none;
    box-sizing: border-box;
}

.pt-search:focus { border-color: var(--ai-accent); }

.pt-filters { display: flex; gap: 0.2rem; }

.pt-filter {
    padding: 0.25rem 0.6rem;
    border: 1px solid var(--ai-border);
    border-radius: 4px;
    background: transparent;
    color: var(--ai-text-muted);
    font-size: 0.75rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.15s;
}

.pt-filter:hover { border-color: var(--ai-accent); color: var(--ai-text); }
.pt-filter.active { background: var(--ai-accent-light); color: var(--ai-accent); border-color: var(--ai-accent); font-weight: 600; }

.pt-owner-tabs { display: flex; gap: 0; }

.pt-owner-tab {
    padding: 0.3rem 0.7rem;
    border: 1px solid var(--ai-border);
    background: transparent;
    color: var(--ai-text-muted);
    font-size: 0.78rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.15s;
}

.pt-owner-tab:first-child { border-radius: 4px 0 0 4px; }
.pt-owner-tab:last-child { border-radius: 0 4px 4px 0; border-left: none; }
.pt-owner-tab.active { background: var(--ai-accent); color: white; border-color: var(--ai-accent); }

.pt-btn-add {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.35rem 0.75rem;
    background: var(--ai-accent);
    color: white;
    border: none;
    border-radius: var(--ai-radius-sm);
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
}

.pt-btn-add:hover { background: var(--ai-accent-hover); }

/* ─── Content ─── */
.pt-content {
    flex: 1;
    display: flex;
    overflow: hidden;
}

/* ─── List ─── */
.pt-list-wrap {
    width: 340px;
    flex-shrink: 0;
    border-right: 1px solid var(--ai-border);
    overflow-y: auto;
}

.pt-list { display: flex; flex-direction: column; }

.pt-item {
    padding: 0.65rem 0.85rem;
    border-bottom: 1px solid var(--ai-border);
    cursor: pointer;
    transition: background 0.15s;
}

.pt-item:hover { background: var(--ai-bg-soft); }
.pt-item--active { background: var(--ai-accent-light); border-left: 3px solid var(--ai-accent); }

.pt-item-title {
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--ai-text);
    margin-bottom: 0.15rem;
}

.pt-item-preview {
    font-size: 0.75rem;
    color: var(--ai-text-muted);
    line-height: 1.4;
    max-height: 2.8em;
    overflow: hidden;
}

.pt-item-meta {
    display: flex;
    gap: 0.25rem;
    margin-top: 0.3rem;
}

.pt-badge {
    display: inline-block;
    padding: 0.08rem 0.35rem;
    font-size: 0.65rem;
    font-weight: 600;
    border-radius: 10px;
    background: var(--ai-bg-muted);
    color: var(--ai-text-faint);
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.pt-badge--shared { background: var(--ai-accent-light); color: var(--ai-accent); }

/* ─── Detail ─── */
.pt-detail {
    flex: 1;
    overflow-y: auto;
    padding: 1rem 1.25rem;
}

.pt-empty-detail {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    gap: 0.75rem;
    color: var(--ai-text-faint);
    font-size: 0.85rem;
}

.pt-loading, .pt-empty {
    padding: 2rem;
    text-align: center;
    color: var(--ai-text-faint);
    font-size: 0.85rem;
}

/* ─── View mode ─── */
.pt-view-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.5rem;
}

.pt-view-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--ai-text);
    margin: 0;
}

.pt-view-actions { display: flex; gap: 0.4rem; flex-shrink: 0; }

.pt-view-meta {
    display: flex;
    gap: 0.3rem;
    margin-bottom: 1rem;
}

.pt-view-content {
    font-size: 0.88rem;
    color: var(--ai-text);
    line-height: 1.7;
    white-space: pre-line;
}

/* ─── Form ─── */
.pt-form { display: flex; flex-direction: column; gap: 0.75rem; }

.pt-form-header {
    font-size: 1rem;
    font-weight: 700;
    color: var(--ai-text);
    padding-bottom: 0.5rem;
    border-bottom: 1px solid var(--ai-border);
}

.pt-field { display: flex; flex-direction: column; gap: 0.2rem; }

.pt-label {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--ai-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.pt-input, .pt-textarea {
    width: 100%;
    padding: 0.45rem 0.65rem;
    border: 1px solid var(--ai-border);
    border-radius: var(--ai-radius-sm);
    background: var(--ai-bg-soft);
    color: var(--ai-text);
    font-size: 0.87rem;
    font-family: inherit;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.15s;
}

.pt-input:focus, .pt-textarea:focus { border-color: var(--ai-accent); }
.pt-textarea { resize: vertical; }

.pt-checkboxes { display: flex; gap: 1rem; padding-top: 0.2rem; }

.pt-checkbox {
    display: flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.84rem;
    color: var(--ai-text-muted);
    cursor: pointer;
}

.pt-form-actions { display: flex; gap: 0.5rem; margin-top: 0.5rem; }

/* ─── Buttons ─── */
.pt-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.4rem 0.85rem;
    border: 1px solid var(--ai-border);
    background: var(--ai-bg);
    color: var(--ai-text-muted);
    border-radius: var(--ai-radius-sm);
    font-size: 0.82rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.15s;
}

.pt-btn:hover { background: var(--ai-bg-muted); }

.pt-btn--accent { background: var(--ai-accent); color: white; border-color: var(--ai-accent); }
.pt-btn--accent:hover { background: var(--ai-accent-hover); }
.pt-btn--accent:disabled { opacity: 0.5; cursor: not-allowed; }

.pt-btn--danger { color: var(--ai-red); border-color: var(--ai-red); }
.pt-btn--danger:hover { background: #fee2e2; }
.dark .pt-btn--danger:hover { background: #450a0a; }

.pt-btn--small { padding: 0.3rem 0.6rem; font-size: 0.78rem; }
</style>
