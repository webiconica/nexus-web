<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-bold text-2xl text-brandDark uppercase tracking-widest leading-tight">
                Catálogo de Productos
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.product-categories.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                    <i class="fa-solid fa-folder-tree mr-1"></i> Categorías
                </a>
                <a href="{{ route('admin.products.create') }}" class="px-4 py-2 bg-brandDark hover:bg-brandLight text-white text-xs font-bold rounded-xl transition shadow-sm">
                    <i class="fa-solid fa-plus mr-1"></i> Nuevo Producto
                </a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">{{ session('success') }}</div>
        @endif

        <form method="GET" class="flex gap-2 max-w-md">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar por nombre o SKU..."
                   class="flex-1 px-4 py-2 rounded-xl border border-slate-300 text-sm">
            <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-xs font-bold rounded-xl">Buscar</button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                    <tr>
                        <th class="px-4 py-3 text-left">Producto</th>
                        <th class="px-4 py-3 text-left">Categoría</th>
                        <th class="px-4 py-3 text-left">Precio</th>
                        <th class="px-4 py-3 text-center">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $product)
                        @php
                            $galleryList = $product->resolvedGallery();
                            $coverUrl    = $galleryList[0] ?? null;
                            $variantCfg  = $product->normalizedVariants();
                            $groupsCount = count($variantCfg['groups']);
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($coverUrl)
                                        <img src="{{ $coverUrl }}" class="w-11 h-11 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-11 h-11 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400 shrink-0">
                                            <i class="fa-solid fa-box"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-bold text-slate-900 flex items-center gap-2">
                                            <span>{{ $product->name }}</span>
                                            @if($groupsCount > 0)
                                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                                                    {{ $groupsCount }} {{ $groupsCount === 1 ? 'variación' : 'variaciones' }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-400">
                                            {{ $product->sku ? 'SKU: ' . $product->sku . ' · ' : '' }}/{{ $product->slug }}
                                            @if(count($galleryList) > 1)
                                                · {{ count($galleryList) }} fotos
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $product->category?->name ?? '—' }}</td>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $product->formattedPrice() }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $product->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $product->is_active ? 'Activo' : 'Oculto' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('admin.products.edit', $product) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">
                                    Editar
                                </a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline" onsubmit="return confirm('¿Eliminar este producto?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold">
                                        Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-400">Aún no has agregado productos a tu catálogo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div>{{ $products->links() }}</div>
        @endif
    </div>
</x-app-layout>