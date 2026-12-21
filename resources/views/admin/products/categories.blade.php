<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-bold text-2xl text-brandDark uppercase tracking-widest leading-tight">
                Categorías del Catálogo
            </h2>
            <a href="{{ route('admin.products.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                <i class="fa-solid fa-box-open mr-1"></i> Ver Productos
            </a>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="categoryManager()">
        @if(session('success'))
            <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-5 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm font-medium">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-5 bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Formulario de Nueva Categoría -->
            <div class="lg:col-span-4">
                <form method="POST" action="{{ route('admin.product-categories.store') }}" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                    @csrf
                    <h3 class="text-sm font-black uppercase text-slate-800 border-b pb-2">Nueva Categoría</h3>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre *</label>
                        <input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Slug (opcional)</label>
                        <input type="text" name="slug" placeholder="Se genera automático" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Categoría Padre</label>
                        <select name="parent_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                            <option value="">— Ninguna (Categoría principal) —</option>
                            @foreach($categories as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Orden</label>
                        <input type="number" name="sort_order" value="0" min="0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Descripción (opcional)</label>
                        <textarea name="description" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm"></textarea>
                    </div>

                    <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded text-brandLight">
                        Activa en el catálogo
                    </label>

                    <button type="submit" class="w-full py-2.5 bg-brandDark hover:bg-brandLight text-white text-xs font-bold rounded-xl transition">
                        Guardar Categoría
                    </button>
                </form>
            </div>

            <!-- Listado Jerárquico -->
            <div class="lg:col-span-8 space-y-3">
                @forelse($categories as $cat)
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-4 flex items-center justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-900">{{ $cat->name }}</span>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $cat->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $cat->is_active ? 'Activa' : 'Oculta' }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-400">/{{ $cat->slug }} · {{ $cat->products_count }} producto(s)</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        @click='openEdit(@json($cat))'
                                        class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                                    Editar
                                </button>
                                <form method="POST" action="{{ route('admin.product-categories.destroy', $cat) }}" onsubmit="return confirm('¿Eliminar esta categoría?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>

                        @if($cat->children->isNotEmpty())
                            <div class="bg-slate-50 border-t border-slate-100 divide-y divide-slate-100">
                                @foreach($cat->children as $child)
                                    <div class="pl-10 pr-5 py-3 flex items-center justify-between gap-4 text-xs">
                                        <div>
                                            <span class="font-semibold text-slate-800">↳ {{ $child->name }}</span>
                                            <span class="text-slate-400 ml-2">/{{ $child->slug }} · {{ $child->products_count }} producto(s)</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button type="button"
                                                    @click='openEdit(@json($child))'
                                                    class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-bold">
                                                Editar
                                            </button>
                                            <form method="POST" action="{{ route('admin.product-categories.destroy', $child) }}" onsubmit="return confirm('¿Eliminar esta subcategoría?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold">
                                                    Eliminar
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-400">
                        Aún no hay categorías creadas en este sitio.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Modal de Edición -->
        <div x-show="editOpen" style="display: none;" class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="editOpen = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <h3 class="font-black text-slate-900">Editar Categoría</h3>
                <form method="POST" :action="editAction" class="space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre *</label>
                        <input type="text" name="name" x-model="form.name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Slug</label>
                        <input type="text" name="slug" x-model="form.slug" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Categoría Padre</label>
                        <select name="parent_id" x-model="form.parent_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                            <option value="">— Ninguna (Principal) —</option>
                            @foreach($categories as $parent)
                                <option value="{{ $parent->id }}" :disabled="form.id == {{ $parent->id }}">{{ $parent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Orden</label>
                        <input type="number" name="sort_order" x-model="form.sort_order" min="0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded text-brandLight">
                        Activa en el catálogo
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Cancelar</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-brandDark text-white text-xs font-bold">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function categoryManager() {
            return {
                editOpen: false,
                editAction: '',
                form: { id: null, name: '', slug: '', parent_id: '', sort_order: 0, is_active: true },
                openEdit(cat) {
                    this.form = {
                        id: cat.id,
                        name: cat.name,
                        slug: cat.slug,
                        parent_id: cat.parent_id ?? '',
                        sort_order: cat.sort_order ?? 0,
                        is_active: Boolean(cat.is_active),
                    };
                    this.editAction = "{{ url('admin/productos/categorias') }}/" + cat.id;
                    this.editOpen = true;
                }
            };
        }
    </script>
</x-app-layout>