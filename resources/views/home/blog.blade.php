@extends('layouts.web')

@section('content')
@php
    $siteName = $globalSettings['site_name'] ?? 'Nuestro Blog';
    $siteDesc = $globalSettings['site_description'] ?? 'Guías, análisis y artículos actualizados para nuestra comunidad.';
    $rawWhatsapp = preg_replace('/[^0-9]/', '', (string) ($globalSettings['whatsapp_number'] ?? ''));

    $hasPosts = $posts instanceof \Illuminate\Pagination\LengthAwarePaginator
        ? $posts->isNotEmpty()
        : (is_countable($posts) && count($posts) > 0);

    $isFirstPage = !($posts instanceof \Illuminate\Pagination\LengthAwarePaginator) || $posts->currentPage() === 1;
    $featuredPost = ($hasPosts && $isFirstPage) ? $posts->first() : null;
    $gridPosts = $featuredPost ? $posts->slice(1) : $posts;
@endphp

<div class="bg-brandBg min-h-screen">

    {{-- BANNER OPCIONAL DESDE LA PÁGINA 'INICIO' --}}
    @if($customHeroPage && !empty($customHeroPage->content))
        <div>
            {!! $customHeroPage->content !!}
        </div>
    @endif

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-12">

        {{-- CABECERA EDITORIAL --}}
        <header class="border-b border-gray-200 pb-8 flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div class="max-w-2xl space-y-3">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brandDark text-white text-[11px] font-bold uppercase tracking-widest">
                    <i class="fa-solid fa-newspaper text-brandLight"></i> Revista & Artículos
                </span>
                <h1 class="text-4xl md:text-5xl font-black text-brandDark tracking-tight leading-tight">
                    {{ $siteName }}
                </h1>
                <p class="text-base text-brandGray leading-relaxed">
                    {{ $siteDesc }}
                </p>
            </div>

            <form action="{{ url($blogBaseUrl) }}" method="GET" class="flex gap-2 w-full md:w-80">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar artículos..."
                       class="flex-1 px-4 py-2.5 rounded-xl bg-white border border-gray-200 text-sm focus:outline-none focus:border-brandLight">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold transition">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </header>

        {{-- ARTÍCULO DESTACADO PRINCIPAL (PORTADA) --}}
        @if($featuredPost)
            @php $featuredUrl = url($blogBaseUrl . '/' . $featuredPost->slug); @endphp
            <article class="bg-white rounded-3xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-xl transition grid grid-cols-1 lg:grid-cols-12 group">
                <a href="{{ $featuredUrl }}" class="lg:col-span-7 aspect-video lg:aspect-auto bg-gray-100 overflow-hidden relative block min-h-[260px]">
                    @if($featuredPost->featured_image)
                        <img src="{{ $featuredPost->featured_image }}" alt="{{ $featuredPost->title }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-gray-300">
                            <i class="fa-solid fa-newspaper text-5xl"></i>
                        </div>
                    @endif
                    <span class="absolute top-4 left-4 px-3 py-1 rounded-full bg-brandDark text-white text-[10px] font-bold uppercase tracking-wider">
                        Destacado
                    </span>
                </a>

                <div class="lg:col-span-5 p-8 md:p-10 flex flex-col justify-center space-y-4">
                    <div class="flex flex-wrap items-center gap-3 text-xs font-bold uppercase tracking-wider">
                        @if($featuredPost->category)
                            <a href="{{ url($blogBaseUrl) . '?categoria=' . urlencode($featuredPost->category->slug) }}"
                               class="px-3 py-1 rounded-full bg-brandLight/15 text-brandDark">
                                {{ $featuredPost->category->name }}
                            </a>
                        @endif
                        <span class="text-gray-400">
                            {{ ($featuredPost->published_at ?? $featuredPost->created_at)?->format('d M, Y') }}
                        </span>
                    </div>

                    <h2 class="text-2xl md:text-3xl font-black text-gray-900 leading-tight group-hover:text-brandDark transition">
                        <a href="{{ $featuredUrl }}">{{ $featuredPost->title }}</a>
                    </h2>

                    <p class="text-sm text-gray-600 leading-relaxed line-clamp-4">
                        {{ $featuredPost->excerpt ?? \Illuminate\Support\Str::limit(strip_tags($featuredPost->content), 180) }}
                    </p>

                    <div class="pt-2">
                        <a href="{{ $featuredUrl }}"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold transition">
                            Leer artículo completo <i class="fa-solid fa-arrow-right text-[11px]"></i>
                        </a>
                    </div>
                </div>
            </article>
        @endif

        {{-- CONTENIDO PRINCIPAL + SIDEBAR EDITORIAL --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">

            {{-- GRILLA DE PUBLICACIONES --}}
            <div class="lg:col-span-8 space-y-8">
                @if($hasPosts && $gridPosts->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach($gridPosts as $post)
                            @php $articleUrl = url($blogBaseUrl . '/' . $post->slug); @endphp
                            <article class="bg-white rounded-3xl border border-gray-200 overflow-hidden hover:shadow-lg transition flex flex-col group">
                                <a href="{{ $articleUrl }}" class="block aspect-video bg-gray-100 overflow-hidden relative">
                                    @if($post->featured_image)
                                        <img src="{{ $post->featured_image }}" alt="{{ $post->title }}"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-gray-300">
                                            <i class="fa-solid fa-newspaper text-3xl"></i>
                                        </div>
                                    @endif

                                    @if($post->category)
                                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-white/90 text-gray-900 text-[10px] font-bold uppercase shadow-sm">
                                            {{ $post->category->name }}
                                        </span>
                                    @endif
                                </a>

                                <div class="p-6 flex flex-col flex-1">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">
                                        {{ ($post->published_at ?? $post->created_at)?->format('d M, Y') }}
                                    </span>

                                    <h3 class="text-lg font-bold text-gray-900 mt-2 mb-2 leading-snug group-hover:text-brandDark transition">
                                        <a href="{{ $articleUrl }}">{{ $post->title }}</a>
                                    </h3>

                                    <p class="text-xs text-gray-500 leading-relaxed line-clamp-3 mb-5 flex-1">
                                        {{ $post->excerpt ?? \Illuminate\Support\Str::limit(strip_tags($post->content), 120) }}
                                    </p>

                                    <a href="{{ $articleUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-brandDark hover:text-brandLight transition mt-auto">
                                        Leer más <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if($posts instanceof \Illuminate\Pagination\LengthAwarePaginator)
                        <div class="pt-4">
                            {{ $posts->links() }}
                        </div>
                    @endif
                @elseif(!$hasPosts)
                    <div class="bg-white rounded-3xl border border-dashed border-gray-300 p-12 text-center space-y-3">
                        <i class="fa-solid fa-newspaper text-4xl text-gray-300"></i>
                        <h2 class="text-lg font-black text-gray-800">Próximamente nuevas publicaciones</h2>
                        <p class="text-sm text-gray-500">Publica artículos desde el panel administrativo para llenar automáticamente esta portada.</p>
                    </div>
                @endif
            </div>

            {{-- SIDEBAR: CATEGORÍAS Y CONTACTO --}}
            <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
                @if($categories->isNotEmpty())
                    <div class="bg-white rounded-3xl border border-gray-200 p-6 space-y-4">
                        <h3 class="text-xs font-black uppercase tracking-widest text-brandDark border-b border-gray-100 pb-3">
                            Categorías
                        </h3>
                        <ul class="space-y-2">
                            @foreach($categories as $cat)
                                <li>
                                    <a href="{{ url($blogBaseUrl) . '?categoria=' . urlencode($cat->slug) }}"
                                       class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-gray-50 text-sm font-semibold text-gray-700 hover:text-brandDark transition">
                                        <span>{{ $cat->name }}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 text-[11px] font-bold">
                                            {{ $cat->posts_count }}
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="bg-brandDark text-white rounded-3xl p-6 space-y-4 shadow-lg">
                    <h3 class="text-base font-black text-white">¿Necesitas asesoría personalizada?</h3>
                    <p class="text-xs text-white/80 leading-relaxed">
                        Resolvemos tus dudas directamente y te compartimos información a la medida de tu proyecto.
                    </p>
                    <div class="flex flex-col gap-2">
                        @if($rawWhatsapp !== '')
                            <a href="https://wa.me/{{ $rawWhatsapp }}" target="_blank" rel="noopener noreferrer"
                               class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center justify-center gap-2 transition">
                                <i class="fa-brands fa-whatsapp text-base"></i> Escribir por WhatsApp
                            </a>
                        @endif
                        <a href="{{ url($catalogBaseUrl) }}"
                           class="w-full py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold text-center transition">
                            Explorar Catálogo
                        </a>
                    </div>
                </div>
            </aside>
        </div>

    </div>
</div>
@endsection