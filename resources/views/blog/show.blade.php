@extends('layouts.web')

@section('content')
    @php
        $previewTenantSlug = request()->route('tenantSlug');
        $blogIndexUrl = $previewTenantSlug
            ? route('tenant.preview.blog.index', $previewTenantSlug)
            : route('blog.index');
    @endphp

    <article class="py-24 bg-white min-h-screen">

        <!-- ENCABEZADO DEL ARTÍCULO -->
        <header class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center mb-16 space-y-6">
            <div class="flex flex-wrap items-center justify-center gap-3 text-xs font-bold tracking-widest uppercase">
                @if($post->category)
                    <a href="{{ $blogIndexUrl . '?categoria=' . urlencode($post->category->slug) }}"
                       class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-3.5 py-1.5 rounded-full transition">
                        {{ $post->category->name }}
                    </a>
                @endif
                <span class="text-gray-400 flex items-center gap-2">
                    <i class="fa-regular fa-calendar text-[11px]"></i>
                    Publicado el {{ $post->published_at ? $post->published_at->format('d M, Y') : ($post->created_at ? $post->created_at->format('d M, Y') : 'Borrador') }}
                </span>
            </div>

            <h1 class="text-4xl md:text-6xl font-black text-gray-900 leading-tight tracking-tight">
                {{ $post->title }}
            </h1>

            @if($post->excerpt)
                <p class="text-lg md:text-xl text-gray-500 max-w-2xl mx-auto leading-relaxed font-normal">
                    {{ $post->excerpt }}
                </p>
            @endif
        </header>

        <!-- IMAGEN DESTACADA DE PORTADA -->
        @if($post->featured_image)
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 mb-16">
                <div class="overflow-hidden rounded-3xl md:rounded-[2.5rem] shadow-xl border border-gray-100 bg-gray-50">
                    <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" class="w-full h-auto max-h-[550px] object-cover">
                </div>
            </div>
        @endif

        <!-- CONTENIDO PRINCIPAL (INYECCIÓN CODEMIRROR / PROSE AGNOSTICO) -->
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="prose prose-lg max-w-none text-gray-800 leading-relaxed font-normal
                        prose-headings:font-bold prose-headings:text-gray-900 prose-headings:tracking-tight
                        prose-a:font-semibold prose-a:underline hover:prose-a:opacity-80
                        prose-img:rounded-2xl prose-img:shadow-md">
                {!! $post->content !!}
            </div>

            <!-- PIE DEL ARTÍCULO / NAVEGACIÓN Y COMPARTIR -->
            <div class="mt-20 pt-10 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-6"
                 x-data="{
                    sharePost() {
                        if (navigator.share) {
                            navigator.share({
                                title: '{{ addslashes($post->title) }}',
                                text: '{{ addslashes($post->excerpt ?? $post->title) }}',
                                url: window.location.href
                            }).catch(() => {});
                        } else {
                            navigator.clipboard.writeText(window.location.href);
                            if (typeof this.showToast === 'function') {
                                this.showToast('Enlace copiado al portapapeles');
                            } else {
                                alert('Enlace copiado al portapapeles');
                            }
                        }
                    }
                 }">

                <a href="{{ $blogIndexUrl }}" class="inline-flex items-center gap-2 text-gray-500 hover:text-gray-900 font-bold text-sm transition-colors">
                    <i class="fa-solid fa-arrow-left text-xs"></i> Volver a todos los artículos
                </a>

                <button type="button" @click="sharePost()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-2.5 rounded-full font-bold text-sm transition flex items-center gap-2 shadow-sm">
                    <i class="fa-solid fa-share-nodes"></i>
                    <span>Compartir</span>
                </button>
            </div>

            <!-- ARTÍCULOS RELACIONADOS -->
            @if(isset($relatedPosts) && $relatedPosts->isNotEmpty())
                <section class="mt-20 pt-12 border-t border-gray-100">
                    <h2 class="text-2xl font-black text-gray-900 mb-8">Artículos Relacionados</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                        @foreach($relatedPosts as $rel)
                            @php
                                $relUrl = $previewTenantSlug
                                    ? route('tenant.preview.blog.show', [$previewTenantSlug, $rel->slug])
                                    : route('blog.show', $rel->slug);
                            @endphp
                            <a href="{{ $relUrl }}" class="group bg-gray-50 rounded-2xl border border-gray-100 overflow-hidden hover:shadow-md transition flex flex-col">
                                <div class="aspect-video bg-gray-200 overflow-hidden">
                                    @if($rel->featured_image)
                                        <img src="{{ $rel->featured_image }}" alt="{{ $rel->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-gray-400">
                                            <i class="fa-solid fa-newspaper text-2xl"></i>
                                        </div>
                                    @endif
                                </div>
                                <div class="p-5 flex-1 flex flex-col">
                                    @if($rel->category)
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">
                                            {{ $rel->category->name }}
                                        </span>
                                    @endif
                                    <h3 class="text-sm font-bold text-gray-900 group-hover:text-gray-600 transition line-clamp-2">
                                        {{ $rel->title }}
                                    </h3>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

        </div>
    </article>
@endsection