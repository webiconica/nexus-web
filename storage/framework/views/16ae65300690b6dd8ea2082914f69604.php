<?php
    $pasTenantId = 1;
    if (class_exists(\App\Services\TenantContext::class)) {
        try {
            $pasTenantId = (int) (\App\Services\TenantContext::id() ?: 1);
        } catch (\Throwable $e) {
            $pasTenantId = 1;
        }
    }

    $pasUserId = (int) (auth()->id() ?? 0);
    $pasMode = ($mode ?? 'create') === 'edit' ? 'edit' : 'create';
    $pasPageId = isset($page) && isset($page->id) ? (int) $page->id : 0;
    $pasUpdatedAt = isset($page) && !empty($page->updated_at) ? (int) $page->updated_at->timestamp : 0;

    $pasStorageKey = $pasMode === 'edit'
        ? "cms_page_draft_t{$pasTenantId}_u{$pasUserId}_edit_{$pasPageId}"
        : "cms_page_draft_t{$pasTenantId}_u{$pasUserId}_create";

    $pasConfig = [
        'storage_key'          => $pasStorageKey,
        'mode'                 => $pasMode,
        'page_id'              => $pasPageId,
        'base_updated_at'      => $pasUpdatedAt,
        'has_validation_error' => isset($errors) && $errors->any(),
        'submit_label'         => $pasMode === 'edit' ? 'Guardar Cambios' : 'Crear Página',
    ];
?>

<?php if (! $__env->hasRenderedOnce('a19b84b1-6044-4ab3-aec3-daeef8321a53')): $__env->markAsRenderedOnce('a19b84b1-6044-4ab3-aec3-daeef8321a53'); ?>
<style>
    .pas-banner {
        border: 1px solid #f59e0b;
        background: #fffbeb;
        color: #78350f;
    }
    .pas-floating-bar {
        position: fixed;
        bottom: 18px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 40;
        max-width: min(680px, calc(100vw - 24px));
        width: max-content;
        box-shadow: 0 18px 40px -12px rgba(15, 23, 42, 0.45);
    }
    @media (min-width: 1024px) {
        /* Deja libre la barra lateral (w-64) y la esquina del botón "¿Necesitas ayuda?" */
        .pas-floating-bar {
            left: calc(50% + 4rem);
            max-width: calc(100vw - 30rem);
        }
    }
    @media (max-width: 639px) {
        .pas-floating-bar {
            left: 12px;
            right: 12px;
            bottom: 72px;
            transform: none;
            width: auto;
            max-width: none;
        }
    }
</style>
<?php endif; ?>

<div x-data="pageAutosaveManager()"
     x-init="init()"
     @keydown.window="handleShortcut($event)">

    <!-- Banner de recuperación cuando existe un borrador local no guardado -->
    <div x-show="recoveryAvailable" style="display: none;"
         x-transition
         class="pas-banner mb-6 p-4 rounded-2xl shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-amber-200/70 text-amber-800 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div class="min-w-0 text-xs sm:text-sm">
                <strong class="block font-black text-amber-950">Se encontró un borrador local sin guardar</strong>
                <span class="text-amber-900/90">
                    Último respaldo: <span class="font-semibold" x-text="recoveryTimeLabel"></span>
                    <template x-if="recoveryTitle">
                        <span> · Título: «<span class="font-semibold" x-text="recoveryTitle"></span>»</span>
                    </template>
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" @click="discardDraft()"
                    class="px-3 py-2 rounded-xl bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 text-xs font-bold transition whitespace-nowrap">
                Descartar
            </button>
            <button type="button" @click="restoreDraft()"
                    class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-black transition shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-rotate-left mr-1"></i> Restaurar avance
            </button>
        </div>
    </div>

    <!-- Aviso si localStorage se quedó sin espacio -->
    <div x-show="storageError" style="display: none;"
         class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span>No se pudo guardar el respaldo automático en este navegador (espacio local lleno o bloqueado). Recuerda guardar manualmente.</span>
    </div>

    <!-- Barra flotante de cambios sin guardar + botón rápido de Guardar -->
    <div x-show="isDirty" style="display: none;"
         x-transition
         class="pas-floating-bar bg-slate-900 text-white rounded-2xl px-4 py-2.5 border border-white/15 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0 text-xs">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 shrink-0 animate-pulse"></span>
            <div class="min-w-0">
                <strong class="font-bold text-white block sm:inline">Cambios sin guardar</strong>
                <span class="text-slate-300 sm:ml-2 block sm:inline truncate" x-text="savedStatusText"></span>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" @click="saveNow(true)"
                    class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-slate-200 text-[11px] font-semibold transition whitespace-nowrap"
                    title="Forzar respaldo en este navegador">
                <i class="fa-solid fa-floppy-disk"></i> Respaldar
            </button>
            <button type="button" @click="submitForm()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black transition shadow whitespace-nowrap">
                <i class="fa-solid fa-check"></i>
                <span x-text="cfg.submit_label"></span>
                <span class="hidden md:inline text-[10px] opacity-75 font-mono ml-0.5">(Ctrl+S)</span>
            </button>
        </div>
    </div>
</div>

<script type="application/json" id="cms-page-autosave-config"><?php echo json_encode($pasConfig, 15, 512) ?></script>

<?php if (! $__env->hasRenderedOnce('8b94886e-192b-4b4c-bfe5-d7d4b4fd2982')): $__env->markAsRenderedOnce('8b94886e-192b-4b4c-bfe5-d7d4b4fd2982'); ?>

<script>
function pageAutosaveManager() {
    const FIELD_NAMES = [
        'title',
        'slug',
        'meta_title',
        'meta_keywords',
        'meta_description',
        'favicon_path',
        'og_image_path',
        'head_scripts',
        'footer_scripts'
    ];
    const PENDING_CLEAR_KEY = 'cms_page_draft_pending_clear';

    return {
        cfg: {},
        formEl: null,
        baselineSnapshot: '',
        lastSavedSnapshot: '',
        isDirty: false,
        isSubmitting: false,
        storageError: false,

        recoveryAvailable: false,
        recoveryDraft: null,
        recoveryTimeLabel: '',
        recoveryTitle: '',
        savedAt: null,

        _debounceTimer: null,
        _pollTimer: null,
        _cmBound: false,

        init() {
            try {
                this.cfg = JSON.parse(document.getElementById('cms-page-autosave-config').textContent || '{}');
            } catch (e) {
                this.cfg = {};
                return;
            }

            // Si regresamos tras error de validación, no borrar el respaldo
            if (this.cfg.has_validation_error) {
                try { sessionStorage.removeItem(PENDING_CLEAR_KEY); } catch (e) {}
            }

            this.$nextTick(() => {
                this.formEl = this.findForm();
                if (!this.formEl) return;

                this.bindFormEvents();
                this.waitForEditorAndInit(0);
            });
        },

        findForm() {
            const contentEl = document.getElementById('content')
                || document.querySelector('textarea[name="content"]')
                || document.querySelector('input[name="meta_title"]');
            return contentEl ? contentEl.form : null;
        },

        getCodeMirrorInstance() {
            const ta = this.formEl
                ? (this.formEl.querySelector('#content') || this.formEl.querySelector('textarea[name="content"]'))
                : null;
            if (ta && ta.parentElement) {
                const wrapper = ta.parentElement.querySelector('.CodeMirror');
                if (wrapper && wrapper.CodeMirror) return wrapper.CodeMirror;
            }
            if (window.editor && typeof window.editor.getValue === 'function') {
                return window.editor;
            }
            return null;
        },

        waitForEditorAndInit(attempt) {
            const cm = this.getCodeMirrorInstance();
            if (!cm && attempt < 15) {
                setTimeout(() => this.waitForEditorAndInit(attempt + 1), 150);
                return;
            }

            if (cm && !this._cmBound) {
                this._cmBound = true;
                cm.on('change', () => this.onUserChange());
            }

            this.baselineSnapshot = this.serializeData(this.collectFormData());
            this.lastSavedSnapshot = this.baselineSnapshot;

            if (this.cfg.has_validation_error) {
                this.isDirty = true;
                this.saveNow(false);
            } else {
                this.checkExistingDraft();
            }

            this.startPolling();
        },

        bindFormEvents() {
            const handler = () => this.onUserChange();
            this.formEl.addEventListener('input', handler, true);
            this.formEl.addEventListener('change', handler, true);

            this.formEl.addEventListener('submit', () => {
                // Respaldar una última vez por si falla la validación o red;
                // pages/index.blade.php lo limpia al confirmar el guardado en BD.
                this.saveNow(false);
                this.isSubmitting = true;
                try {
                    sessionStorage.setItem(PENDING_CLEAR_KEY, this.cfg.storage_key);
                } catch (e) {}
            });

            window.addEventListener('beforeunload', (e) => {
                if (this.isDirty && !this.isSubmitting) {
                    this.saveNow(false);
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            window.addEventListener('pagehide', () => {
                if (this.isDirty && !this.isSubmitting) {
                    this.saveNow(false);
                }
            });

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden' && this.isDirty && !this.isSubmitting) {
                    this.saveNow(false);
                }
            });
        },

        startPolling() {
            clearInterval(this._pollTimer);
            this._pollTimer = setInterval(() => {
                if (this.isSubmitting || !this.formEl) return;

                // Enlazar CodeMirror si se inicializó después
                const cm = this.getCodeMirrorInstance();
                if (cm && !this._cmBound) {
                    this._cmBound = true;
                    cm.on('change', () => this.onUserChange());
                }

                this.evaluateDirtyState(false);
            }, 2500);
        },

        collectFormData() {
            const data = {};
            FIELD_NAMES.forEach((name) => {
                const el = this.formEl.querySelector(`[name="${name}"]`);
                data[name] = el ? this.normalizeText(el.value) : '';
            });

            const cm = this.getCodeMirrorInstance();
            const ta = this.formEl.querySelector('#content') || this.formEl.querySelector('textarea[name="content"]');
            const rawContent = cm ? cm.getValue() : (ta ? ta.value : '');
            data.content = this.normalizeText(rawContent);

            return data;
        },

        normalizeText(val) {
            return String(val ?? '').replace(/\r\n/g, '\n');
        },

        serializeData(data) {
            return JSON.stringify(data);
        },

        isEmptyData(data) {
            return FIELD_NAMES.every((k) => !String(data[k] || '').trim())
                && !String(data.content || '').trim();
        },

        onUserChange() {
            if (this.isSubmitting) return;
            clearTimeout(this._debounceTimer);
            this._debounceTimer = setTimeout(() => {
                this.evaluateDirtyState(true);
            }, 800);
        },

        evaluateDirtyState(immediateSave) {
            const currentData = this.collectFormData();
            const currentSnap = this.serializeData(currentData);

            if (currentSnap === this.baselineSnapshot && !this.cfg.has_validation_error) {
                this.isDirty = false;
                return;
            }

            this.isDirty = true;

            if (currentSnap !== this.lastSavedSnapshot || immediateSave) {
                this.saveNow(false, currentData, currentSnap);
            }
        },

        saveNow(manual, preCollectedData = null, preSerialized = null) {
            if (!this.cfg.storage_key || !this.formEl) return;

            const data = preCollectedData || this.collectFormData();
            const snap = preSerialized || this.serializeData(data);

            // En Crear, no guardar si todo está vacío
            if (this.cfg.mode === 'create' && this.isEmptyData(data)) {
                return;
            }

            // En Editar, no sobrescribir un borrador recuperable pendiente si el usuario aún no tocó nada
            if (this.recoveryAvailable && !manual && snap === this.baselineSnapshot) {
                return;
            }

            try {
                const payload = {
                    saved_at: Date.now(),
                    base_updated_at: this.cfg.base_updated_at || 0,
                    mode: this.cfg.mode,
                    page_id: this.cfg.page_id,
                    data
                };
                localStorage.setItem(this.cfg.storage_key, JSON.stringify(payload));
                this.lastSavedSnapshot = snap;
                this.savedAt = payload.saved_at;
                this.storageError = false;
                if (manual) {
                    this.recoveryAvailable = false;
                    this.recoveryDraft = null;
                }
            } catch (e) {
                this.storageError = true;
            }
        },

        checkExistingDraft() {
            let raw = null;
            try {
                raw = localStorage.getItem(this.cfg.storage_key);
            } catch (e) {
                return;
            }
            if (!raw) return;

            let draft = null;
            try {
                draft = JSON.parse(raw);
            } catch (e) {
                try { localStorage.removeItem(this.cfg.storage_key); } catch (err) {}
                return;
            }

            if (!draft || !draft.data || typeof draft.data !== 'object') return;

            // Si en Editar la página ya se guardó en BD después del borrador, descartarlo
            if (this.cfg.mode === 'edit' && this.cfg.base_updated_at > 0 && draft.base_updated_at > 0) {
                if (this.cfg.base_updated_at > draft.base_updated_at) {
                    try { localStorage.removeItem(this.cfg.storage_key); } catch (e) {}
                    return;
                }
            }

            // Si es idéntico a lo que ya está en pantalla, limpiar en silencio
            const draftSnap = this.serializeData(draft.data);
            if (draftSnap === this.baselineSnapshot) {
                try { localStorage.removeItem(this.cfg.storage_key); } catch (e) {}
                return;
            }

            if (this.cfg.mode === 'create' && this.isEmptyData(draft.data)) {
                try { localStorage.removeItem(this.cfg.storage_key); } catch (e) {}
                return;
            }

            this.recoveryDraft = draft;
            this.recoveryTitle = (draft.data.title || '').trim();
            this.recoveryTimeLabel = this.formatRelativeTime(draft.saved_at);
            this.recoveryAvailable = true;
        },

        restoreDraft() {
            if (!this.recoveryDraft || !this.recoveryDraft.data || !this.formEl) return;
            const d = this.recoveryDraft.data;

            FIELD_NAMES.forEach((name) => {
                if (!(name in d)) return;
                const el = this.formEl.querySelector(`[name="${name}"]`);
                if (el) {
                    el.value = d[name] ?? '';
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });

            const html = d.content ?? '';
            const ta = this.formEl.querySelector('#content') || this.formEl.querySelector('textarea[name="content"]');
            const cm = this.getCodeMirrorInstance();
            if (cm) cm.setValue(html);
            if (ta) {
                ta.value = html;
                ta.dispatchEvent(new Event('input', { bubbles: true }));
            }

            // Notificar al Constructor Modular para reconstruir los bloques visualmente
            window.dispatchEvent(new CustomEvent('ai-full-page-generated', { detail: { html } }));

            this.recoveryAvailable = false;
            this.recoveryDraft = null;
            this.savedAt = Date.now();
            this.isDirty = true;
            this.lastSavedSnapshot = this.serializeData(this.collectFormData());
        },

        discardDraft() {
            try { localStorage.removeItem(this.cfg.storage_key); } catch (e) {}
            this.recoveryAvailable = false;
            this.recoveryDraft = null;
            this.savedAt = null;
            this.isDirty = this.serializeData(this.collectFormData()) !== this.baselineSnapshot;
        },

        handleShortcut(e) {
            if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 's') {
                e.preventDefault();
                this.submitForm();
            }
        },

        submitForm() {
            if (!this.formEl) return;
            if (typeof this.formEl.requestSubmit === 'function') {
                this.formEl.requestSubmit();
            } else {
                this.formEl.submit();
            }
        },

        formatRelativeTime(ts) {
            if (!ts) return '';
            try {
                const diffSec = Math.max(0, Math.floor((Date.now() - ts) / 1000));
                if (diffSec < 60) return 'hace unos segundos';
                const diffMin = Math.floor(diffSec / 60);
                if (diffMin < 60) return `hace ${diffMin} min`;
                const dt = new Date(ts);
                return dt.toLocaleString('es-MX', {
                    day: '2-digit',
                    month: 'short',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            } catch (e) {
                return '';
            }
        },

        get savedStatusText() {
            if (!this.savedAt) return 'Respaldo local pendiente…';
            try {
                const hour = new Date(this.savedAt).toLocaleTimeString('es-MX', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
                return `Borrador local guardado (${hour}) · Falta guardar en el servidor`;
            } catch (e) {
                return 'Borrador local guardado · Falta guardar en el servidor';
            }
        }
    };
}
</script>

<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/partials/page-autosave.blade.php ENDPATH**/ ?>