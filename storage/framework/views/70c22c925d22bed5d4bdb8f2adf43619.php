<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
     <?php $__env->slot('header', null, []); ?> 
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                <?php echo e(__('Biblioteca Multimedia')); ?>

            </h2>
        </div>
     <?php $__env->endSlot(); ?>

    <div class="py-10 pb-28" x-data="mediaLibraryManager()" x-init="init()" @keydown.escape.window="closeModals()">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <!-- Datos iniciales desde el controlador para carga instantánea -->
            <script type="application/json" x-ref="initialMedia">
                <?php echo json_encode($media ?? []); ?>

            </script>

            <!-- Toast flotante de confirmación -->
            <div x-show="toast.show" x-transition style="display: none;"
                 class="fixed top-6 right-6 z-[95] bg-slate-900 text-white px-5 py-3 rounded-2xl shadow-2xl flex items-center gap-3 border border-white/10 text-sm font-semibold">
                <i class="fa-solid fa-circle-check text-emerald-400"></i>
                <span x-text="toast.message"></span>
            </div>

            <!-- Contenedor Principal -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 sm:p-8 space-y-6">

                <!-- Barra superior de herramientas -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-gray-100 pb-5">
                    <div class="flex flex-wrap items-center gap-3">
                        <h3 class="text-sm font-black uppercase tracking-widest text-brandDark flex items-center gap-2">
                            <i class="fa-solid fa-folder-open text-brandDark"></i>
                            Todos los Archivos
                            <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-bold"
                                  x-text="filteredItems().length"></span>
                        </h3>

                        <span x-show="isBusy" style="display: none;"
                              class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 animate-pulse">
                            <i class="fa-solid fa-spinner fa-spin"></i> Procesando...
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Buscador rápido -->
                        <div class="relative flex-1 sm:flex-initial">
                            <i class="fa-solid fa-magnifying-glass text-gray-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                            <input type="search" x-model="search" placeholder="Filtrar por nombre..."
                                   class="w-full sm:w-52 pl-9 pr-3 py-2 rounded-xl bg-gray-50 border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                        </div>

                        <!-- Botón Modo Selección Múltiple -->
                        <button type="button" @click="toggleSelectionMode()"
                                :class="selectionMode || selectedUrls.length > 0
                                    ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                                    : 'bg-gray-50 hover:bg-gray-100 text-gray-700 border-gray-200'"
                                class="px-3.5 py-2 rounded-xl border text-xs font-bold transition flex items-center gap-1.5">
                            <i class="fa-solid fa-list-check"></i>
                            <span x-text="selectionMode ? 'Terminar selección' : 'Seleccionar varias'"></span>
                        </button>

                        <!-- Seleccionar todas visibles (solo cuando hay modo selección o algo seleccionado) -->
                        <button type="button"
                                x-show="(selectionMode || selectedUrls.length > 0) && filteredItems().length > 0"
                                style="display: none;"
                                @click="toggleSelectAllVisible()"
                                class="px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition">
                            <span x-text="allVisibleSelected() ? 'Deseleccionar' : 'Marcar todas'"></span>
                        </button>

                        <!-- Subir Archivos Nuevos -->
                        <label class="cursor-pointer bg-brandDark hover:bg-brandLight text-white font-bold px-4 py-2 rounded-xl text-xs transition shadow-md inline-flex items-center gap-2">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span>Subir Archivos Nuevos</span>
                            <input type="file" x-ref="fileInput" @change="uploadFiles($event)" multiple
                                   accept=".jpg,.jpeg,.png,.gif,.svg,.webp,.pdf,.mp3,.mp4,.xlsx,.xls,.doc,.docx,.zip"
                                   class="hidden">
                        </label>
                    </div>
                </div>

                <!-- Aviso sutil cuando está activo el modo selección -->
                <div x-show="selectionMode" x-transition style="display: none;"
                     class="px-4 py-2.5 rounded-2xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 flex flex-wrap items-center justify-between gap-2">
                    <span>
                        <i class="fa-solid fa-hand-pointer text-indigo-600 mr-1.5"></i>
                        <strong>Modo selección activo:</strong> haz clic en cualquier archivo para agregarlo o quitarlo de tu lista de URLs.
                    </span>
                    <button type="button" @click="selectionMode = false" class="font-bold text-indigo-700 hover:underline">
                        Volver a vista normal
                    </button>
                </div>

                <!-- Estado vacío -->
                <template x-if="filteredItems().length === 0 && !isBusy">
                    <div class="py-16 text-center text-gray-400 bg-gray-50 rounded-2xl border border-dashed border-gray-200 space-y-2">
                        <i class="fa-solid fa-photo-film text-4xl text-gray-300"></i>
                        <p class="text-sm font-semibold text-gray-500"
                           x-text="search.trim() ? 'No se encontraron archivos con ese nombre.' : 'Aún no has subido archivos a esta biblioteca.'"></p>
                    </div>
                </template>

                <!-- Cuadrícula de Archivos -->
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4 content-start items-start">
                    <template x-for="item in filteredItems()" :key="item.url">
                        <div @click="handleCardClick(item)"
                             :class="isSelected(item.url)
                                ? 'ring-2 ring-indigo-600 border-indigo-600 bg-indigo-50/20'
                                : 'border-gray-200 hover:border-brandLight bg-white'"
                             class="group cursor-pointer rounded-2xl border overflow-hidden shadow-xs hover:shadow-md transition relative flex flex-col">

                            <!-- Checkbox / Orden de selección (siempre accesible en la esquina superior izquierda) -->
                            <button type="button"
                                    @click.stop="toggleSelect(item.url)"
                                    :title="isSelected(item.url) ? 'Quitar de la lista' : 'Agregar a la lista para copiar'"
                                    :class="isSelected(item.url)
                                        ? 'bg-indigo-600 text-white border-indigo-600 opacity-100'
                                        : (selectionMode ? 'bg-white/95 text-gray-400 border-gray-300 opacity-100' : 'bg-white/90 text-gray-400 border-gray-300 opacity-0 group-hover:opacity-100')"
                                    class="absolute top-2 left-2 z-20 min-w-[26px] h-[26px] px-1.5 rounded-lg border shadow-sm flex items-center justify-center text-[11px] font-black transition">
                                <template x-if="isSelected(item.url)">
                                    <span x-text="'#' + selectionOrder(item.url)"></span>
                                </template>
                                <template x-if="!isSelected(item.url)">
                                    <i class="fa-regular fa-square text-xs"></i>
                                </template>
                            </button>

                            <!-- Botón Eliminar individual (esquina superior derecha) -->
                            <button type="button"
                                    @click.stop="deleteFile(item)"
                                    title="Eliminar archivo"
                                    class="absolute top-2 right-2 z-20 w-7 h-7 rounded-lg bg-red-600/90 hover:bg-red-700 text-white shadow-sm flex items-center justify-center text-xs opacity-0 group-hover:opacity-100 transition">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>

                            <!-- Miniatura -->
                            <div class="aspect-square w-full bg-gray-50 flex items-center justify-center relative overflow-hidden">
                                <template x-if="item.is_image">
                                    <img :src="item.url" :alt="item.name" loading="lazy"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                </template>
                                <template x-if="!item.is_image">
                                    <div class="flex flex-col items-center gap-1.5 text-gray-400">
                                        <i class="fa-solid text-4xl" :class="fileIcon(item.extension)"></i>
                                        <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-gray-200 text-gray-600"
                                              x-text="item.extension || 'file'"></span>
                                    </div>
                                </template>

                                <!-- Acciones al pasar el mouse (ocultas en modo selección para no estorbar) -->
                                <div x-show="!selectionMode"
                                     class="absolute inset-0 bg-slate-900/55 opacity-0 group-hover:opacity-100 transition flex flex-col items-center justify-center gap-2 p-2">
                                    <span x-show="item.is_image"
                                          class="px-3 py-1 rounded-full bg-white/95 text-brandDark text-[11px] font-bold shadow">
                                        <i class="fa-solid fa-magnifying-glass-plus mr-1"></i> Ver grande
                                    </span>
                                    <button type="button"
                                            @click.stop="copySingleUrl(item.url)"
                                            class="px-3 py-1 rounded-full bg-indigo-600 hover:bg-indigo-500 text-white text-[11px] font-bold shadow transition">
                                        <i class="fa-regular fa-copy mr-1"></i> Copiar URL
                                    </button>
                                </div>
                            </div>

                            <!-- Pie de tarjeta -->
                            <div class="p-2.5 border-t border-gray-100 bg-white">
                                <p class="text-[11px] font-semibold text-gray-700 truncate" :title="item.name" x-text="item.name"></p>
                                <p x-show="item.size" class="text-[10px] text-gray-400 mt-0.5" x-text="item.size"></p>
                            </div>
                        </div>
                    </template>
                </div>

            </div>
        </div>

        <!-- =====================================================================
             BARRA FLOTANTE DE COPIADO MÚLTIPLE (VISIBLE AL SELECCIONAR >= 1)
             ===================================================================== -->
        <div x-show="selectedUrls.length > 0"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-6"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-6"
             style="display: none;"
             class="fixed bottom-5 left-1/2 -translate-x-1/2 z-[80] w-[94%] max-w-4xl">
            <div class="bg-slate-900 text-white rounded-2xl shadow-2xl border border-white/15 px-4 py-3.5 sm:px-5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-xl bg-indigo-600 text-white text-xs font-black flex items-center justify-center shadow-sm"
                          x-text="selectedUrls.length"></span>
                    <div>
                        <p class="text-xs font-black leading-tight">
                            <span x-text="selectedUrls.length === 1 ? '1 archivo seleccionado' : selectedUrls.length + ' archivos seleccionados'"></span>
                        </p>
                        <button type="button" @click="clearSelection()" class="text-[11px] text-slate-400 hover:text-white underline">
                            Limpiar selección
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <!-- Formato de salida -->
                    <select x-model="copyFormat"
                            class="rounded-xl bg-slate-800 border border-slate-700 text-white text-xs font-semibold py-2 pl-3 pr-8 focus:outline-none focus:border-indigo-400">
                        <option value="lines">1 URL por línea</option>
                        <option value="prompt">Lista para Prompt IA (- URL)</option>
                        <option value="html">Etiquetas HTML (<img>)</option>
                        <option value="commas">Separadas por coma</option>
                        <option value="json">Arreglo JSON [...]</option>
                    </select>

                    <!-- Ver / Editar lista -->
                    <button type="button" @click="listModalOpen = true"
                            class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-bold transition flex items-center gap-1.5">
                        <i class="fa-solid fa-rectangle-list text-indigo-400"></i> Ver lista
                    </button>

                    <!-- Copiar todas con 1 clic -->
                    <button type="button" @click="copySelectedUrls()"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black shadow-lg transition flex items-center gap-1.5">
                        <i class="fa-regular fa-copy"></i>
                        <span>Copiar todas</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- =====================================================================
             MODAL: LISTA DE URLS SELECCIONADAS (REVISAR / REORDENAR / COPIAR)
             ===================================================================== -->
        <div x-show="listModalOpen" style="display: none;"
             @click.self="listModalOpen = false"
             class="fixed inset-0 z-[90] bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-gray-100 space-y-5 max-h-[90dvh] flex flex-col">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="text-base font-black text-brandDark flex items-center gap-2">
                            <i class="fa-solid fa-link text-indigo-600"></i>
                            Lista de URLs Seleccionadas (<span x-text="selectedUrls.length"></span>)
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Elige el formato, reordena o quita elementos y copia todo de una sola vez.</p>
                    </div>
                    <button type="button" @click="listModalOpen = false" class="text-gray-400 hover:text-gray-700 text-xl font-bold px-2">×</button>
                </div>

                <!-- Miniaturas ordenables -->
                <div class="flex flex-wrap gap-2 max-h-28 overflow-y-auto py-1">
                    <template x-for="(url, idx) in selectedUrls" :key="url">
                        <div class="inline-flex items-center gap-2 pl-1.5 pr-2 py-1 rounded-xl bg-gray-50 border border-gray-200 text-xs">
                            <img :src="url" class="w-7 h-7 rounded-lg object-cover bg-gray-200"
                                 onerror="this.style.display='none'">
                            <span class="font-bold text-indigo-700 text-[11px]" x-text="'#' + (idx + 1)"></span>
                            <button type="button" @click="moveSelected(idx, -1)" :disabled="idx === 0"
                                    class="text-gray-400 hover:text-gray-700 disabled:opacity-25" title="Mover antes">
                                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                            </button>
                            <button type="button" @click="moveSelected(idx, 1)" :disabled="idx === selectedUrls.length - 1"
                                    class="text-gray-400 hover:text-gray-700 disabled:opacity-25" title="Mover después">
                                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                            </button>
                            <button type="button" @click="toggleSelect(url)" class="text-red-400 hover:text-red-600 ml-0.5" title="Quitar">
                                <i class="fa-solid fa-xmark text-xs"></i>
                            </button>
                        </div>
                    </template>
                </div>

                <!-- Selector de formato -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" @click="copyFormat = 'lines'"
                            :class="copyFormat === 'lines' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition">1 por línea</button>
                    <button type="button" @click="copyFormat = 'prompt'"
                            :class="copyFormat === 'prompt' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition">Prompt IA</button>
                    <button type="button" @click="copyFormat = 'html'"
                            :class="copyFormat === 'html' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition">HTML <img></button>
                    <button type="button" @click="copyFormat = 'commas'"
                            :class="copyFormat === 'commas' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition">Comas</button>
                    <button type="button" @click="copyFormat = 'json'"
                            :class="copyFormat === 'json' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition">JSON</button>
                </div>

                <!-- Textarea listo para copiar -->
                <textarea readonly rows="7" :value="formattedSelectionText()"
                          @click="$event.target.select()"
                          class="w-full rounded-2xl bg-slate-950 text-emerald-400 font-mono text-xs p-4 border border-slate-800 focus:outline-none leading-relaxed"></textarea>

                <div class="flex flex-wrap justify-between items-center gap-3 pt-1">
                    <button type="button" @click="clearSelection(); listModalOpen = false"
                            class="text-xs font-bold text-red-500 hover:underline">
                        Vaciar lista
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="listModalOpen = false"
                                class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition">
                            Cerrar
                        </button>
                        <button type="button" @click="copySelectedUrls()"
                                class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black shadow transition flex items-center gap-2">
                            <i class="fa-regular fa-copy"></i> Copiar lista al portapapeles
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- =====================================================================
             LIGHTBOX: PREVISUALIZADOR DE IMAGEN COMPLETA
             ===================================================================== -->
        <div x-show="previewItem !== null" style="display: none;"
             @click.self="previewItem = null"
             class="fixed inset-0 z-[92] bg-black/90 backdrop-blur-xs flex items-center justify-center p-4">
            <template x-if="previewItem">
                <div class="max-w-5xl w-full flex flex-col items-center gap-4">
                    <div class="w-full flex items-center justify-between text-white">
                        <p class="text-xs sm:text-sm font-mono truncate max-w-[70%]" x-text="previewItem.name"></p>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="toggleSelect(previewItem.url)"
                                    :class="isSelected(previewItem.url) ? 'bg-indigo-600 text-white' : 'bg-white/15 hover:bg-white/25 text-white'"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition">
                                <i class="fa-solid fa-check mr-1"></i>
                                <span x-text="isSelected(previewItem.url) ? 'En la lista (#' + selectionOrder(previewItem.url) + ')' : 'Agregar a lista'"></span>
                            </button>
                            <button type="button" @click="copySingleUrl(previewItem.url)"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">
                                <i class="fa-regular fa-copy mr-1"></i> Copiar URL
                            </button>
                            <button type="button" @click="previewItem = null"
                                    class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 text-white text-lg font-bold flex items-center justify-center">
                                ×
                            </button>
                        </div>
                    </div>

                    <img :src="previewItem.url" :alt="previewItem.name"
                         class="max-h-[78dvh] max-w-full object-contain rounded-2xl shadow-2xl border border-white/10 bg-slate-900">
                </div>
            </template>
        </div>

    </div>

    <script>
    function mediaLibraryManager() {
        return {
            items: [],
            search: '',
            isBusy: false,
            selectionMode: false,
            selectedUrls: [],
            copyFormat: 'lines',
            listModalOpen: false,
            previewItem: null,
            toast: { show: false, message: '' },

            init() {
                try {
                    const initial = JSON.parse(this.$refs.initialMedia.textContent || '[]');
                    this.items = Array.isArray(initial) ? initial : [];
                } catch (e) {
                    this.items = [];
                }
            },

            showToast(msg) {
                this.toast.message = msg;
                this.toast.show = true;
                clearTimeout(this._toastTimer);
                this._toastTimer = setTimeout(() => { this.toast.show = false; }, 2600);
            },

            closeModals() {
                this.previewItem = null;
                this.listModalOpen = false;
            },

            filteredItems() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.items;
                return this.items.filter(i => (i.name || '').toLowerCase().includes(q));
            },

            toggleSelectionMode() {
                this.selectionMode = !this.selectionMode;
            },

            isSelected(url) {
                return this.selectedUrls.includes(url);
            },

            selectionOrder(url) {
                return this.selectedUrls.indexOf(url) + 1;
            },

            toggleSelect(url) {
                const idx = this.selectedUrls.indexOf(url);
                if (idx > -1) {
                    this.selectedUrls.splice(idx, 1);
                } else {
                    this.selectedUrls.push(url);
                }
            },

            allVisibleSelected() {
                const visible = this.filteredItems();
                return visible.length > 0 && visible.every(i => this.selectedUrls.includes(i.url));
            },

            toggleSelectAllVisible() {
                const visibleUrls = this.filteredItems().map(i => i.url);
                if (this.allVisibleSelected()) {
                    this.selectedUrls = this.selectedUrls.filter(u => !visibleUrls.includes(u));
                } else {
                    visibleUrls.forEach(u => {
                        if (!this.selectedUrls.includes(u)) {
                            this.selectedUrls.push(u);
                        }
                    });
                }
            },

            moveSelected(index, delta) {
                const next = index + delta;
                if (next < 0 || next >= this.selectedUrls.length) return;
                const item = this.selectedUrls.splice(index, 1)[0];
                this.selectedUrls.splice(next, 0, item);
            },

            clearSelection() {
                this.selectedUrls = [];
                this.selectionMode = false;
            },

            handleCardClick(item) {
                if (this.selectionMode) {
                    this.toggleSelect(item.url);
                    return;
                }
                if (item.is_image) {
                    this.previewItem = item;
                } else {
                    this.copySingleUrl(item.url);
                }
            },

            formattedSelectionText() {
                if (this.selectedUrls.length === 0) return '';

                switch (this.copyFormat) {
                    case 'prompt':
                        return this.selectedUrls.map((u, i) => `${i + 1}. ${u}`).join('\n');
                    case 'html':
                        return this.selectedUrls.map((u, i) => {
                            const found = this.items.find(it => it.url === u);
                            const alt = (found?.name || `Imagen ${i + 1}`).replace(/"/g, '"');
                            return `<img src="${u}" alt="${alt}" class="w-full h-auto object-cover rounded-2xl">`;
                        }).join('\n');
                    case 'commas':
                        return this.selectedUrls.join(', ');
                    case 'json':
                        return JSON.stringify(this.selectedUrls, null, 2);
                    default: // lines
                        return this.selectedUrls.join('\n');
                }
            },

            async copyText(text, successMsg) {
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(text);
                    } else {
                        const ta = document.createElement('textarea');
                        ta.value = text;
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.select();
                        document.execCommand('copy');
                        document.body.removeChild(ta);
                    }
                    this.showToast(successMsg);
                } catch (e) {
                    alert('No se pudo copiar automáticamente. Abre "Ver lista" para copiar manualmente.');
                }
            },

            copySingleUrl(url) {
                this.copyText(url, 'URL copiada al portapapeles');
            },

            copySelectedUrls() {
                const text = this.formattedSelectionText();
                if (!text) return;
                const count = this.selectedUrls.length;
                this.copyText(text, count === 1 ? '1 URL copiada al portapapeles' : `${count} URLs copiadas al portapapeles`);
            },

            fileIcon(ext) {
                const e = (ext || '').toLowerCase();
                if (e === 'pdf') return 'fa-file-pdf text-red-500';
                if (['mp4', 'webm', 'mov'].includes(e)) return 'fa-file-video text-indigo-500';
                if (['mp3', 'wav'].includes(e)) return 'fa-file-audio text-amber-500';
                if (['xls', 'xlsx'].includes(e)) return 'fa-file-excel text-emerald-600';
                if (['doc', 'docx'].includes(e)) return 'fa-file-word text-blue-600';
                if (e === 'zip') return 'fa-file-zipper text-amber-600';
                return 'fa-file text-gray-400';
            },

            async refreshMedia() {
                try {
                    const res = await fetch("<?php echo e(route('admin.media.api')); ?>", {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        this.items = await res.json();
                        const validUrls = new Set(this.items.map(i => i.url));
                        this.selectedUrls = this.selectedUrls.filter(u => validUrls.has(u));
                    }
                } catch (e) {
                    console.error('Error actualizando medios:', e);
                }
            },

            async uploadFiles(event) {
                const files = event.target.files;
                if (!files || files.length === 0) return;

                const formData = new FormData();
                for (let i = 0; i < files.length; i++) {
                    formData.append('files[]', files[i]);
                }

                this.isBusy = true;
                try {
                    const res = await fetch("<?php echo e(route('admin.media.store')); ?>", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    if (res.ok) {
                        await this.refreshMedia();
                        this.showToast(files.length === 1 ? 'Archivo subido correctamente' : `${files.length} archivos subidos correctamente`);
                    } else {
                        alert('No se pudieron subir algunos archivos. Verifica el formato y tamaño (máx. 20 MB).');
                    }
                } catch (e) {
                    alert('Error de conexión al subir archivos.');
                } finally {
                    this.isBusy = false;
                    if (this.$refs.fileInput) this.$refs.fileInput.value = '';
                }
            },

            async deleteFile(item) {
                if (!confirm(`¿Eliminar permanentemente "${item.name}"?`)) return;

                this.isBusy = true;
                try {
                    const formData = new FormData();
                    formData.append('_method', 'DELETE');
                    formData.append('filename', item.name);

                    const res = await fetch("<?php echo e(route('admin.media.destroy')); ?>", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const json = await res.json();
                    if (res.ok && json.success) {
                        this.items = this.items.filter(i => i.url !== item.url);
                        this.selectedUrls = this.selectedUrls.filter(u => u !== item.url);
                        if (this.previewItem && this.previewItem.url === item.url) {
                            this.previewItem = null;
                        }
                        this.showToast('Archivo eliminado');
                    } else {
                        alert(json.error || 'No se pudo eliminar el archivo.');
                    }
                } catch (e) {
                    alert('Error de conexión al eliminar el archivo.');
                } finally {
                    this.isBusy = false;
                }
            }
        };
    }
    </script>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/media/index.blade.php ENDPATH**/ ?>