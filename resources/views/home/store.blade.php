@extends('layouts.web')

@section('content')
@php
    $siteName = $globalSettings['site_name'] ?? 'Nuestra Tienda';
    $siteDesc = $globalSettings['site_description'] ?? 'Explora nuestro catálogo y arma tu pedido para cotizar directo por WhatsApp.';
    $rawWhatsapp = preg_replace('/[^0-9]/', '', (string) ($globalSettings['whatsapp_number'] ?? ''));
@endphp

<div class="bg-brandBg min-h-screen">

    {{-- HERO PERSONALIZADO DESDE PÁGINA 'INICIO' O HERO AUTOMÁTICO DE TIENDA --}}
    @if($customHeroPage && !empty($customHeroPage->content))
        <div>
            {!! $customHeroPage->content !!}
        </div>
    @else
        <section class="bg-brandDark text-white py-16 md:py-24 relative overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-3xl space-y-6">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 text-white text-xs font-bold uppercase tracking-widest">
                        <i class="fa-solid fa-store text-brandLight"></i> Tienda en Línea
                    </span>

                    <h1 class="text-4xl md:text-6xl font-black tracking-tight leading-tight text-white">
                        {{ $siteName }}
                    </h1>

                    <p class="text-base md:text-lg text-white/80 leading-relaxed max-w-2xl">
                        {{ $siteDesc }}
                    </p>

                    <form action="{{ url($catalogBaseUrl) }}" method="GET" class="flex flex-col sm:flex-row gap-3 max-w-xl pt-2">
                        <div class="relative flex-1">
                            <input type="search" name="q" placeholder="¿Qué producto estás buscando?"
                                   class="w-full pl-11 pr-4 py-3.5 rounded-2xl bg-white text-gray-900 placeholder-gray-400 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-brandLight">
                            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        </div>
                        <button type="submit"
                                class="px-7 py-3.5 rounded-2xl bg-brandLight hover:opacity-90 text-white font-bold text-sm transition shadow-lg shrink-0">
                            Buscar
                        </button>
                    </form>

                    <div class="flex flex-wrap items-center gap-4 pt-2 text-xs text-white/80">
                        <a href="{{ url($catalogBaseUrl) }}" class="font-bold text-white underline underline-offset-4 hover:text-brandLight transition">
                            Ver todo el catálogo →
                        </a>
                        <button type="button" @click="$dispatch('open-cart')" class="inline-flex items-center gap-1.5 font-bold text-white/90 hover:text-white transition">
                            <i class="fa-solid fa-cart-shopping text-brandLight"></i> Ver mi pedido
                        </button>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-16">

        {{-- CATEGORÍAS DESTACADAS --}}
        @if($categories->isNotEmpty())
            <section class="space-y-6">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-brandLight">Explorar por sección</span>
                        <h2 class="text-2xl md:text-3xl font-black text-brandDark mt-1">Categorías</h2>
                    </div>
                    <a href="{{ url($catalogBaseUrl) }}" class="text-xs font-bold text-brandDark hover:text-brandLight transition">
                        Ver catálogo completo →
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                    @foreach($categories as $cat)
                        <a href="{{ url($catalogBaseUrl . '/categoria/' . $cat->slug) }}"
                           class="group bg-white rounded-2xl border border-gray-200 p-5 hover:border-brandLight hover:shadow-md transition flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-bold text-sm text-gray-900 group-hover:text-brandDark truncate">{{ $cat->name }}</h3>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $cat->products_count }} producto(s)</p>
                            </div>
                            <span class="w-9 h-9 rounded-xl bg-gray-100 group-hover:bg-brandDark group-hover:text-white text-brandDark flex items-center justify-center transition shrink-0">
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- PRODUCTOS DESTACADOS --}}
        @if($featuredProducts->isNotEmpty())
            <section class="space-y-6">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-brandLight">Selección recomendada</span>
                        <h2 class="text-2xl md:text-3xl font-black text-brandDark mt-1">Productos Destacados</h2>
                    </div>
                    <a href="{{ url($catalogBaseUrl) }}" class="text-xs font-bold text-brandDark hover:text-brandLight transition">
                        Ver todos →
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($featuredProducts as $product)
                        @php
                            $prodImg = $product->image ?: ($product->gallery[0] ?? null);
                            $hasVariants = !empty($product->variants);
                            $productUrl = url($catalogBaseUrl . '/' . $product->slug);
                        @endphp
                        <article class="bg-white rounded-3xl border border-gray-200 overflow-hidden hover:shadow-xl transition flex flex-col group">
                            <a href="{{ $productUrl }}" class="block aspect-square bg-gray-100 overflow-hidden relative">
                                @if($prodImg)
                                    <img src="{{ $prodImg }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-300">
                                        <i class="fa-solid fa-box-open text-4xl"></i>
                                    </div>
                                @endif
                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black uppercase shadow-sm">
                                    Destacado
                                </span>
                            </a>

                            <div class="p-5 flex flex-col flex-1">
                                @if($product->category)
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">{{ $product->category->name }}</span>
                                @endif
                                <h3 class="font-bold text-gray-900 text-sm mt-1 line-clamp-2 group-hover:text-brandDark transition">
                                    <a href="{{ $productUrl }}">{{ $product->name }}</a>
                                </h3>
                                <p class="text-lg font-black text-brandDark mt-2">{{ $product->formattedPrice() }}</p>

                                <div class="mt-auto pt-4">
                                    @if($hasVariants)
                                        <a href="{{ $productUrl }}"
                                           class="w-full py-2.5 px-4 rounded-xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold flex items-center justify-center gap-2 transition">
                                            <i class="fa-solid fa-sliders"></i> Elegir opciones
                                        </a>
                                    @else
                                        <button type="button"
                                                @click="$dispatch('add-to-cart', {
                                                    id: {{ $product->id }},
                                                    name: @js($product->name),
                                                    sku: @js($product->sku),
                                                    price: @js($product->price),
                                                    currency: @js($product->currency ?: 'MXN'),
                                                    image: @js($prodImg ?: ''),
                                                    selectedVariants: {},
                                                    qty: 1
                                                })"
                                                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center justify-center gap-2 transition">
                                            <i class="fa-solid fa-cart-plus"></i> Agregar al pedido
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- NOVEDADES / ÚLTIMOS PRODUCTOS --}}
        @if($latestProducts->isNotEmpty())
            <section class="space-y-6">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-brandLight">Recién llegados</span>
                        <h2 class="text-2xl md:text-3xl font-black text-brandDark mt-1">Últimos Productos</h2>
                    </div>
                    <a href="{{ url($catalogBaseUrl) }}" class="text-xs font-bold text-brandDark hover:text-brandLight transition">
                        Explorar catálogo →
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($latestProducts as $product)
                        @php
                            $prodImg = $product->image ?: ($product->gallery[0] ?? null);
                            $hasVariants = !empty($product->variants);
                            $productUrl = url($catalogBaseUrl . '/' . $product->slug);
                        @endphp
                        <article class="bg-white rounded-3xl border border-gray-200 overflow-hidden hover:shadow-xl transition flex flex-col group">
                            <a href="{{ $productUrl }}" class="block aspect-square bg-gray-100 overflow-hidden relative">
                                @if($prodImg)
                                    <img src="{{ $prodImg }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-300">
                                        <i class="fa-solid fa-box-open text-4xl"></i>
                                    </div>
                                @endif
                            </a>

                            <div class="p-5 flex flex-col flex-1">
                                @if($product->category)
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">{{ $product->category->name }}</span>
                                @endif
                                <h3 class="font-bold text-gray-900 text-sm mt-1 line-clamp-2 group-hover:text-brandDark transition">
                                    <a href="{{ $productUrl }}">{{ $product->name }}</a>
                                </h3>
                                <p class="text-lg font-black text-brandDark mt-2">{{ $product->formattedPrice() }}</p>

                                <div class="mt-auto pt-4">
                                    @if($hasVariants)
                                        <a href="{{ $productUrl }}"
                                           class="w-full py-2.5 px-4 rounded-xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold flex items-center justify-center gap-2 transition">
                                            <i class="fa-solid fa-sliders"></i> Elegir opciones
                                        </a>
                                    @else
                                        <button type="button"
                                                @click="$dispatch('add-to-cart', {
                                                    id: {{ $product->id }},
                                                    name: @js($product->name),
                                                    sku: @js($product->sku),
                                                    price: @js($product->price),
                                                    currency: @js($product->currency ?: 'MXN'),
                                                    image: @js($prodImg ?: ''),
                                                    selectedVariants: {},
                                                    qty: 1
                                                })"
                                                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center justify-center gap-2 transition">
                                            <i class="fa-solid fa-cart-plus"></i> Agregar al pedido
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if($featuredProducts->isEmpty() && $latestProducts->isEmpty())
            <div class="bg-white rounded-3xl border border-dashed border-gray-300 p-12 text-center space-y-3">
                <i class="fa-solid fa-store text-4xl text-gray-300"></i>
                <h2 class="text-lg font-black text-gray-800">Tu escaparate está listo</h2>
                <p class="text-sm text-gray-500">Agrega productos activos desde el panel administrativo para mostrarlos aquí automáticamente.</p>
            </div>
        @endif

        {{-- BARRA DE CONFIANZA Y ATENCIÓN DIRECTA --}}
        <section class="bg-white rounded-3xl border border-gray-200 p-8 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="flex items-start gap-4">
                <span class="w-11 h-11 rounded-2xl bg-brandLight/15 text-brandDark flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-cart-shopping"></i>
                </span>
                <div>
                    <h3 class="font-bold text-sm text-gray-900">Arma tu cotización</h3>
                    <p class="text-xs text-gray-500 mt-1">Agrega varios productos y envía tu lista en un solo clic.</p>
                </div>
            </div>
            <div class="flex items-start gap-4">
                <span class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <i class="fa-brands fa-whatsapp text-lg"></i>
                </span>
                <div>
                    <h3 class="font-bold text-sm text-gray-900">Atención directa por WhatsApp</h3>
                    <p class="text-xs text-gray-500 mt-1">Un asesor confirma disponibilidad, envío y formas de pago.</p>
                </div>
            </div>
            <div class="flex items-center md:justify-end">
                @if($rawWhatsapp !== '')
                    <a href="https://wa.me/{{ $rawWhatsapp }}" target="_blank" rel="noopener noreferrer"
                       class="px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold inline-flex items-center gap-2 shadow-sm transition">
                        <i class="fa-brands fa-whatsapp text-base"></i> Hablar con un asesor
                    </a>
                @else
                    <a href="{{ url($catalogBaseUrl) }}"
                       class="px-6 py-3 rounded-2xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold inline-flex items-center gap-2 shadow-sm transition">
                        Explorar catálogo →
                    </a>
                @endif
            </div>
        </section>

    </div>
</div>
@endsection