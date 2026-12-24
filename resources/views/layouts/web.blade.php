<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $siteName = trim((string) ($globalSettings['site_name'] ?? 'Mi Empresa'));
        $siteDesc = trim((string) ($globalSettings['site_description'] ?? ''));

        if (isset($post)) {
            $seoTitle = trim((string) ($post->meta_title ?? ''))
                ?: trim((string) ($post->title ?? ''))
                ?: $siteName;

            $seoDescription = trim((string) ($post->meta_description ?? ''))
                ?: trim((string) ($post->excerpt ?? ''))
                ?: $siteDesc;

            $seoKeywords = trim((string) ($post->meta_keywords ?? ''));

            $ogImage = trim((string) ($post->og_image_path ?? ''))
                ?: trim((string) ($post->featured_image ?? ''))
                ?: null;

            $ogType = 'article';
        } elseif (isset($page)) {
            $seoTitle = trim((string) ($page->meta_title ?? ''))
                ?: trim((string) ($page->title ?? ''))
                ?: $siteName;

            $seoDescription = trim((string) ($page->meta_description ?? ''))
                ?: $siteDesc;

            $seoKeywords = trim((string) ($page->meta_keywords ?? ''));

            $ogImage = trim((string) ($page->og_image_path ?? '')) ?: null;

            $ogType = 'website';
        } else {
            $seoTitle       = $siteName;
            $seoDescription = $siteDesc;
            $seoKeywords    = '';
            $ogImage        = null;
            $ogType         = 'website';
        }

        $faviconUrl = (isset($page) && trim((string) ($page->favicon_path ?? '')) !== '')
            ? trim((string) $page->favicon_path)
            : (!empty(trim((string) ($globalSettings['favicon'] ?? '')))
                ? asset('storage/' . ltrim(trim((string) $globalSettings['favicon']), '/'))
                : asset('favicon.ico'));
    @endphp

    <title>{{ $seoTitle }}</title>

    @if($seoDescription !== '')
        <meta name="description" content="{{ $seoDescription }}">
    @endif

    @if($seoKeywords !== '')
        <meta name="keywords" content="{{ $seoKeywords }}">
    @endif

    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="{{ $faviconUrl }}">

    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $seoTitle }}">

    @if($seoDescription !== '')
        <meta property="og:description" content="{{ $seoDescription }}">
    @endif

    @if($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Fuentes y Font Awesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Cloudflare Turnstile & Alpine.js -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

    {{-- Plugins de Alpine.js (siempre antes del core y con defer) --}}
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/intersect@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/focus@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/mask@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Tailwind CSS (Motor JIT en navegador para soportar cualquier plantilla) -->
    <script src="https://cdn.tailwindcss.com"></script>
    @if(!empty(trim((string) ($globalSettings['tailwind_config_script'] ?? ''))))
        {!! $globalSettings['tailwind_config_script'] !!}
    @else
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        },
                        colors: {
                            brandDark: '#1A0B5E',
                            brandLight: '#9484F7',
                            brandGray: '#606060',
                            brandBg: '#FBFBFE',
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        [x-cloak] { display: none !important; }
        .glow-effect { box-shadow: 0 10px 30px -10px rgba(148, 132, 247, 0.45); }
    </style>

    @if(!empty(trim((string) ($globalSettings['head_scripts'] ?? '')))){!! trim($globalSettings['head_scripts']) !!}@endif
    @if(isset($page) && !empty(trim((string) ($page->head_scripts ?? '')))){!! trim($page->head_scripts) !!}@endif
    @if(isset($post) && !empty(trim((string) ($post->head_scripts ?? '')))){!! trim($post->head_scripts) !!}@endif
</head>
<body class="bg-brandBg text-gray-800 font-sans antialiased overflow-x-clip selection:bg-brandDark selection:text-white" x-data="appState">

    @if(!empty(trim((string) ($globalSettings['body_start_scripts'] ?? '')))){!! trim($globalSettings['body_start_scripts']) !!}@endif

    <!-- Notificación Toast Universal -->
    <div x-show="toast.show" x-transition x-cloak
         class="fixed bottom-6 right-20 z-50 bg-gray-900 text-white px-6 py-4 rounded-2xl shadow-2xl flex items-center gap-3 border border-gray-800 text-sm font-semibold"
         style="display: none;">
        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
        <p x-text="toast.message"></p>
    </div>

    {{-- HEADER DINÁMICO MODULAR --}}
    @include('partials.header')

    {{-- ÁREA PRINCIPAL UNIFICADA --}}
    <main class="min-h-screen">
        @yield('content')
        @isset($slot)
            {{ $slot }}
        @endisset
    </main>

    {{-- FOOTER DINÁMICO MODULAR --}}
    @include('partials.footer')

    <!-- Botón Flotante de WhatsApp -->
    @if(!empty($globalSettings['whatsapp_number']))
        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $globalSettings['whatsapp_number']) }}?text=Hola!%20Me%20gustar%C3%ADa%20solicitar%20informaci%C3%B3n."
           target="_blank"
           rel="noopener noreferrer"
           aria-label="Contactar por WhatsApp"
           class="fixed bottom-6 right-6 z-50 w-14 h-14 rounded-full bg-emerald-500 hover:bg-emerald-400 text-white flex items-center justify-center text-2xl shadow-xl hover:scale-105 transition-all shadow-emerald-500/20">
            <i class="fa-brands fa-whatsapp"></i>
        </a>
    @endif

    {{-- SCRIPTS MODULARES (Alpine AppState, CRM y WhatsApp) --}}
    @include('partials.app-scripts')

    @if(!empty(trim((string) ($globalSettings['body_end_scripts'] ?? '')))){!! trim($globalSettings['body_end_scripts']) !!}@endif
    @include('partials.chatbot-widget')
</body>
</html>