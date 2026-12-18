<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-brandDark uppercase tracking-widest leading-tight">
            {{ __('Constructor de Menú Principal') }}
        </h2>
    </x-slot>

    <!-- Cargamos SortableJS vía CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

    @php
        $headerItems = $menuItems->filter(fn ($i) => ($i->location ?? 'header') === 'header')->values();
        $footerItems = $menuItems->filter(fn ($i) => ($i->location ?? 'header') === 'footer')->values();
    @endphp

    <div class="py-12" x-data="menuManager()">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 font-semibold text-sm flex items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Notificación flotante de reordenado -->
            <div x-show="toast.show" x-transition
                 class="fixed bottom-6 right-6 z-50 bg-brandDark text-white px-5 py-3 rounded-2xl shadow-2xl flex items-center gap-3 border border-brandLight/20 text-sm font-semibold"
                 style="display: none;">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
                <span x-text="toast.message"></span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- COLUMNA IZQUIERDA: Formulario para añadir elementos -->
                <div class="lg:col-span-4 bg-white p-6 rounded-3xl shadow-sm border border-gray-100 space-y-6">
                    <h3 class="font-bold text-lg text-brandDark border-b pb-3">Añadir al Menú</h3>

                    <!-- Selector rápido de Páginas o Blog -->
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Vincular Página Existente</label>
                            <select @change="setFromSelect($event)" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                                <option value="">-- Seleccionar Página --</option>
                                @foreach($pages as $page)
                                    <option value="{{ $page->slug === 'inicio' ? '/' : '/' . $page->slug }}" data-title="{{ $page->title }}">
                                        {{ $page->title }} ({{ $page->slug }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if(isset($posts) && $posts->count() > 0)
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Vincular Artículo de Blog</label>
                                <select @change="setFromSelect($event)" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                                    <option value="">-- Seleccionar Artículo --</option>
                                    @foreach($posts as $post)
                                        <option value="/blog/{{ $post->slug }}" data-title="{{ $post->title }}">
                                            {{ Str::limit($post->title, 35) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    <hr class="border-gray-100">

                    <!-- Formulario Manual / Personalizado -->
                    <form action="{{ route('admin.menu.store') }}" method="POST" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Ubicación del Botón *</label>
                            <select name="location" x-model="formLocation" @change="activeTab = formLocation" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none font-semibold text-brandDark">
                                <option value="header">Encabezado (Header)</option>
                                <option value="footer">Pie de página (Footer)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Texto del Enlace *</label>
                            <input type="text" name="title" x-model="formTitle" required placeholder="Ej. Nosotros o Servicios" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">URL / Ruta *</label>
                            <input type="text" name="url" x-model="formUrl" required placeholder="Ej. /quienes-somos o /#servicios" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none font-mono text-xs">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Elemento Padre (Submenú de)</label>
                            <select name="parent_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                                <option value="">-- Ninguno (Botón Principal) --</option>
                                @foreach($menuItems as $parent)
                                    <option value="{{ $parent->id }}" x-show="formLocation === '{{ $parent->location ?? 'header' }}'">
                                        {{ $parent->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Destino</label>
                                <select name="target" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                                    <option value="_self">Misma pestaña (_self)</option>
                                    <option value="_blank">Nueva pestaña (_blank)</option>
                                </select>
                            </div>
                            <div class="flex items-center pt-5">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_button" value="1" class="w-4 h-4 rounded text-brandDark border-gray-300">
                                    <span class="text-xs font-bold text-gray-700 uppercase">Es Botón CTA</span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="w-full py-3 bg-brandDark hover:bg-brandLight text-white font-bold rounded-xl transition shadow-md text-sm">
                            + Agregar al Menú
                        </button>
                    </form>
                </div>

                <!-- COLUMNA DERECHA: Pestañas Header y Footer -->
                <div class="lg:col-span-8 bg-white p-6 rounded-3xl shadow-sm border border-gray-100 space-y-6">
                    <!-- Selector de Pestañas -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b pb-4">
                        <div class="inline-flex p-1 bg-gray-100 rounded-2xl">
                            <button type="button"
                                    @click="switchTab('header')"
                                    :class="activeTab === 'header' ? 'bg-white text-brandDark shadow-sm' : 'text-gray-500 hover:text-brandDark'"
                                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition flex items-center gap-2">
                                <i class="fa-solid fa-window-maximize"></i>
                                <span>Header ({{ $headerItems->count() }})</span>
                            </button>
                            <button type="button"
                                    @click="switchTab('footer')"
                                    :class="activeTab === 'footer' ? 'bg-white text-brandDark shadow-sm' : 'text-gray-500 hover:text-brandDark'"
                                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition flex items-center gap-2">
                                <i class="fa-solid fa-shoe-prints"></i>
                                <span>Footer ({{ $footerItems->count() }})</span>
                            </button>
                        </div>

                        <p class="text-xs text-gray-400">Arrastra desde las barras para reordenar o usa el lápiz para editar.</p>
                    </div>

                    <!-- BLOQUE 1: HEADER -->
                    <div x-show="activeTab === 'header'" class="space-y-3">
                        @if($headerItems->isEmpty())
                            <div class="p-8 text-center text-gray-400 bg-gray-50 rounded-2xl border border-dashed border-gray-200">
                                No hay enlaces configurados para el <strong>Encabezado (Header)</strong>.
                            </div>
                        @else
                            <div id="menu-items-header" class="sortable-root space-y-3" data-location="header">
                                @foreach($headerItems as $item)
                                    <div class="menu-item-row bg-gray-50 border border-gray-200 rounded-2xl p-4 transition-all hover:border-gray-300" data-id="{{ $item->id }}">
                                        <div class="flex items-center justify-between gap-4">
                                            <div class="flex items-center gap-3">
                                                <i class="fa-solid fa-bars drag-handle text-gray-400 hover:text-brandDark cursor-grab active:cursor-grabbing text-base p-1"></i>
                                                <div>
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="font-bold text-brandDark text-sm">{{ $item->title }}</span>
                                                        @if($item->is_button)
                                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">CTA</span>
                                                        @endif
                                                    </div>
                                                    <span class="text-xs font-mono text-gray-500">{{ $item->url }}</span>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1">
                                                <button type="button"
                                                        @click="openEdit({
                                                            id: {{ $item->id }},
                                                            title: @js($item->title),
                                                            url: @js($item->url),
                                                            location: @js($item->location ?? 'header'),
                                                            parent_id: '',
                                                            has_children: {{ $item->children->count() > 0 ? 'true' : 'false' }},
                                                            target: @js($item->target ?? '_self'),
                                                            is_button: {{ $item->is_button ? 'true' : 'false' }},
                                                            action: @js(route('admin.menu.update', $item))
                                                        })"
                                                        class="text-indigo-500 hover:text-indigo-700 text-sm p-1.5 rounded-lg transition"
                                                        title="Editar">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </button>
                                                <form action="{{ route('admin.menu.destroy', $item) }}" method="POST" onsubmit="return confirm('¿Eliminar este elemento y todos sus submenús?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-400 hover:text-red-600 text-sm p-1.5 rounded-lg transition" title="Eliminar">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        @if($item->children->count() > 0)
                                            <div class="sub-items-list mt-3 pl-6 border-l-2 border-brandLight/40 space-y-2" data-parent-id="{{ $item->id }}">
                                                @foreach($item->children as $child)
                                                    <div class="menu-subitem-row flex items-center justify-between bg-white border border-gray-200 rounded-xl p-3 hover:border-gray-300 transition-all" data-id="{{ $child->id }}">
                                                        <div class="flex items-center gap-3">
                                                            <i class="fa-solid fa-bars drag-handle-sub text-gray-300 hover:text-brandDark cursor-grab active:cursor-grabbing text-xs p-1"></i>
                                                            <div>
                                                                <span class="font-semibold text-gray-800 text-xs">{{ $child->title }}</span>
                                                                <span class="block text-[10px] font-mono text-gray-400">{{ $child->url }}</span>
                                                            </div>
                                                        </div>
                                                        <div class="flex items-center gap-1">
                                                            <button type="button"
                                                                    @click="openEdit({
                                                                        id: {{ $child->id }},
                                                                        title: @js($child->title),
                                                                        url: @js($child->url),
                                                                        location: @js($child->location ?? 'header'),
                                                                        parent_id: '{{ $child->parent_id }}',
                                                                        has_children: false,
                                                                        target: @js($child->target ?? '_self'),
                                                                        is_button: {{ $child->is_button ? 'true' : 'false' }},
                                                                        action: @js(route('admin.menu.update', $child))
                                                                    })"
                                                                    class="text-indigo-500 hover:text-indigo-700 text-xs p-1 rounded-lg transition"
                                                                    title="Editar">
                                                                <i class="fa-solid fa-pen-to-square"></i>
                                                            </button>
                                                            <form action="{{ route('admin.menu.destroy', $child) }}" method="POST" onsubmit="return confirm('¿Eliminar este submenú?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="text-red-400 hover:text-red-600 text-xs p-1 rounded-lg transition" title="Eliminar">
                                                                    <i class="fa-solid fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- BLOQUE 2: FOOTER -->
                    <div x-show="activeTab === 'footer'" style="display: none;" class="space-y-3">
                        @if($footerItems->isEmpty())
                            <div class="p-8 text-center text-gray-400 bg-gray-50 rounded-2xl border border-dashed border-gray-200">
                                No hay enlaces exclusivos para el <strong>Pie de página (Footer)</strong>. Mientras tanto, el sitio mostrará los enlaces del Header como respaldo.
                            </div>
                        @else
                            <div id="menu-items-footer" class="sortable-root space-y-3" data-location="footer">
                                @foreach($footerItems as $item)
                                    <div class="menu-item-row bg-gray-50 border border-gray-200 rounded-2xl p-4 transition-all hover:border-gray-300" data-id="{{ $item->id }}">
                                        <div class="flex items-center justify-between gap-4">
                                            <div class="flex items-center gap-3">
                                                <i class="fa-solid fa-bars drag-handle text-gray-400 hover:text-brandDark cursor-grab active:cursor-grabbing text-base p-1"></i>
                                                <div>
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="font-bold text-brandDark text-sm">{{ $item->title }}</span>
                                                        @if($item->is_button)
                                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">CTA</span>
                                                        @endif
                                                    </div>
                                                    <span class="text-xs font-mono text-gray-500">{{ $item->url }}</span>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1">
                                                <button type="button"
                                                        @click="openEdit({
                                                            id: {{ $item->id }},
                                                            title: @js($item->title),
                                                            url: @js($item->url),
                                                            location: @js($item->location ?? 'footer'),
                                                            parent_id: '',
                                                            has_children: {{ $item->children->count() > 0 ? 'true' : 'false' }},
                                                            target: @js($item->target ?? '_self'),
                                                            is_button: {{ $item->is_button ? 'true' : 'false' }},
                                                            action: @js(route('admin.menu.update', $item))
                                                        })"
                                                        class="text-indigo-500 hover:text-indigo-700 text-sm p-1.5 rounded-lg transition"
                                                        title="Editar">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </button>
                                                <form action="{{ route('admin.menu.destroy', $item) }}" method="POST" onsubmit="return confirm('¿Eliminar este elemento y todos sus submenús?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-400 hover:text-red-600 text-sm p-1.5 rounded-lg transition" title="Eliminar">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        @if($item->children->count() > 0)
                                            <div class="sub-items-list mt-3 pl-6 border-l-2 border-brandLight/40 space-y-2" data-parent-id="{{ $item->id }}">
                                                @foreach($item->children as $child)
                                                    <div class="menu-subitem-row flex items-center justify-between bg-white border border-gray-200 rounded-xl p-3 hover:border-gray-300 transition-all" data-id="{{ $child->id }}">
                                                        <div class="flex items-center gap-3">
                                                            <i class="fa-solid fa-bars drag-handle-sub text-gray-300 hover:text-brandDark cursor-grab active:cursor-grabbing text-xs p-1"></i>
                                                            <div>
                                                                <span class="font-semibold text-gray-800 text-xs">{{ $child->title }}</span>
                                                                <span class="block text-[10px] font-mono text-gray-400">{{ $child->url }}</span>
                                                            </div>
                                                        </div>
                                                        <div class="flex items-center gap-1">
                                                            <button type="button"
                                                                    @click="openEdit({
                                                                        id: {{ $child->id }},
                                                                        title: @js($child->title),
                                                                        url: @js($child->url),
                                                                        location: @js($child->location ?? 'footer'),
                                                                        parent_id: '{{ $child->parent_id }}',
                                                                        has_children: false,
                                                                        target: @js($child->target ?? '_self'),
                                                                        is_button: {{ $child->is_button ? 'true' : 'false' }},
                                                                        action: @js(route('admin.menu.update', $child))
                                                                    })"
                                                                    class="text-indigo-500 hover:text-indigo-700 text-xs p-1 rounded-lg transition"
                                                                    title="Editar">
                                                                <i class="fa-solid fa-pen-to-square"></i>
                                                            </button>
                                                            <form action="{{ route('admin.menu.destroy', $child) }}" method="POST" onsubmit="return confirm('¿Eliminar este submenú?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="text-red-400 hover:text-red-600 text-xs p-1 rounded-lg transition" title="Eliminar">
                                                                    <i class="fa-solid fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>

        <!-- MODAL DE EDICIÓN -->
        <div x-show="editModalOpen" style="display: none;"
             @click.self="editModalOpen = false"
             class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.stop class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-gray-100 space-y-5">
                <div class="flex items-center justify-between border-b pb-3">
                    <h3 class="font-bold text-lg text-brandDark">Editar Elemento del Menú</h3>
                    <button type="button" @click="editModalOpen = false" class="text-gray-400 hover:text-gray-700 text-lg">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form :action="editForm.action" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Ubicación *</label>
                        <select name="location"
                                x-model="editForm.location"
                                @change="editForm.parent_id = ''"
                                required
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none font-semibold text-brandDark">
                            <option value="header">Encabezado (Header)</option>
                            <option value="footer">Pie de página (Footer)</option>
                        </select>
                    </div>

                    <div x-show="!editForm.has_children">
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Elemento Padre (Submenú de)</label>
                        <select name="parent_id" x-model="editForm.parent_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                            <option value="">-- Ninguno (Botón Principal) --</option>
                            @foreach($menuItems as $parent)
                                <option value="{{ $parent->id }}"
                                        x-show="editForm.location === '{{ $parent->location ?? 'header' }}' && editForm.id !== {{ $parent->id }}">
                                    {{ $parent->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="editForm.has_children" class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800">
                        Este botón tiene submenús asignados. Para convertirlo en submenú de otro elemento, primero saca o elimina sus submenús.
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Texto del Enlace *</label>
                        <input type="text" name="title" x-model="editForm.title" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">URL / Ruta *</label>
                        <input type="text" name="url" x-model="editForm.url" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none font-mono text-xs">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Destino</label>
                            <select name="target" x-model="editForm.target" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                                <option value="_self">Misma pestaña (_self)</option>
                                <option value="_blank">Nueva pestaña (_blank)</option>
                            </select>
                        </div>
                        <div class="flex items-center pt-5">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="is_button" value="1" x-model="editForm.is_button" class="w-4 h-4 rounded text-brandDark border-gray-300">
                                <span class="text-xs font-bold text-gray-700 uppercase">Es Botón CTA</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                            Cancelar
                        </button>
                        <button type="submit" class="px-6 py-2.5 bg-brandDark hover:bg-brandLight text-white text-xs font-bold rounded-xl transition shadow-md">
                            Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    function menuManager() {
        const initialTab = @json(session('active_tab', old('location', 'header')));

        return {
            activeTab: initialTab,
            formLocation: initialTab,
            formTitle: '',
            formUrl: '',
            editModalOpen: false,
            editForm: {
                id: null,
                title: '',
                url: '',
                location: 'header',
                parent_id: '',
                has_children: false,
                target: '_self',
                is_button: false,
                action: ''
            },
            toast: { show: false, message: '' },

            init() {
                this.$nextTick(() => this.initSortable());
            },

            switchTab(tab) {
                this.activeTab = tab;
                this.formLocation = tab;
            },

            showToast(msg) {
                this.toast.message = msg;
                this.toast.show = true;
                setTimeout(() => { this.toast.show = false; }, 3000);
            },

            setFromSelect(event) {
                const select = event.target;
                if (!select.value) return;
                const opt = select.options[select.selectedIndex];
                this.formUrl = select.value;
                this.formTitle = opt.getAttribute('data-title') || '';
            },

            openEdit(item) {
                this.editForm = { ...item };
                this.editModalOpen = true;
            },

            initSortable() {
                document.querySelectorAll('.sortable-root').forEach(list => {
                    Sortable.create(list, {
                        handle: '.drag-handle',
                        animation: 200,
                        ghostClass: 'opacity-40',
                        chosenClass: 'bg-indigo-50/50',
                        onEnd: () => this.saveOrder(list)
                    });
                });

                document.querySelectorAll('.sub-items-list').forEach(subList => {
                    const rootList = subList.closest('.sortable-root');
                    Sortable.create(subList, {
                        handle: '.drag-handle-sub',
                        animation: 200,
                        ghostClass: 'opacity-40',
                        chosenClass: 'bg-indigo-50/50',
                        onEnd: () => this.saveOrder(rootList)
                    });
                });
            },

            async saveOrder(container) {
                if (!container) return;
                const items = [];
                const parentRows = container.querySelectorAll(':scope > .menu-item-row');

                parentRows.forEach((row, index) => {
                    const parentId = row.dataset.id;
                    items.push({ id: parentId, parent_id: null, sort_order: index });

                    const subRows = row.querySelectorAll('.sub-items-list > .menu-subitem-row');
                    subRows.forEach((subRow, subIndex) => {
                        items.push({ id: subRow.dataset.id, parent_id: parentId, sort_order: subIndex });
                    });
                });

                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
                    const res = await fetch("{{ route('admin.menu.reorder') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ items })
                    });

                    if (res.ok) {
                        this.showToast('Orden guardado correctamente');
                    }
                } catch (e) {
                    console.error('Error guardando el orden:', e);
                }
            }
        };
    }
    </script>
</x-app-layout>