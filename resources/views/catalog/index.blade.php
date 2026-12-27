@extends('layouts.web')

@section('content')
<div x-data class="bg-gray-50/60 min-h-screen py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">

        {{-- Encabezado y Buscador --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-brandLight">
                    {{ $globalSettings['site_name'] ?? 'Catálogo' }}
                </span>
                <h1 class="text-3xl md:text-4xl font-black text-brandDark mt-1">
                    {{ $activeCategory ? $activeCategory->name : 'Catálogo de Productos' }}
                </h1>
                @if($activeCategory?->description)
                    <p class="text-sm text-gray-500 mt-2 max-w-2xl">{{ $activeCategory->description }}</p>
                @endif
            </div>

            <form method="GET" action="{{ url($basePrefix) }}" class="flex gap-2 w-full md:w-96">
                <div class="relative flex-1">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar producto o SKU..."
                           class="w-full px-4 py-2.5 pr-9 rounded-xl border border-gray-300 bg-white text-sm focus:outline-none focus:border-brandLight">
                    @if(request()->filled('q'))
                        <a href="{{ url($basePrefix) }}" title="Limpiar búsqueda"
                           class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs font-bold">
                            ✕
                        </a>
                    @endif
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold transition">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Filtro de Categorías --}}
            <aside class="lg:col-span-3 bg-white p-5 rounded-2xl border border-gray-200 shadow-sm space-y-2">
                <h2 class="text-xs font-black uppercase tracking-wider text-gray-400 px-2 pb-2 border-b border-gray-100">
                    Categorías
                </h2>

                <a href="{{ url($basePrefix) }}"
                   class="block px-3 py-2 rounded-xl text-sm font-semibold transition {{ !$activeCategory ? 'bg-brandDark text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                    Todos los productos
                </a>

                @foreach($categories as $cat)
                    <div>
                        <a href="{{ url($basePrefix . '/categoria/' . $cat->slug) }}"
                           class="block px-3 py-2 rounded-xl text-sm font-semibold transition {{ $activeCategory?->id === $cat->id ? 'bg-brandDark text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                            {{ $cat->name }}
                        </a>
                        @if($cat->children->isNotEmpty())
                            <div class="pl-4 mt-1 space-y-1">
                                @foreach($cat->children as $child)
                                    <a href="{{ url($basePrefix . '/categoria/' . $child->slug) }}"
                                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $activeCategory?->id === $child->id ? 'bg-brandLight/15 text-brandDark' : 'text-gray-500 hover:text-brandDark hover:bg-gray-50' }}">
                                        ↳ {{ $child->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </aside>

            {{-- Grilla de Productos --}}
            <div class="lg:col-span-9">
                @if($products->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                        @foreach($products as $product)
                            @php
                                $productUrl  = url($basePrefix . '/' . $product->slug);
                                $galleryList = $product->resolvedGallery();
                                $coverImage  = $galleryList[0] ?? null;
                                $hasVariants = $product->hasVariants();
                            @endphp
                            <article class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-lg transition flex flex-col group">
                                <a href="{{ $productUrl }}" class="block aspect-square bg-gray-100 overflow-hidden relative">
                                    @if($coverImage)
                                        <img src="{{ $coverImage }}" alt="{{ $product->name }}"
                                             class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-gray-300">
                                            <i class="fa-solid fa-box-open text-4xl"></i>
                                        </div>
                                    @endif

                                    @if($product->is_featured)
                                        <span class="absolute top-3 left-3 bg-brandDark text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full shadow-xs">
                                            Destacado
                                        </span>
                                    @endif

                                    @if($hasVariants)
                                        <span class="absolute bottom-3 left-3 bg-white/90 backdrop-blur-xs text-gray-800 text-[10px] font-bold px-2.5 py-1 rounded-full shadow-xs">
                                            <i class="fa-solid fa-sliders mr-1 text-brandLight"></i> Múltiples opciones
                                        </span>
                                    @endif
                                </a>

                                <div class="p-5 flex flex-col flex-1">
                                    @if($product->category)
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">
                                            {{ $product->category->name }}
                                        </span>
                                    @endif

                                    <h2 class="font-bold text-gray-900 mt-1 leading-snug group-hover:text-brandLight transition">
                                        <a href="{{ $productUrl }}">{{ $product->name }}</a>
                                    </h2>

                                    @if($product->short_description)
                                        <p class="text-xs text-gray-500 mt-2 line-clamp-2 flex-1">
                                            {{ $product->short_description }}
                                        </p>
                                    @endif

                                    <div class="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between gap-2">
                                        <span class="font-black text-brandDark text-sm">
                                            {{ $product->formattedPrice() }}
                                        </span>

                                        @if(!$hasVariants)
                                            <button type="button"
                                                    @click="$dispatch('add-to-cart', {
                                                        id: {{ $product->id }},
                                                        name: @js($product->name),
                                                        sku: @js($product->sku),
                                                        price: @js($product->price),
                                                        currency: @js($product->currency ?: 'MXN'),
                                                        image: @js($coverImage),
                                                        selectedVariants: {},
                                                        qty: 1
                                                    })"
                                                    class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition whitespace-nowrap">
                                                <i class="fa-solid fa-cart-plus mr-1"></i> Agregar
                                            </button>
                                        @else
                                            <a href="{{ $productUrl }}"
                                               class="px-3 py-2 rounded-xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold transition whitespace-nowrap">
                                                Elegir opciones
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if($products->hasPages())
                        <div class="mt-10">{{ $products->links() }}</div>
                    @endif
                @else
                    <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-14 text-center">
                        <i class="fa-solid fa-box-open text-4xl text-gray-300 mb-3"></i>
                        <h3 class="font-bold text-gray-800">No se encontraron productos</h3>
                        <p class="text-xs text-gray-500 mt-1">Prueba con otra búsqueda o selecciona otra categoría.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection