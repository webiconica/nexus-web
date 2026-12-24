<?php
    $allSettings = \App\Models\Setting::pluck('value', 'key')->toArray();

    // Extraer Sistema de Diseño (Google Fonts + tailwind.config) desde Settings
    $designSystem = $allSettings['tailwind_config_script'] ?? $allSettings['tailwind_config'] ?? '';
    if (empty(trim($designSystem)) && !empty($allSettings['head_scripts'])) {
        $extracted = [];
        if (preg_match('/<link[^>]*fonts\.googleapis\.com[^>]*>/i', $allSettings['head_scripts'], $fontMatch)) {
            $extracted[] = $fontMatch[0];
        }
        if (preg_match('/<script[^>]*>[\s\S]*?tailwind\.config[\s\S]*?<\/script>/i', $allSettings['head_scripts'], $twMatch)) {
            $extracted[] = $twMatch[0];
        }
        $designSystem = implode("\n", $extracted);
    }

    $previewConfigPayload = [
        'site_name'     => $allSettings['site_name'] ?? config('app.name'),
        'design_system' => $designSystem,
        'base_url'      => rtrim(url('/'), '/') . '/',
    ];
?>

<?php if (! $__env->hasRenderedOnce('7b4f20ca-16a0-4b7e-a2f8-28fe27c20f86')): $__env->markAsRenderedOnce('7b4f20ca-16a0-4b7e-a2f8-28fe27c20f86'); ?>
<style>
    .mlp-backdrop {
        z-index: 130;
    }
    .mlp-shell {
        width: 100%;
        max-width: 96rem;
        height: 94dvh;
        display: flex;
        flex-direction: column;
    }
    .mlp-stage {
        flex: 1 1 0%;
        min-height: 0;
        overflow: auto;
        background: #cbd5e1;
        background-image: radial-gradient(#94a3b8 0.75px, transparent 0.75px);
        background-size: 16px 16px;
        display: flex;
        justify-content: center;
        align-items: stretch;
        padding: 12px;
    }
    .mlp-frame-wrap {
        background: #ffffff;
        height: 100%;
        min-height: 460px;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 20px 50px -15px rgba(15, 23, 42, 0.35);
        border: 1px solid rgba(15, 23, 42, 0.12);
        transition: width 0.25s ease;
    }
    .mlp-frame-wrap[data-viewport="desktop"] { width: 100%; }
    .mlp-frame-wrap[data-viewport="tablet"]  { width: 768px; max-width: 100%; }
    .mlp-frame-wrap[data-viewport="mobile"]  { width: 390px; max-width: 100%; }
    .mlp-iframe {
        width: 100%;
        height: 100%;
        border: 0;
        display: block;
        background: #ffffff;
    }
</style>
<?php endif; ?>

<div x-data="moduleLivePreviewModal()"
     x-init="init()"
     @open-module-preview.window="openPreview($event.detail)"
     @keydown.escape.window="if (isOpen) close()">

    <template x-teleport="body">
        <div x-show="isOpen" style="display: none;"
             @click.self="close()"
             class="mlp-backdrop fixed inset-0 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-2 sm:p-4"
             x-transition>
            <div class="mlp-shell bg-white rounded-2xl sm:rounded-3xl shadow-2xl overflow-hidden border border-slate-200">

                <!-- Barra superior de controles -->
                <div class="px-4 py-3 bg-brandDark text-white flex flex-wrap items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="hidden sm:flex w-9 h-9 rounded-xl bg-brandLight/20 text-brandLight items-center justify-center shrink-0">
                            <i class="fa-solid fa-eye"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-black text-sm sm:text-base tracking-wide truncate" x-text="headerTitle"></h3>
                            <p class="text-[11px] text-purple-200/80 truncate">
                                Renderizado aislado con Tailwind CDN, paleta de <strong class="text-white" x-text="cfg.site_name"></strong> y los 4 plugins de Alpine.js.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <!-- Alternador: Solo bloque vs Toda la página -->
                        <div x-show="items.length > 0" class="inline-flex bg-white/10 p-1 rounded-xl border border-white/15">
                            <button type="button" @click="setScope('single')"
                                    :class="scope === 'single' ? 'bg-brandLight text-slate-950 font-black' : 'text-purple-100 hover:text-white font-semibold'"
                                    class="px-2.5 py-1 rounded-lg text-[11px] whitespace-nowrap transition">
                                Solo este bloque
                            </button>
                            <button type="button" @click="setScope('all')"
                                    :class="scope === 'all' ? 'bg-emerald-400 text-slate-950 font-black' : 'text-purple-100 hover:text-white font-semibold'"
                                    class="px-2.5 py-1 rounded-lg text-[11px] whitespace-nowrap transition">
                                Toda la página (<span x-text="items.length"></span>)
                            </button>
                        </div>

                        <!-- Navegar entre bloques en modo individual -->
                        <div x-show="scope === 'single' && items.length > 1" style="display: none;"
                             class="inline-flex items-center bg-white/10 rounded-xl border border-white/15 overflow-hidden">
                            <button type="button" @click="prevBlock()" :disabled="activeIndex === 0"
                                    class="px-2.5 py-1.5 text-xs hover:bg-white/15 disabled:opacity-30 transition" title="Bloque anterior">
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>
                            <span class="px-2 text-[11px] font-mono font-bold whitespace-nowrap"
                                  x-text="(activeIndex + 1) + ' / ' + items.length"></span>
                            <button type="button" @click="nextBlock()" :disabled="activeIndex >= items.length - 1"
                                    class="px-2.5 py-1.5 text-xs hover:bg-white/15 disabled:opacity-30 transition" title="Siguiente bloque">
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>

                        <!-- Tamaños de pantalla (no recargan el iframe) -->
                        <div class="hidden sm:inline-flex bg-white/10 p-1 rounded-xl border border-white/15">
                            <button type="button" @click="viewport = 'desktop'"
                                    :class="viewport === 'desktop' ? 'bg-white text-brandDark' : 'text-purple-100 hover:text-white'"
                                    class="px-2 py-1 rounded-lg text-xs transition" title="Escritorio (100%)">
                                <i class="fa-solid fa-desktop"></i>
                            </button>
                            <button type="button" @click="viewport = 'tablet'"
                                    :class="viewport === 'tablet' ? 'bg-white text-brandDark' : 'text-purple-100 hover:text-white'"
                                    class="px-2 py-1 rounded-lg text-xs transition" title="Tablet (768px)">
                                <i class="fa-solid fa-tablet-screen-button"></i>
                            </button>
                            <button type="button" @click="viewport = 'mobile'"
                                    :class="viewport === 'mobile' ? 'bg-white text-brandDark' : 'text-purple-100 hover:text-white'"
                                    class="px-2 py-1 rounded-lg text-xs transition" title="Móvil (390px)">
                                <i class="fa-solid fa-mobile-screen-button"></i>
                            </button>
                        </div>

                        <!-- Recargar para repetir animaciones x-intersect -->
                        <button type="button" @click="reloadFrame()"
                                class="px-2.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition whitespace-nowrap"
                                title="Recargar vista previa (repite animaciones de scroll)">
                            <i class="fa-solid fa-rotate-right"></i>
                        </button>

                        <button type="button" @click="close()"
                                class="text-purple-200 hover:text-white text-xl leading-none p-1.5"
                                title="Cerrar vista previa">
                            <i class="fa-solid fa-times"></i>
                        </button>
                    </div>
                </div>

                <!-- Lienzo con iframe aislado -->
                <div class="mlp-stage">
                    <div class="mlp-frame-wrap" :data-viewport="viewport">
                        <iframe x-ref="previewFrame"
                                class="mlp-iframe"
                                sandbox="allow-scripts allow-forms allow-modals allow-popups"
                                title="Vista previa en vivo del módulo"></iframe>
                    </div>
                </div>

                <!-- Pie informativo -->
                <div class="px-4 py-2 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600 shrink-0">
                    <span>
                        <i class="fa-solid fa-circle-info text-indigo-500 mr-1"></i>
                        Los envíos de formularios y enlaces internos están simulados aquí para no crear leads ni salir del editor.
                    </span>
                    <span class="font-mono text-slate-500"
                          x-text="viewport === 'desktop' ? 'Escritorio (100%)' : (viewport === 'tablet' ? 'Tablet (768px)' : 'Móvil (390px)')"></span>
                </div>
            </div>
        </div>
    </template>
</div>

<script type="application/json" id="cms-live-preview-config"><?php echo json_encode($previewConfigPayload, 15, 512) ?></script>

<?php if (! $__env->hasRenderedOnce('bb17f647-fdbd-40fc-b05f-70d2a373841c')): $__env->markAsRenderedOnce('bb17f647-fdbd-40fc-b05f-70d2a373841c'); ?>

<script>
function moduleLivePreviewModal() {
    return {
        isOpen: false,
        cfg: {},
        scope: 'single',
        viewport: 'desktop',
        items: [],
        activeIndex: 0,
        rawFallbackHtml: '',

        init() {
            try {
                this.cfg = JSON.parse(document.getElementById('cms-live-preview-config').textContent || '{}');
            } catch (e) {
                this.cfg = {};
            }
        },

        get headerTitle() {
            if (this.scope === 'all') {
                return `Vista Previa Completa (${this.items.length || 1} bloque${this.items.length === 1 ? '' : 's'})`;
            }
            const current = this.items[this.activeIndex];
            const name = current && current.title ? current.title : `Bloque #${this.activeIndex + 1}`;
            return `Vista Previa — #${this.activeIndex + 1} ${name}`;
        },

        openPreview(detail) {
            const d = detail || {};
            this.items = Array.isArray(d.items)
                ? d.items.map((it, i) => ({
                    title: (it && it.title) ? String(it.title) : `Bloque #${i + 1}`,
                    html: (it && it.html) ? String(it.html) : ''
                }))
                : [];
            this.rawFallbackHtml = typeof d.rawHtml === 'string' ? d.rawHtml : '';

            if (this.items.length === 0) {
                this.scope = 'all';
                this.activeIndex = 0;
            } else {
                this.scope = d.scope === 'all' ? 'all' : 'single';
                this.activeIndex = (typeof d.index === 'number' && d.index >= 0 && d.index < this.items.length)
                    ? d.index
                    : 0;
            }

            this.viewport = d.viewport || 'desktop';
            this.isOpen = true;

            this.$nextTick(() => this.renderFrame());
        },

        close() {
            this.isOpen = false;
            if (this.$refs.previewFrame) {
                this.$refs.previewFrame.srcdoc = '';
            }
        },

        setScope(newScope) {
            if (this.scope === newScope) return;
            this.scope = newScope;
            this.renderFrame();
        },

        prevBlock() {
            if (this.activeIndex <= 0) return;
            this.activeIndex--;
            this.renderFrame();
        },

        nextBlock() {
            if (this.activeIndex >= this.items.length - 1) return;
            this.activeIndex++;
            this.renderFrame();
        },

        reloadFrame() {
            const frame = this.$refs.previewFrame;
            if (!frame) return;
            frame.srcdoc = '';
            setTimeout(() => {
                if (this.isOpen && this.$refs.previewFrame) {
                    this.$refs.previewFrame.srcdoc = this.buildSrcdoc();
                }
            }, 30);
        },

        renderFrame() {
            if (!this.$refs.previewFrame) return;
            this.$refs.previewFrame.srcdoc = this.buildSrcdoc();
        },

        escapeAttr(str) {
            return String(str || '')
                .replace(/&/g, '&')
                .replace(/"/g, '"')
                .replace(/</g, '<')
                .replace(/>/g, '>');
        },

        getCurrentHtml() {
            if (this.scope === 'all') {
                if (this.items.length > 0) {
                    return this.items.map(i => i.html).join('\n\n');
                }
                return this.rawFallbackHtml || '';
            }
            return (this.items[this.activeIndex] && this.items[this.activeIndex].html)
                ? this.items[this.activeIndex].html
                : (this.rawFallbackHtml || '');
        },

        buildSrcdoc() {
            const contentHtml = this.getCurrentHtml().trim() ||
                '<div class="p-12 text-center text-slate-500 font-sans">No hay contenido HTML para mostrar en este bloque.</div>';

            const designSystem = (this.cfg.design_system || '').trim();
            const hasFonts = /fonts\.googleapis\.com/i.test(designSystem);
            const hasTwConfig = /tailwind\.config\s*=/i.test(designSystem);
            const baseUrl = this.escapeAttr(this.cfg.base_url || '/');

            const fallbackFont = hasFonts
                ? ''
                : '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">';

            const fallbackTwConfig = hasTwConfig
                ? ''
                : `<script>
tailwind.config = {
    theme: {
        extend: {
            fontFamily: { sans: ['"Inter"', 'sans-serif'] },
            colors: {
                brandDark: '#1A0B5E',
                brandLight: '#9484F7',
                brandGray: '#606060',
                brandBg: '#FBFBFE'
            }
        }
    }
};
<\/script>`;

const safeDesignSystem = designSystem;


            return `<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <base href="${baseUrl}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    ${fallbackFont}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"><\/script>
    ${safeDesignSystem}
    ${fallbackTwConfig}
    <style>
        [x-cloak] { display: none !important; }
        html { scroll-behavior: smooth; }
        .glow-effect { box-shadow: 0 0 50px -10px rgba(148, 132, 247, 0.35); }
        .feature-card:hover .icon-wrapper { background-color: #9484F7; color: white; transform: scale(1.1); }
        .text-gradient { background: linear-gradient(to right, #9484F7, #1A0B5E); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; color: transparent; }
    </style>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('appState', () => ({
                mobileMenuOpen: false,
                isSubmitting: false,
                toast: { show: false, message: '' },
                showToast(msg) {
                    this.toast.message = msg;
                    this.toast.show = true;
                    clearTimeout(this._toastTimer);
                    this._toastTimer = setTimeout(() => { this.toast.show = false; }, 3500);
                },
                sendWhatsAppMessage() {
                    if (this.isSubmitting) return;
                    this.isSubmitting = true;
                    setTimeout(() => {
                        this.isSubmitting = false;
                        this.showToast('Vista previa: el formulario guardaría en CRM y abriría WhatsApp.');
                    }, 550);
                }
            }));
        });

        document.addEventListener('click', (e) => {
            const link = e.target.closest('a[href]');
            if (!link) return;
            const href = (link.getAttribute('href') || '').trim();
            if (!href) return;
            if (href === '#carrito') {
                e.preventDefault();
                window.dispatchEvent(new CustomEvent('preview-toast', { detail: 'Vista previa: abriría el drawer del carrito (#carrito).' }));
                return;
            }
            if (href.startsWith('#')) return;
            e.preventDefault();
            window.dispatchEvent(new CustomEvent('preview-toast', { detail: 'Enlace deshabilitado en vista previa: ' + href }));
        });
    <\/script>
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/intersect@3.x.x/dist/cdn.min.js"><\/script>
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"><\/script>
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/focus@3.x.x/dist/cdn.min.js"><\/script>
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/mask@3.x.x/dist/cdn.min.js"><\/script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"><\/script>
</head>
<body x-data="appState"
      @preview-toast.window="showToast($event.detail)"
      class="bg-brandBg text-gray-800 font-sans antialiased overflow-x-hidden min-h-screen">

    <main>
        ${contentHtml}
    </main>

    <div x-show="toast.show" x-cloak
         x-transition
         class="fixed bottom-4 right-4 z-50 bg-slate-900 text-white px-4 py-3 rounded-xl shadow-2xl text-xs font-semibold border border-white/15 max-w-sm">
        <i class="fa-solid fa-circle-info text-brandLight mr-1.5"></i>
        <span x-text="toast.message"></span>
    </div>
</body>
</html>`;
        }
    };
}
</script>

<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/partials/module-live-preview-modal.blade.php ENDPATH**/ ?>