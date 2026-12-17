<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-brandDark uppercase tracking-widest leading-tight">
            {{ __('Constructor de Menú Principal') }}
        </h2>
    </x-slot>

    <!-- Cargamos SortableJS vía CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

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
                            <select @change="setFromSelect($event, '/')" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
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
                                <select @change="setFromSelect($event, '/blog/')" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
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
                            <select name="location" x-model="formLocation" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none font-semibold text-brandDark">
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
                                        {{ $parent->title }} ({{ ucfirst($parent->location ?? 'header') }})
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

                <!-- COLUMNA DERECHA: Estructura del Árbol con Drag & Drop -->
                <div class="lg:col-span-8 bg-white p-6 rounded-3xl shadow-sm border border-gray-100 space-y-6">
                    <div class="flex justify-between items-center border-b pb-3">
                        <div>
                            <h3 class="font-bold text-lg text-brandDark">Estructura del Menú</h3>
                            <p class="text-xs text-gray-400">Arrastra desde el icono de las barras para reordenar las posiciones.</p>
                        </div>
                        <span class="text-xs text-gray-400 font-semibold">Total: {{ $menuItems->count() }} botones</span>
                    </div>

                    @if($menuItems->isEmpty())
                        <div class="p-8 text-center text-gray-400 bg-gray-50 rounded-2xl border border-dashed border-gray-200">
                            No hay enlaces configurados en la base de datos.
                        </div>
                    @else
                        <!-- Contenedor principal Sortable -->
                        <div id="menu-items-list" class="space-y-3" x-init="initSortable()">
                            @foreach($menuItems as $item)
                                @php $loc = $item->location ?? 'header'; @endphp
                                <div class="menu-item-row bg-gray-50 border border-gray-200 rounded-2xl p-4 transition-all hover:border-gray-300" data-id="{{ $item->id }}">
                                    <!-- Elemento Principal -->
                                    <div class="flex items-center justify-between gap-4">
                                        <div class="flex items-center gap-3">
                                            <i class="fa-solid fa-bars drag-handle text-gray-400 hover:text-brandDark cursor-grab active:cursor-grabbing text-base p-1"></i>
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-bold text-brandDark text-sm">{{ $item->title }}</span>
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $loc === 'footer' ? 'bg-slate-200 text-slate-700' : 'bg-indigo-100 text-indigo-700' }}">
                                                        {{ $loc === 'footer' ? 'Footer' : 'Header' }}
                                                    </span>
                                                    @if($item->is_button)
                                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">CTA</span>
                                                    @endif
                                                </div>
                                                <span class="text-xs font-mono text-gray-500">{{ $item->url }}</span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <form action="{{ route('admin.menu.destroy', $item) }}" method="POST" onsubmit="return confirm('¿Eliminar este elemento y todos sus submenús?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-400 hover:text-red-600 text-sm p-1.5 rounded-lg transition" title="Eliminar">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <!-- Sub-elementos (Nivel 2) -->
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
                                                    <form action="{{ route('admin.menu.destroy', $child) }}" method="POST" onsubmit="return confirm('¿Eliminar este submenú?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-400 hover:text-red-600 text-xs p-1 rounded-lg transition" title="Eliminar">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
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

    <script>
    function menuManager() {
        return {
            formLocation: 'header',
            formTitle: '',
            formUrl: '',
            toast: { show: false, message: '' },

            showToast(msg) {
                this.toast.message = msg;
                this.toast.show = true;
                setTimeout(() => { this.toast.show = false; }, 3000);
            },

            setFromSelect(event, prefix) {
                const select = event.target;
                if (!select.value) return;
                const opt = select.options[select.selectedIndex];
                this.formUrl = select.value;
                this.formTitle = opt.getAttribute('data-title') || '';
            },

            initSortable() {
                const list = document.getElementById('menu-items-list');
                if (!list) return;

                // Sortable para elementos principales
                Sortable.create(list, {
                    handle: '.drag-handle',
                    animation: 200,
                    ghostClass: 'opacity-40',
                    chosenClass: 'bg-indigo-50/50',
                    onEnd: () => this.saveOrder()
                });

                // Sortable para submenús
                document.querySelectorAll('.sub-items-list').forEach(subList => {
                    Sortable.create(subList, {
                        handle: '.drag-handle-sub',
                        animation: 200,
                        ghostClass: 'opacity-40',
                        chosenClass: 'bg-indigo-50/50',
                        onEnd: () => this.saveOrder()
                    });
                });
            },

            async saveOrder() {
                const items = [];
                const parentRows = document.querySelectorAll('#menu-items-list > .menu-item-row');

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