@extends('layouts.web')

@section('content')
@php
    $gallery = !empty($product->gallery) ? $product->gallery : array_filter([$product->image]);
    $initialImage = $product->image ?: ($gallery[0] ?? '');
    $initialVariants = [];
    foreach (($product->variants ?? []) as $variant) {
        if (!empty($variant['name']) && !empty($variant['options'][0])) {
            $initialVariants[$variant['name']] = $variant['options'][0];
        }
    }
@endphp

<div x-data="{
        activeImage: @js($initialImage),
        qty: 1,
        selectedVariants: @js($initialVariants)
    }" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-16">

    <!-- Breadcrumb jerárquico -->
    <nav class="text-xs text-gray-500 flex flex-wrap items-center gap-2">
        <a href="{{ url($basePrefix) }}" class="hover:text-brandDark font-semibold">Catálogo</a>
        @if($product->category?->parent)
            <span>/</span>
            <a href="{{ url($basePrefix . '/categoria/' . $product->category->parent->slug) }}" class="hover:text-brandDark">
                {{ $product->category->parent->name }}
            </a>
        @endif
        @if($product->category)
            <span>/</span>
            <a href="{{ url($basePrefix . '/categoria/' . $product->category->slug) }}" class="hover:text-brandDark">
                {{ $product->category->name }}
            </a>
        @endif
        <span>/</span>
        <span class="text-gray-800 font-semibold">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <!-- Galería -->
        <div class="lg:col-span-6 space-y-4">
            <div class="aspect-square bg-white rounded-3xl border border-gray-200 overflow-hidden flex items-center justify-center">
                <template x-if="activeImage">
                    <img :src="activeImage" alt="{{ $product->name }}" class="w-full h-full object-contain">
                </template>
                <template x-if="!activeImage">
                    <i class="fa-solid fa-box-open text-6xl text-gray-200"></i>
                </template>
            </div>

            @if(count($gallery) > 1)
                <div class="grid grid-cols-5 gap-3">
                    @foreach($gallery as $img)
                        <button type="button" @click="activeImage = @js($img)"
                                :class="activeImage === @js($img) ? 'ring-2 ring-brandLight border-brandLight' : 'border-gray-200 opacity-75 hover:opacity-100'"
                                class="aspect-square rounded-xl overflow-hidden border bg-white">
                            <img src="{{ $img }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Información y Compra/Cotización -->
        <div class="lg:col-span-6 space-y-6">
            <div>
                @if($product->sku)
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">SKU: {{ $product->sku }}</span>
                @endif
                <h1 class="text-3xl md:text-4xl font-black text-brandDark mt-1">{{ $product->name }}</h1>
                <div class="text-2xl font-black text-gray-900 mt-3">{{ $product->formattedPrice() }}</div>
            </div>

            @if($product->short_description)
                <p class="text-sm text-gray-600 leading-relaxed">{{ $product->short_description }}</p>
            @endif

            <!-- Variantes dinámicas -->
            @if(!empty($product->variants))
                <div class="p-5 bg-gray-50 rounded-2xl border border-gray-200 space-y-4">
                    @foreach($product->variants as $variant)
                        @if(!empty($variant['name']) && !empty($variant['options']))
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-700 mb-2">
                                    {{ $variant['name'] }}
                                </label>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($variant['options'] as $opt)
                                        <button type="button"
                                                @click="selectedVariants[@js($variant['name'])] = @js($opt)"
                                                :class="selectedVariants[@js($variant['name'])] === @js($opt)
                                                    ? 'bg-brandDark text-white border-brandDark'
                                                    : 'bg-white text-gray-700 border-gray-300 hover:border-brandLight'"
                                                class="px-3.5 py-2 rounded-xl border text-xs font-bold transition">
                                            {{ $opt }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            <!-- Cantidad + Agregar al Carrito -->
            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                <div class="flex items-center border border-gray-300 rounded-xl bg-white w-36 justify-between px-4 py-2.5">
                    <button type="button" @click="if (qty > 1) qty--" class="text-lg font-bold text-gray-500 hover:text-brandDark">−</button>
                    <span x-text="qty" class="font-bold text-sm"></span>
                    <button type="button" @click="qty++" class="text-lg font-bold text-gray-500 hover:text-brandDark">+</button>
                </div>

                <button type="button"
                        @click="$dispatch('add-to-cart', {
                            id: {{ $product->id }},
                            name: @js($product->name),
                            sku: @js($product->sku),
                            price: @js($product->price),
                            currency: @js($product->currency ?: 'MXN'),
                            image: activeImage,
                            selectedVariants: { ...selectedVariants },
                            qty: qty
                        })"
                        class="flex-1 py-4 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm flex items-center justify-center gap-2 transition shadow-lg">
                    <i class="fa-solid fa-cart-plus"></i> Agregar al Pedido / Cotización
                </button>
            </div>

            @if($product->datasheet_path)
                <a href="{{ asset('storage/' . $product->datasheet_path) }}" target="_blank"
                   class="inline-flex items-center gap-2 text-xs font-bold text-brandDark hover:text-brandLight">
                    <i class="fa-solid fa-file-arrow-down text-base"></i> Descargar Ficha Técnica
                </a>
            @endif

            <!-- Tabla de Especificaciones -->
            @if(!empty($product->specifications))
                <div class="pt-4 border-t border-gray-200">
                    <h2 class="text-sm font-bold uppercase text-gray-800 mb-3">Especificaciones Técnicas</h2>
                    <dl class="divide-y divide-gray-100 border border-gray-200 rounded-2xl overflow-hidden text-xs">
                        @foreach($product->specifications as $spec)
                            <div class="grid grid-cols-3 px-4 py-2.5 bg-white even:bg-gray-50">
                                <dt class="font-bold text-gray-700">{{ $spec['label'] ?? '' }}</dt>
                                <dd class="col-span-2 text-gray-600">{{ $spec['value'] ?? '' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </div>
    </div>

    <!-- Descripción detallada -->
    @if($product->description)
        <div class="bg-white rounded-3xl border border-gray-200 p-8 shadow-sm">
            <h2 class="text-lg font-black text-brandDark mb-4">Descripción del Producto</h2>
            <div class="prose prose-sm max-w-none text-gray-700">
                {!! $product->description !!}
            </div>
        </div>
    @endif

    <!-- Productos Relacionados -->
    @if($related->isNotEmpty())
        <section class="space-y-5">
            <h2 class="text-xl font-black text-brandDark">Productos Relacionados</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
                @foreach($related as $rel)
                    @php $relImg = $rel->image ?: ($rel->gallery[0] ?? null); @endphp
                    <a href="{{ url($basePrefix . '/' . $rel->slug) }}"
                       class="bg-white rounded-2xl border border-gray-200 overflow-hidden hover:shadow-md transition flex flex-col">
                        <div class="aspect-square bg-gray-100 overflow-hidden">
                            @if($relImg)
                                <img src="{{ $relImg }}" alt="{{ $rel->name }}" class="w-full h-full object-cover">
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="text-xs font-bold text-gray-900 line-clamp-2">{{ $rel->name }}</h3>
                            <p class="text-xs font-black text-brandDark mt-1">{{ $rel->formattedPrice() }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection