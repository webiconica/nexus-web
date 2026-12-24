<?php
    $gfpRole       = ($role ?? 'body') === 'heading' ? 'heading' : 'body';
    $gfpLabel      = $label ?? ($gfpRole === 'heading' ? 'Tipografía de Encabezados (H1–H6)' : 'Tipografía de Contenido / Párrafos');
    $gfpAllowEmpty = (bool) ($allowEmpty ?? ($gfpRole === 'heading'));
    $gfpEmptyLabel = $emptyLabel ?? 'Misma que el contenido';
    $gfpHint       = $hint ?? ($gfpRole === 'heading'
        ? 'Opcional. Aplica a H1–H6, blog y clase font-heading.'
        : 'Base para párrafos, botones, menús y textos.');

    $gfpConfig = [
        'endpoint'    => route('admin.settings.google-fonts'),
        'role'        => $gfpRole,
        'allow_empty' => $gfpAllowEmpty,
        'empty_label' => $gfpEmptyLabel,
    ];
?>

<?php if (! $__env->hasRenderedOnce('b437f6e1-ba29-4c80-864f-9e37566175f0')): $__env->markAsRenderedOnce('b437f6e1-ba29-4c80-864f-9e37566175f0'); ?>
<style>
    .gfp-dropdown {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 6px);
        z-index: 60;
        box-shadow: 0 22px 45px -12px rgba(15, 23, 42, 0.25);
    }
    .gfp-list {
        max-height: 290px;
        overflow-y: auto;
    }
    .gfp-min-w {
        min-width: 0;
    }
</style>
<?php endif; ?>

<div x-data="googleFontPicker(<?php echo \Illuminate\Support\Js::from($gfpConfig)->toHtml() ?>)"
     x-init="init()"
     @click.outside="isOpen = false"
     @keydown.escape.window="isOpen = false"
     @cms-font-sync.window="syncFromParent($event.detail)"
     class="relative space-y-1.5">

    <div class="flex items-center justify-between gap-2">
        <label class="block text-[11px] font-bold uppercase text-gray-500 truncate">
            <?php echo e($gfpLabel); ?>

        </label>
        <span class="text-[10px] font-semibold text-indigo-600 shrink-0" x-show="fonts.length > 0" x-text="statusLabel"></span>
    </div>

    <!-- Botón disparador -->
    <button type="button"
            @click="toggleOpen()"
            class="w-full px-3 py-2 bg-white rounded-xl border border-gray-300 hover:border-indigo-500 flex items-center justify-between gap-2 text-left transition shadow-sm">
        <div class="gfp-min-w flex-1">
            <span class="block text-sm font-bold text-gray-900 truncate"
                  :style="displayFontName ? `font-family: '${displayFontName}', ${displayGeneric};` : ''"
                  x-text="triggerTitle"></span>
            <span class="block text-[10px] text-gray-400 truncate" x-text="selectedMetaLabel"></span>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <span x-show="cfg.allow_empty && selectedFont"
                  @click.stop="clearFont()"
                  title="Usar la misma del contenido"
                  class="w-5 h-5 rounded-md hover:bg-rose-50 text-gray-400 hover:text-rose-600 flex items-center justify-center transition">
                <i class="fa-solid fa-xmark text-[10px]"></i>
            </span>
            <i class="fa-solid fa-chevron-down text-xs text-gray-400 transition-transform"
               :class="isOpen ? 'rotate-180 text-indigo-600' : ''"></i>
        </div>
    </button>

    <p class="text-[10px] text-gray-400"><?php echo e($gfpHint); ?></p>

    <!-- Panel desplegable con búsqueda y categorías -->
    <div x-show="isOpen" style="display: none;"
         class="gfp-dropdown bg-white rounded-2xl border border-gray-200 overflow-hidden">

        <!-- Barra de búsqueda + actualizar -->
        <div class="p-3 bg-gray-50 border-b border-gray-100 space-y-2.5">
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass text-xs text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" x-ref="searchInput" x-model="search"
                           @input="visibleLimit = 30; scheduleLoadVisible()"
                           placeholder="Buscar fuente (ej. Playfair, Sora, Lora, Bebas...)"
                           class="w-full pl-8 pr-3 py-2 bg-white rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-indigo-500">
                </div>
                <button type="button" @click="loadCatalog(true)" :disabled="loading"
                        title="Recargar catálogo desde Google Fonts"
                        class="px-2.5 py-2 bg-white hover:bg-indigo-50 text-gray-600 hover:text-indigo-700 border border-gray-200 rounded-xl text-xs font-bold transition shrink-0">
                    <i class="fa-solid fa-rotate" :class="loading ? 'fa-spin' : ''"></i>
                </button>
            </div>

            <!-- Filtros por categoría -->
            <div class="flex flex-wrap gap-1">
                <template x-for="cat in categories" :key="cat.key">
                    <button type="button" @click="category = cat.key; visibleLimit = 30; scheduleLoadVisible()"
                            :class="category === cat.key ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-100'"
                            class="px-2.5 py-1 rounded-lg border text-[10px] font-bold transition"
                            x-text="cat.label"></button>
                </template>
            </div>
        </div>

        <!-- Lista filtrada -->
        <div class="gfp-list divide-y divide-gray-100">
            <!-- Opción heredar cuerpo (solo cuando allowEmpty está activo) -->
            <button type="button"
                    x-show="cfg.allow_empty && !search.trim() && category === 'all'"
                    @click="clearFont()"
                    :class="!selectedFont ? 'bg-indigo-50/90 border-l-4 border-indigo-600' : 'hover:bg-gray-50'"
                    class="w-full px-3.5 py-2.5 flex items-center justify-between gap-3 text-left transition">
                <div class="gfp-min-w flex-1">
                    <span class="block text-xs font-bold text-indigo-900" x-text="cfg.empty_label"></span>
                    <span class="block text-[10px] text-gray-400">
                        Hereda <span x-text="bodyFallbackFont"></span> (carga solo 1 fuente)
                    </span>
                </div>
                <i x-show="!selectedFont" class="fa-solid fa-check text-indigo-600 text-xs shrink-0"></i>
            </button>

            <div x-show="loading && fonts.length === 0" class="py-8 text-center text-xs text-gray-400">
                <i class="fa-solid fa-spinner fa-spin text-xl mb-2"></i>
                <p>Cargando catálogo de Google Fonts...</p>
            </div>

            <div x-show="!loading && filteredFonts.length === 0" class="py-8 text-center text-xs text-gray-400">
                No se encontraron fuentes con ese filtro.
            </div>

            <template x-for="f in visibleFonts" :key="f.family">
                <button type="button"
                        @click="selectFont(f)"
                        @mouseenter="ensureFontLoaded(f)"
                        :class="selectedFont === f.family ? 'bg-indigo-50/90 border-l-4 border-indigo-600' : 'hover:bg-gray-50'"
                        class="w-full px-3.5 py-2.5 flex items-center justify-between gap-3 text-left transition">
                    <div class="gfp-min-w flex-1">
                        <span class="block text-sm text-gray-900 truncate"
                              :style="`font-family: '${f.family}', ${cssGeneric(f.category)};`"
                              x-text="f.family"></span>
                        <span class="block text-[10px] text-gray-400">
                            <span x-text="categoryName(f.category)"></span> · <span x-text="f.weights_label"></span>
                        </span>
                    </div>
                    <i x-show="selectedFont === f.family" class="fa-solid fa-check text-indigo-600 text-xs shrink-0"></i>
                </button>
            </template>

            <!-- Botón cargar más -->
            <div x-show="filteredFonts.length > visibleLimit" class="p-2.5 text-center bg-gray-50">
                <button type="button" @click="visibleLimit += 40; scheduleLoadVisible()"
                        class="px-4 py-1.5 rounded-xl bg-white hover:bg-indigo-50 border border-gray-200 text-xs font-bold text-indigo-700 transition">
                    Mostrar más (<span x-text="filteredFonts.length - visibleLimit"></span> restantes)
                </button>
            </div>
        </div>
    </div>
</div>

<?php if (! $__env->hasRenderedOnce('db3be538-210a-4361-925c-5180c88f368e')): $__env->markAsRenderedOnce('db3be538-210a-4361-925c-5180c88f368e'); ?>

<script>
window.__cmsLoadedFontLinks = window.__cmsLoadedFontLinks || new Set();
window.__cmsGoogleFontsMap  = window.__cmsGoogleFontsMap || {};

function googleFontPicker(config) {
    return {
        cfg: config || { role: 'body', allow_empty: false, empty_label: 'Misma que el contenido' },
        isOpen: false,
        loading: false,
        source: '',
        fonts: [],
        search: '',
        category: 'all',
        visibleLimit: 30,
        selectedFont: '',
        selectedMeta: null,
        bodyFallbackFont: 'Plus Jakarta Sans',
        _loadTimer: null,

        categories: [
            { key: 'all',         label: 'Todas' },
            { key: 'sans-serif',  label: 'Sans Serif' },
            { key: 'serif',       label: 'Serif' },
            { key: 'display',     label: 'Display' },
            { key: 'handwriting', label: 'Script' },
            { key: 'monospace',   label: 'Mono' }
        ],

        init() {
            let savedTheme = null;
            try {
                savedTheme = JSON.parse(document.getElementById('saved-theme-json')?.textContent || 'null');
            } catch (e) {}

            this.bodyFallbackFont = (savedTheme && savedTheme.font) ? savedTheme.font : 'Plus Jakarta Sans';

            if (this.cfg.role === 'heading') {
                this.selectedFont = (savedTheme && savedTheme.heading_font) ? savedTheme.heading_font : '';
            } else {
                this.selectedFont = this.bodyFallbackFont;
            }

            this.loadCatalog(false);
        },

        get statusLabel() {
            if (this.source === 'fallback') return this.fonts.length + ' (respaldo)';
            return this.fonts.length.toLocaleString('es-MX') + ' disp.';
        },

        get displayFontName() {
            return this.selectedFont || (this.cfg.role === 'heading' ? this.bodyFallbackFont : '');
        },

        get displayGeneric() {
            const name = this.displayFontName;
            const meta = (name && window.__cmsGoogleFontsMap[name]) || this.selectedMeta;
            return this.cssGeneric(meta ? meta.category : 'sans-serif');
        },

        get triggerTitle() {
            if (!this.selectedFont && this.cfg.allow_empty) {
                return this.cfg.empty_label;
            }
            return this.selectedFont || 'Seleccionar fuente...';
        },

        get selectedMetaLabel() {
            if (!this.selectedFont && this.cfg.allow_empty) {
                return 'Hereda: ' + this.bodyFallbackFont;
            }
            if (this.selectedMeta) {
                return this.categoryName(this.selectedMeta.category) + ' · ' + this.selectedMeta.weights_label;
            }
            return 'Clic para buscar en Google Fonts';
        },

        get filteredFonts() {
            const q = (this.search || '').trim().toLowerCase();
            return this.fonts.filter((f) => {
                if (this.category !== 'all' && f.category !== this.category) return false;
                if (q && !f.family.toLowerCase().includes(q)) return false;
                return true;
            });
        },

        get visibleFonts() {
            return this.filteredFonts.slice(0, this.visibleLimit);
        },

        categoryName(cat) {
            const map = {
                'sans-serif':  'Sans Serif',
                'serif':       'Serif',
                'display':     'Display',
                'handwriting': 'Handwriting',
                'monospace':   'Monospace'
            };
            return map[cat] || 'Sans Serif';
        },

        cssGeneric(cat) {
            if (cat === 'serif') return 'Georgia, serif';
            if (cat === 'monospace') return 'ui-monospace, monospace';
            if (cat === 'handwriting') return 'cursive';
            return 'Inter, sans-serif';
        },

        async loadCatalog(forceRefresh = false) {
            if (!this.cfg.endpoint) return;
            this.loading = true;

            try {
                if (forceRefresh || !window.__cmsGoogleFontsPromise) {
                    const url = this.cfg.endpoint + (forceRefresh ? '?refresh=1' : '');
                    window.__cmsGoogleFontsPromise = fetch(url, { headers: { 'Accept': 'application/json' } })
                        .then(async (res) => {
                            const json = await res.json();
                            if (!res.ok || !Array.isArray(json.fonts)) {
                                throw new Error('Catálogo no válido');
                            }
                            return json;
                        })
                        .catch((err) => {
                            window.__cmsGoogleFontsPromise = null;
                            throw err;
                        });
                }

                const json = await window.__cmsGoogleFontsPromise;
                this.fonts = json.fonts;
                this.source = json.source || '';

                if (Object.keys(window.__cmsGoogleFontsMap).length === 0 || forceRefresh) {
                    window.__cmsGoogleFontsMap = {};
                    json.fonts.forEach((f) => { window.__cmsGoogleFontsMap[f.family] = f; });
                }

                if (this.selectedFont) {
                    const match = window.__cmsGoogleFontsMap[this.selectedFont];
                    if (match) {
                        this.selectedMeta = match;
                        this.ensureFontLoaded(match);
                    }
                }
                if (this.isOpen) this.scheduleLoadVisible();
            } catch (e) {
                console.error('Error cargando Google Fonts:', e);
            } finally {
                this.loading = false;
            }
        },

        toggleOpen() {
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                this.$nextTick(() => {
                    this.$refs.searchInput?.focus();
                    this.scheduleLoadVisible();
                });
            }
        },

        scheduleLoadVisible() {
            clearTimeout(this._loadTimer);
            this._loadTimer = setTimeout(() => {
                this.visibleFonts.slice(0, 20).forEach((f) => this.ensureFontLoaded(f));
            }, 180);
        },

        ensureFontLoaded(fontObj) {
            if (!fontObj || !fontObj.css_query) return;
            if (window.__cmsLoadedFontLinks.has(fontObj.css_query)) return;
            window.__cmsLoadedFontLinks.add(fontObj.css_query);

            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = 'https://fonts.googleapis.com/css2?family=' + fontObj.css_query + '&display=swap';
            document.head.appendChild(link);
        },

        selectFont(fontObj) {
            this.selectedFont = fontObj.family;
            this.selectedMeta = fontObj;
            this.ensureFontLoaded(fontObj);
            this.isOpen = false;

            window.dispatchEvent(new CustomEvent('cms-font-selected', {
                detail: { role: this.cfg.role, font: fontObj }
            }));
        },

        clearFont() {
            this.selectedFont = '';
            this.selectedMeta = null;
            this.isOpen = false;

            window.dispatchEvent(new CustomEvent('cms-font-selected', {
                detail: { role: this.cfg.role, font: null }
            }));
        },

        syncFromParent(detail) {
            if (!detail) return;
            // Compatibilidad con string plano (actualiza solo body)
            if (typeof detail === 'string') {
                if (this.cfg.role === 'body') {
                    this.selectedFont = detail;
                    this.bodyFallbackFont = detail;
                    const match = window.__cmsGoogleFontsMap[detail] || null;
                    this.selectedMeta = match;
                    if (match) this.ensureFontLoaded(match);
                } else {
                    this.bodyFallbackFont = detail;
                }
                return;
            }

            if (detail.role === 'body' && detail.family) {
                this.bodyFallbackFont = detail.family;
            }
            if (detail.role === this.cfg.role) {
                const name = detail.family || '';
                this.selectedFont = name;
                const match = name ? (window.__cmsGoogleFontsMap[name] || null) : null;
                this.selectedMeta = match;
                if (match) {
                    this.ensureFontLoaded(match);
                } else if (name) {
                    this.ensureFontLoaded({ css_query: encodeURIComponent(name).replace(/%20/g, '+') });
                }
            }
        }
    };
}
</script>

<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/settings/partials/google-font-picker.blade.php ENDPATH**/ ?>