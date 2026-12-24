<?php
    $showTrigger = $showTrigger ?? true;
    $showModuleTrigger = $showModuleTrigger ?? false;
    $triggerLabel = $triggerLabel ?? 'Generar Prompt';

    $allSettings = \App\Models\Setting::pluck('value', 'key')->toArray();

    $activeTenantId = 1;
    if (class_exists(\App\Services\TenantContext::class)) {
        try {
            $activeTenantId = (int) (\App\Services\TenantContext::id() ?: 1);
        } catch (\Throwable $e) {
            $activeTenantId = 1;
        }
    }

    // Helper para normalizar teléfonos mexicanos (10 dígitos para tel:, 521+10 para wa.me) e internacionales
    $normalizePhone = function (?string $raw): ?array {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === '') {
            return null;
        }

        $mx10 = null;
        if (strlen($digits) === 13 && str_starts_with($digits, '521')) {
            $mx10 = substr($digits, 3);
        } elseif (strlen($digits) === 12 && str_starts_with($digits, '52')) {
            $mx10 = substr($digits, 2);
        } elseif (strlen($digits) === 10) {
            $mx10 = $digits;
        }

        if ($mx10 !== null) {
            $twoDigitArea = in_array(substr($mx10, 0, 2), ['55', '33', '81'], true);
            $display = $twoDigitArea
                ? substr($mx10, 0, 2) . ' ' . substr($mx10, 2, 4) . ' ' . substr($mx10, 6, 4)
                : substr($mx10, 0, 3) . ' ' . substr($mx10, 3, 3) . ' ' . substr($mx10, 6, 4);

            return [
                'raw'         => $raw,
                'display'     => $display,
                'call_digits' => $mx10,
                'call_href'   => 'tel:' . $mx10,
                'wa_digits'   => '521' . $mx10,
                'wa_href'     => 'https://wa.me/521' . $mx10,
            ];
        }

        return [
            'raw'         => $raw,
            'display'     => $raw,
            'call_digits' => $digits,
            'call_href'   => 'tel:+' . $digits,
            'wa_digits'   => $digits,
            'wa_href'     => 'https://wa.me/' . $digits,
        ];
    };

    // 1. Extraer Sistema de Diseño (Google Fonts + tailwind.config)
    $designSystem = $allSettings['tailwind_config_script'] ?? $allSettings['tailwind_config'] ?? '';
    if (empty(trim($designSystem)) && !empty($allSettings['head_scripts'])) {
        $extracted = [];
        if (preg_match('/<link[^>]*fonts\.googleapis\.com[^>]*>/i', $allSettings['head_scripts'], $fontMatch)) {
            $extracted[] = $fontMatch[0];
        }
        if (preg_match('/<script[^>]*>[\s\S]*?tailwind\.config[\s\S]*?<\/script>/i', $allSettings['head_scripts'], $twMatch)) {
            $extracted[] = $twMatch[0];
        }
        $designSystem = implode("\n", $extracted);
    }

    // 1B. Detectar colores HEX, tipografías (contenido y encabezados) y calcular reglas dinámicas de contraste (YIQ)
    $themeColors = [
        'brandDark'  => '#1A0B5E',
        'brandLight' => '#9484F7',
        'brandGray'  => '#606060',
        'brandBg'    => '#FBFBFE',
    ];
    $themeFont        = 'Plus Jakarta Sans';
    $themeHeadingFont = '';

    if (!empty($allSettings['tailwind_theme_json'])) {
        $decodedTheme = json_decode($allSettings['tailwind_theme_json'], true);
        if (is_array($decodedTheme)) {
            $themeColors = array_merge($themeColors, array_intersect_key($decodedTheme, $themeColors));
            if (!empty($decodedTheme['font'])) {
                $themeFont = trim((string) $decodedTheme['font']);
            }
            if (!empty($decodedTheme['heading_font'])) {
                $themeHeadingFont = trim((string) $decodedTheme['heading_font']);
            }
        }
    } elseif (!empty(trim($designSystem))) {
        foreach (array_keys($themeColors) as $colorKey) {
            if (preg_match("/{$colorKey}\s*:\s*['\"](#[0-9a-fA-F]{3,6})['\"]/i", $designSystem, $cm)) {
                $themeColors[$colorKey] = $cm[1];
            }
        }
        if (preg_match("/sans\s*:\s*\[\s*['\"]+\"?([^'\",]+)\"?['\"]/i", $designSystem, $fm)) {
            $themeFont = trim($fm[1]);
        }
        if (preg_match("/heading\s*:\s*\[\s*['\"]+\"?([^'\",]+)\"?['\"]/i", $designSystem, $hm)) {
            $themeHeadingFont = trim($hm[1]);
        }
    }

    if ($themeHeadingFont !== '' && strcasecmp($themeHeadingFont, $themeFont) === 0) {
        $themeHeadingFont = '';
    }

    $isHexDark = function (string $hex): bool {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            return false;
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return ((($r * 299) + ($g * 587) + ($b * 114)) / 1000) < 140;
    };

    $darkIsDark  = $isHexDark($themeColors['brandDark']);
    $lightIsDark = $isHexDark($themeColors['brandLight']);
    $bgIsDark    = $isHexDark($themeColors['brandBg']);
    $grayIsDark  = $isHexDark($themeColors['brandGray']);

    $textOnBrandDark = $darkIsDark
        ? 'text-white en títulos y text-slate-300 (o text-white/80) en párrafos'
        : 'text-slate-900 en títulos y text-slate-700 en párrafos';

    $textOnBrandBg = $bgIsDark
        ? 'text-white en títulos y text-slate-300 en párrafos (PROHIBIDO usar text-brandDark o text-gray-900 sobre bg-brandBg porque ambos son oscuros)'
        : 'text-brandDark (o text-slate-900) en títulos y text-brandGray (o text-slate-600) en párrafos';

    $textOnBrandLight = $lightIsDark ? 'text-white' : 'text-slate-950';

    $grayWarning = $grayIsDark
        ? 'PROHIBIDO usar text-brandGray sobre fondos oscuros (bg-brandDark, bg-slate-900, bg-slate-950, bg-zinc-950' . ($bgIsDark ? ' o bg-brandBg' : '') . '); en fondos oscuros usa text-slate-300 o text-white/80.'
        : 'PROHIBIDO usar text-brandGray sobre fondos blancos/claros si queda muy pálido; en fondos claros usa text-slate-600 o text-slate-700.';

    $contrastRulesCms = implode("\n", [
        "1. PROHIBIDO poner texto oscuro sobre fondo oscuro (NUNCA combines `bg-brandDark`, `bg-slate-900`, `bg-slate-950`, `bg-zinc-950` o `bg-black` con `text-brandDark`, `text-gray-900` o `text-slate-900`).",
        "2. PROHIBIDO poner texto claro sobre fondo claro (NUNCA combines `bg-white` o `bg-slate-50` con `text-white` o `text-slate-200`).",
        "3. Sobre `bg-brandDark` ({$themeColors['brandDark']}): usa siempre {$textOnBrandDark}.",
        "4. Sobre `bg-brandBg` ({$themeColors['brandBg']}): usa siempre {$textOnBrandBg}.",
        "5. Sobre botones/badges `bg-brandLight` ({$themeColors['brandLight']}): usa siempre `{$textOnBrandLight}`.",
        "6. {$grayWarning}",
        "7. En encabezados H1, H2, H3, tarjetas y botones declara SIEMPRE explícitamente la clase de color con alto contraste (ratio WCAG mínimo 4.5:1) respecto al fondo directo de su contenedor.",
    ]);

    // 2. Extraer y estructurar Directorio Dinámico (Teléfonos, WhatsApp y Redes)
    $rawDirectory = $allSettings['contact_directory_json']
        ?? $allSettings['contact_directory']
        ?? $allSettings['ai_contact_directory']
        ?? '';

    $phonesList = [];
    $seenWaKeys = [];
    $socialsList = [];
    $seenSocialUrls = [];
    $legacyContactText = '';

    $pushPhone = function (string $label, string $number, bool $isCall, bool $isWa) use (&$phonesList, &$seenWaKeys, $normalizePhone) {
        $norm = $normalizePhone($number);
        if (!$norm) {
            return;
        }
        $dedupeKey = $norm['wa_digits'];
        if (isset($seenWaKeys[$dedupeKey])) {
            $idx = $seenWaKeys[$dedupeKey];
            $phonesList[$idx]['use_call'] = $phonesList[$idx]['use_call'] || $isCall;
            $phonesList[$idx]['use_wa'] = $phonesList[$idx]['use_wa'] || $isWa;
            return;
        }
        $seenWaKeys[$dedupeKey] = count($phonesList);
        $phonesList[] = [
            'label'       => trim($label) !== '' ? trim($label) : 'Teléfono',
            'raw'         => $norm['raw'],
            'display'     => $norm['display'],
            'call_digits' => $norm['call_digits'],
            'call_href'   => $norm['call_href'],
            'wa_digits'   => $norm['wa_digits'],
            'wa_href'     => $norm['wa_href'],
            'use_call'    => $isCall,
            'use_wa'      => $isWa,
        ];
    };

    $pushSocial = function (string $network, string $url) use (&$socialsList, &$seenSocialUrls) {
        $cleanUrl = trim($url);
        if ($cleanUrl === '') {
            return;
        }
        $key = strtolower(rtrim($cleanUrl, '/'));
        if (isset($seenSocialUrls[$key])) {
            return;
        }
        $seenSocialUrls[$key] = true;
        $socialsList[] = [
            'network'  => trim($network) !== '' ? trim($network) : 'Red Social',
            'url'      => $cleanUrl,
            'selected' => true,
        ];
    };

    if (!empty(trim($rawDirectory))) {
        $decoded = json_decode($rawDirectory, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            foreach ($decoded['phones'] ?? [] as $p) {
                if (empty($p['number'])) continue;
                $pushPhone(
                    $p['label'] ?? 'Principal',
                    $p['number'],
                    !empty($p['is_call']),
                    !empty($p['is_whatsapp'])
                );
            }
            foreach ($decoded['socials'] ?? [] as $s) {
                if (!empty($s['url'])) {
                    $pushSocial($s['network'] ?? 'Red Social', $s['url']);
                }
            }
        } else {
            $legacyContactText = trim($rawDirectory);
        }
    }

    if (!empty($allSettings['whatsapp_number'])) {
        $pushPhone('WhatsApp Principal CRM', $allSettings['whatsapp_number'], false, true);
    }

    $fallbackSocialKeys = [
        'facebook_url'  => 'Facebook',
        'instagram_url' => 'Instagram',
        'tiktok_url'    => 'TikTok',
        'youtube_url'   => 'YouTube',
        'linkedin_url'  => 'LinkedIn',
    ];
    foreach ($fallbackSocialKeys as $key => $label) {
        if (!empty($allSettings[$key])) {
            $pushSocial($label, $allSettings[$key]);
        }
    }

    // 3. Código real de Cloudflare Turnstile
    $turnstileCode = trim((string) ($allSettings['turnstile_widget_code'] ?? $allSettings['turnstile_code'] ?? ''));
    if ($turnstileCode === '') {
        $siteKey = trim((string) ($allSettings['turnstile_site_key'] ?? ''))
            ?: trim((string) config('services.turnstile.site_key', ''))
            ?: trim((string) env('TURNSTILE_SITE_KEY', 'TU_SITE_KEY_AQUI'));
        $turnstileCode = '<div class="cf-turnstile my-3" data-sitekey="' . e($siteKey) . '"></div>';
    }

    // 4. Enlaces internos reales del tenant activo (defensivo y sin duplicados)
    $internalLinks = [];
    $seenLinkUrls  = [];
    $pushLink = function (string $group, string $label, string $url) use (&$internalLinks, &$seenLinkUrls) {
        $url = trim($url);
        if ($url === '') return;
        $key = strtolower($url);
        if (isset($seenLinkUrls[$key])) return;
        $seenLinkUrls[$key] = true;
        $internalLinks[] = [
            'group' => $group,
            'label' => trim($label),
            'url'   => $url,
        ];
    };

    $pushLink('Sistema', 'Inicio', '/');

    try {
        if (class_exists(\App\Models\Page::class) && \Illuminate\Support\Facades\Schema::hasTable('pages')) {
            $pQuery = \App\Models\Page::query()->select(['title', 'slug'])->limit(30);
            if (\Illuminate\Support\Facades\Schema::hasColumn('pages', 'is_published')) {
                $pQuery->where('is_published', true);
            }
            foreach ($pQuery->get() as $pg) {
                if (($pg->slug ?? '') === 'inicio') continue;
                $pushLink('Páginas', $pg->title, '/' . ltrim($pg->slug, '/'));
            }
        }
    } catch (\Throwable $e) {}

    $hasCatalog = false;
    try {
        if (class_exists(\App\Models\Product::class) && \Illuminate\Support\Facades\Schema::hasTable('products')) {
            $hasCatalog = true;
            $pushLink('Sistema', 'Catálogo Completo', '/catalogo');
            $pushLink('Sistema', 'Abrir Carrito / Pedido', '#carrito');

            if (class_exists(\App\Models\ProductCategory::class) && \Illuminate\Support\Facades\Schema::hasTable('product_categories')) {
                $cQuery = \App\Models\ProductCategory::query()->select(['name', 'slug'])->orderBy('sort_order')->limit(20);
                if (\Illuminate\Support\Facades\Schema::hasColumn('product_categories', 'is_active')) {
                    $cQuery->where('is_active', true);
                }
                foreach ($cQuery->get() as $cat) {
                    $pushLink('Categorías', $cat->name, '/catalogo/categoria/' . ltrim($cat->slug, '/'));
                }
            }

            $prQuery = \App\Models\Product::query()->select(['name', 'slug'])->latest()->limit(25);
            if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'is_active')) {
                $prQuery->where('is_active', true);
            }
            foreach ($prQuery->get() as $prod) {
                $pushLink('Productos', $prod->name, '/catalogo/' . ltrim($prod->slug, '/'));
            }
        }
    } catch (\Throwable $e) {}

    try {
        if (class_exists(\App\Models\Post::class) && \Illuminate\Support\Facades\Schema::hasTable('posts')) {
            $pushLink('Sistema', 'Blog / Artículos', '/blog');
            $poQuery = \App\Models\Post::query()->select(['title', 'slug'])->latest()->limit(15);
            if (\Illuminate\Support\Facades\Schema::hasColumn('posts', 'is_published')) {
                $poQuery->where('is_published', true);
            }
            foreach ($poQuery->get() as $po) {
                $pushLink('Blog', $po->title, '/blog/' . ltrim($po->slug, '/'));
            }
        }
    } catch (\Throwable $e) {}

    $promptConfigPayload = [
        'tenant_id'           => $activeTenantId,
        'site_name'           => $allSettings['site_name'] ?? config('app.name'),
        'site_description'    => $allSettings['site_description'] ?? '',
        'design_system'       => $designSystem,
        'theme_colors'        => $themeColors,
        'theme_font'          => $themeFont,
        'theme_heading_font'  => $themeHeadingFont,
        'contrast_rules_cms'  => $contrastRulesCms,
        'phones'              => $phonesList,
        'socials'             => $socialsList,
        'contact_email'       => trim($allSettings['contact_email'] ?? ''),
        'contact_address'     => trim($allSettings['contact_address'] ?? $allSettings['address'] ?? ''),
        'contact_schedule'    => trim($allSettings['business_hours'] ?? $allSettings['contact_schedule'] ?? ''),
        'contact_coverage'    => trim($allSettings['contact_coverage'] ?? ''),
        'contact_maps_url'    => trim($allSettings['google_maps_url'] ?? $allSettings['maps_url'] ?? ''),
        'legacy_contact_text' => $legacyContactText,
        'turnstile_code'      => $turnstileCode,
        'has_catalog'         => $hasCatalog,
        'internal_links'      => $internalLinks,
        'media_api_url'       => route('admin.media.api'),
    ];
?>

<?php if (! $__env->hasRenderedOnce('bac5f05b-d8b0-4d7d-9bb3-7189478745f8')): $__env->markAsRenderedOnce('bac5f05b-d8b0-4d7d-9bb3-7189478745f8'); ?>
<style>
    .pgm-backdrop {
        z-index: 110;
    }
    .pgm-submodal-backdrop {
        z-index: 120;
    }
    .pgm-swatch {
        width: 14px;
        height: 14px;
    }
    @media (min-width: 1024px) {
        .pgm-modal-shell {
            width: 100% !important;
            max-width: 92rem !important;
            height: 93dvh !important;
        }
        .pgm-body {
            display: grid !important;
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr) !important;
            grid-template-rows: minmax(0, 1fr) !important;
        }
        .pgm-left,
        .pgm-right {
            display: flex !important;
            flex-direction: column !important;
            min-width: 0 !important;
            min-height: 0 !important;
            width: 100% !important;
            height: 100% !important;
            overflow: hidden !important;
        }
        .pgm-dark-card {
            display: flex !important;
            flex-direction: column !important;
            flex: 1 1 0% !important;
            width: 100% !important;
            min-width: 0 !important;
            min-height: 0 !important;
            overflow: hidden !important;
        }
        .pgm-textarea {
            width: 100% !important;
            flex: 1 1 0% !important;
            min-height: 260px !important;
        }
    }
    @media (max-width: 1023px) {
        .pgm-modal-shell {
            height: 96dvh;
        }
        .pgm-textarea {
            width: 100%;
            min-height: 300px;
        }
    }
</style>
<?php endif; ?>

<div x-data="promptBuilderModal()"
     x-init="init()"
     @open-prompt-builder.window="openFromEvent($event.detail)"
     @keydown.escape.window="handleEscape()"
     class="inline-flex items-center gap-2">

    <?php if($showTrigger): ?>
        <button type="button" @click="open()"
                class="inline-flex items-center gap-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold px-3.5 sm:px-4 py-2 rounded-xl transition text-xs sm:text-sm shadow-sm whitespace-nowrap">
            <i class="fa-solid fa-wand-magic-sparkles text-amber-600"></i>
            <span><?php echo e($triggerLabel); ?></span>
        </button>
    <?php endif; ?>

    <?php if($showModuleTrigger): ?>
        <button type="button" @click="openFromEvent({ pageType: 'single_module' })"
                class="inline-flex items-center gap-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-bold px-3 sm:px-3.5 py-2 rounded-xl transition text-xs sm:text-sm shadow-sm whitespace-nowrap"
                title="Generar prompt adaptado para crear un solo módulo o sección">
            <i class="fa-solid fa-cube text-indigo-600"></i>
            <span>Prompt Módulo</span>
        </button>
    <?php endif; ?>

    <!-- Modal teletransportado al <body> -->
    <template x-teleport="body">
        <div x-show="isOpen" style="display: none;"
             @click.self="if(!mediaPickerOpen) isOpen = false"
             class="pgm-backdrop fixed inset-0 flex items-center justify-center bg-brandDark/80 backdrop-blur-sm p-2 sm:p-4 lg:p-5"
             x-transition>
            <div class="pgm-modal-shell bg-white rounded-2xl sm:rounded-3xl shadow-2xl w-full max-w-7xl flex flex-col overflow-hidden border border-gray-100">

                <!-- Encabezado del Modal -->
                <div class="px-4 py-3 sm:px-6 sm:py-3.5 bg-brandDark text-white flex flex-wrap items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="hidden sm:flex w-10 h-10 rounded-2xl bg-brandLight/20 text-brandLight items-center justify-center text-lg shrink-0">
                            <i class="fa-solid" :class="pageType === 'single_module' ? 'fa-cube' : (pageType === 'blog_post' ? 'fa-pen-nib' : 'fa-terminal')"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-black text-sm sm:text-base lg:text-lg tracking-wide truncate" x-text="modalHeading"></h3>
                                <span x-show="draftSavedAt" style="display: none;"
                                      class="hidden md:inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-200 text-[10px] font-semibold shrink-0">
                                    <i class="fa-solid fa-floppy-disk text-[9px]"></i> Borrador guardado
                                </span>
                            </div>
                            <p class="text-[11px] sm:text-xs text-purple-200/80 truncate">
                                Conectado a <strong class="text-white" x-text="cfg.site_name"></strong> · Paleta YIQ, Alpine plugins, enlaces reales, Catálogo, CRM/GTM y Turnstile.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <!-- Selector rápido Página completa vs 1 Solo Módulo -->
                        <div class="hidden sm:inline-flex bg-white/10 p-1 rounded-xl border border-white/15 shrink-0">
                            <button type="button" @click="switchToFullMode()"
                                    :class="pageType !== 'single_module' ? 'bg-brandLight text-slate-950 font-black' : 'text-purple-100 hover:text-white font-semibold'"
                                    class="px-2.5 py-1 rounded-lg text-[11px] whitespace-nowrap transition">
                                Página / Blog
                            </button>
                            <button type="button" @click="switchToSingleModuleMode()"
                                    :class="pageType === 'single_module' ? 'bg-amber-400 text-slate-950 font-black' : 'text-purple-100 hover:text-white font-semibold'"
                                    class="px-2.5 py-1 rounded-lg text-[11px] whitespace-nowrap transition">
                                1 Solo Módulo
                            </button>
                        </div>

                        <button type="button" @click="resetDraft()"
                                class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-purple-100 text-xs font-semibold whitespace-nowrap transition"
                                title="Limpiar campos del borrador">
                            <i class="fa-solid fa-rotate-left text-[11px]"></i> Limpiar
                        </button>
                        <button type="button" @click="isOpen = false"
                                class="text-purple-200 hover:text-white text-xl sm:text-2xl leading-none p-1.5"
                                title="Cerrar">
                            <i class="fa-solid fa-times"></i>
                        </button>
                    </div>
                </div>

                <!-- Switcher rápido en móvil (< sm) -->
                <div class="sm:hidden px-3 pt-2 bg-white border-b border-gray-100 flex items-center justify-between gap-2 shrink-0 pb-2">
                    <div class="grid grid-cols-2 gap-1 flex-1 bg-gray-100 p-0.5 rounded-lg">
                        <button type="button" @click="switchToFullMode()"
                                :class="pageType !== 'single_module' ? 'bg-white text-brandDark shadow-sm font-bold' : 'text-gray-500 font-semibold'"
                                class="py-1 rounded text-[11px] transition">
                            Página / Blog
                        </button>
                        <button type="button" @click="switchToSingleModuleMode()"
                                :class="pageType === 'single_module' ? 'bg-amber-400 text-slate-950 shadow-sm font-bold' : 'text-gray-500 font-semibold'"
                                class="py-1 rounded text-[11px] transition">
                            1 Solo Módulo
                        </button>
                    </div>
                    <button type="button" @click="resetDraft()" class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-600 text-[11px] font-bold shrink-0">
                        Limpiar
                    </button>
                </div>

                <!-- Barra de Pestañas para Móvil y Tablet (< lg) -->
                <div class="lg:hidden px-3 py-2 bg-white border-b border-gray-200 flex items-center justify-between gap-2 shrink-0">
                    <div class="grid grid-cols-2 gap-1.5 flex-1 bg-gray-100 p-1 rounded-xl">
                        <button type="button" @click="mobileTab = 'form'"
                                :class="mobileTab === 'form' ? 'bg-brandDark text-white shadow-sm' : 'text-gray-600'"
                                class="py-1.5 px-2.5 rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-sliders"></i> Configurar
                        </button>
                        <button type="button" @click="mobileTab = 'preview'"
                                :class="mobileTab === 'preview' ? 'bg-brandDark text-white shadow-sm' : 'text-gray-600'"
                                class="py-1.5 px-2.5 rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-code"></i> Ver Prompt
                        </button>
                    </div>
                    <button type="button" @click="copyPrompt()"
                            class="px-3 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition flex items-center gap-1.5 shrink-0 shadow-sm"
                            :class="copied ? 'bg-emerald-500 text-slate-950' : 'bg-brandLight text-brandDark'">
                        <i class="fas" :class="copied ? 'fa-check' : 'fa-copy'"></i>
                        <span x-text="copied ? 'Copiado' : 'Copiar'"></span>
                    </button>
                </div>

                <!-- Cuerpo en 2 columnas blindado con CSS grid 7fr / 5fr -->
                <div class="pgm-body flex-1 min-h-0 flex flex-col overflow-hidden bg-gray-50/60">

                    <!-- COLUMNA IZQUIERDA: Navegación por 4 pestañas -->
                    <div :class="mobileTab === 'form' ? 'flex' : 'hidden'"
                         @input="scheduleSave()"
                         @change="scheduleSave()"
                         class="pgm-left flex-1 flex-col min-h-0 overflow-hidden">

                        <!-- Selector de Pestañas de Configuración -->
                        <div class="px-3 sm:px-5 pt-3 pb-2 bg-white border-b border-gray-200/80 shrink-0 overflow-x-auto">
                            <div class="flex items-center gap-1.5 min-w-max">
                                <button type="button" @click="stepTab = 'proyecto'"
                                        :class="stepTab === 'proyecto' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2">
                                    <i class="fa-solid fa-compass-drafting"></i>
                                    <span x-text="pageType === 'single_module' ? '1. Módulo' : '1. Proyecto'"></span>
                                </button>

                                <button type="button" @click="stepTab = 'secciones'"
                                        :class="stepTab === 'secciones' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2">
                                    <i class="fa-solid fa-layer-group"></i>
                                    <span x-text="pageType === 'single_module' ? '2. Molde' : '2. Secciones'"></span>
                                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black"
                                          :class="stepTab === 'secciones' ? 'bg-white/20 text-white' : 'bg-white text-brandDark'"
                                          x-text="activeSectionsCount"></span>
                                </button>

                                <button type="button" @click="stepTab = 'contacto'"
                                        :class="stepTab === 'contacto' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2">
                                    <i class="fa-solid fa-address-book"></i>
                                    <span>3. Contacto & Enlaces</span>
                                    <span x-show="selectedLinks.length > 0"
                                          class="px-1.5 py-0.5 rounded-md text-[10px] font-black"
                                          :class="stepTab === 'contacto' ? 'bg-white/20 text-white' : 'bg-purple-100 text-brandDark'"
                                          x-text="selectedLinks.length"></span>
                                </button>

                                <button type="button" @click="stepTab = 'multimedia'"
                                        :class="stepTab === 'multimedia' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2">
                                    <i class="fa-solid fa-photo-film"></i>
                                    <span>4. Multimedia</span>
                                    <span x-show="(images.length + videos.length) > 0"
                                          class="px-1.5 py-0.5 rounded-md text-[10px] font-black"
                                          :class="stepTab === 'multimedia' ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-800'"
                                          x-text="images.length + videos.length"></span>
                                </button>
                            </div>
                        </div>

                        <!-- Contenido desplazable de la pestaña activa -->
                        <div class="flex-1 overflow-y-auto p-3 sm:p-5 space-y-4 min-h-0">

                            <!-- ==================== TAB 1: PROYECTO Y DISEÑO ==================== -->
                            <div x-show="stepTab === 'proyecto'" class="space-y-4">

                                <!-- Tipo, Título y Objetivo -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1.5">Qué vas a crear</label>
                                            <select x-model="pageType" @change="onPageTypeChange()"
                                                    class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm font-semibold text-brandDark focus:outline-none focus:border-brandLight">
                                                <optgroup label="Páginas Completas">
                                                    <option value="home">Página de Inicio (Home)</option>
                                                    <option value="landing">Landing Page de Venta / Ads</option>
                                                    <option value="service">Página Interior de Servicio</option>
                                                    <option value="pricing">Página de Planes / Precios</option>
                                                    <option value="catalog_promo">Vitrina / Landing de Catálogo</option>
                                                    <option value="about">Página Nosotros / Corporativa</option>
                                                    <option value="contact">Página de Contacto y Ubicación</option>
                                                </optgroup>
                                                <optgroup label="Piezas Específicas">
                                                    <option value="single_module">1 Solo Módulo / Sección Suelta</option>
                                                    <option value="blog_post">Artículo de Blog (SEO / prose)</option>
                                                    <option value="custom">Personalizado / Libre</option>
                                                </optgroup>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1.5"
                                                   x-text="pageType === 'single_module' ? 'Página donde se insertará (opcional)' : 'Título / Tema de esta página'"></label>
                                            <input type="text" x-model="pageTitle"
                                                   :placeholder="pageType === 'single_module' ? 'Ej. Inicio, Servicios, Nosotros...' : 'Ej. Inicio, Servicios de Marketing, Plan PyME...'"
                                                   class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brandLight">
                                        </div>
                                    </div>

                                    <!-- Opciones contextuales: 1 Solo Módulo -->
                                    <div x-show="pageType === 'single_module'" style="display: none;"
                                         class="p-4 rounded-xl bg-amber-50/70 border border-amber-200 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs font-black uppercase tracking-wider text-amber-900">
                                                <i class="fa-solid fa-cube mr-1"></i> Configuración de Módulo Único
                                            </span>
                                            <span class="text-[11px] text-amber-800">Genera una sola <code class="font-mono"><section></code> lista para pegar.</span>
                                        </div>

                                        <!-- Atajos rápidos de tipo de módulo -->
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" @click="pickSingleModuleTemplate('Hero principal de alto impacto', 'hero')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">Hero</button>
                                            <button type="button" @click="pickSingleModuleTemplate('Quiénes somos con historia, misión y valores', 'nosotros')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">Quiénes somos</button>
                                            <button type="button" @click="pickSingleModuleTemplate('Tabla comparativa de planes y precios', 'precios')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">Tabla de precios</button>
                                            <button type="button" @click="pickSingleModuleTemplate('Cuadrícula de servicios principales', 'servicios')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">Servicios</button>
                                            <button type="button" @click="pickSingleModuleTemplate('Comparativa: Nosotros vs. Lo tradicional', 'comparativa')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">Comparativa</button>
                                            <button type="button" @click="pickSingleModuleTemplate('Galería de fotos responsiva con lightbox', 'galeria_fotos')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">Galería Fotos</button>
                                            <button type="button" @click="pickSingleModuleTemplate('Galería de videos de YouTube', 'galeria_videos')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">Galería Videos</button>
                                            <button type="button" @click="pickSingleModuleTemplate('Comparador interactivo de Antes y Después', 'antes_despues')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">Antes / Después</button>
                                            <button type="button" @click="pickSingleModuleTemplate('Testimonios y reseñas de clientes', 'testimonios')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">Testimonios</button>
                                            <button type="button" @click="pickSingleModuleTemplate('Acordeón de Preguntas Frecuentes (FAQ)', 'faq')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">FAQ</button>
                                            <button type="button" @click="pickSingleModuleTemplate('Sección de contacto con formulario CRM + WhatsApp', 'contacto')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-amber-200 text-[11px] font-bold text-gray-700 hover:text-indigo-800 transition">Contacto CRM</button>
                                            <button type="button" @click="pickSingleModuleTemplate('', '')"
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-gray-100 border border-gray-300 text-[11px] font-bold text-gray-600 transition">Libre</button>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                            <div class="sm:col-span-7">
                                                <label class="block text-[11px] font-bold uppercase text-amber-900 mb-1">Qué módulo quieres generar *</label>
                                                <input type="text" x-model="singleModuleTopic"
                                                       placeholder="Ej. Comparativa de planes con switch mensual/anual"
                                                       class="w-full px-3 py-2 bg-white rounded-xl border border-amber-200 text-xs focus:outline-none focus:border-brandLight">
                                            </div>
                                            <div class="sm:col-span-5">
                                                <label class="block text-[11px] font-bold uppercase text-amber-900 mb-1">Tono de fondo (alternar visual)</label>
                                                <select x-model="moduleTone"
                                                        class="w-full px-3 py-2 bg-white rounded-xl border border-amber-200 text-xs font-semibold text-amber-950 focus:outline-none">
                                                    <option value="auto">Automático (alto contraste)</option>
                                                    <option value="light">Fondo Claro (bg-white / bg-brandBg)</option>
                                                    <option value="dark">Fondo Oscuro (bg-brandDark / slate-950)</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-amber-950 cursor-pointer">
                                                <input type="checkbox" x-model="singleModuleUseH1" class="rounded text-brandDark">
                                                Es el Hero principal de la página (usar <code class="font-mono"><h1></code>)
                                            </label>

                                            <div x-show="sections.some(s => s.id === 'servicios' && s.enabled)" style="display: none;"
                                                 class="flex items-center gap-1.5 text-[11px]">
                                                <span class="font-bold text-amber-900">ID form destino:</span>
                                                <input type="text" x-model="formConfig.formId" @input="formIdTouched = true"
                                                       class="w-40 px-2 py-1 bg-white rounded-lg border border-amber-300 font-mono text-[11px]">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Opciones contextuales: Artículo de Blog -->
                                    <div x-show="pageType === 'blog_post'" style="display: none;"
                                         class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-3">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-emerald-900 mb-1">Palabra clave SEO principal</label>
                                                <input type="text" x-model="seoKeyword"
                                                       placeholder="Ej. chatbot con IA para WhatsApp"
                                                       class="w-full px-3 py-2 bg-white rounded-xl border border-emerald-200 text-xs focus:outline-none focus:border-emerald-400">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-emerald-900 mb-1">Extensión estimada</label>
                                                <select x-model="blogLength"
                                                        class="w-full px-3 py-2 bg-white rounded-xl border border-emerald-200 text-xs font-semibold text-emerald-900 focus:outline-none">
                                                    <option value="corta">Corta (700–900 palabras)</option>
                                                    <option value="media">Media (1,000–1,400 palabras)</option>
                                                    <option value="guia">Guía completa (1,500–2,200 palabras)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="flex flex-wrap gap-3 text-xs text-emerald-900">
                                            <label class="inline-flex items-center gap-1.5 font-semibold cursor-pointer">
                                                <input type="checkbox" x-model="blogIncludeFaq" class="rounded text-emerald-600">
                                                Incluir FAQ (x-collapse + not-prose)
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 font-semibold cursor-pointer">
                                                <input type="checkbox" x-model="blogIncludeCta" class="rounded text-emerald-600">
                                                Incluir CTA final con not-prose
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Objetivo principal de conversión -->
                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1.5">Objetivo principal / Conversión esperada</label>
                                        <input type="text" x-model="pageGoal"
                                               placeholder="Ej. Que agenden una cita por WhatsApp, coticen en #contacto o agreguen productos a #carrito"
                                               class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brandLight">
                                    </div>
                                </div>

                                <!-- Paleta, Vista Previa de Colores y Estilo Visual -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1.5">Paleta de Colores</label>
                                            <div class="grid grid-cols-2 gap-2">
                                                <button type="button" @click="colorMode = 'cms'; scheduleSave()"
                                                        :class="colorMode === 'cms' ? 'bg-brandDark text-white border-brandDark' : 'bg-gray-50 text-gray-600 border-gray-200'"
                                                        class="py-2.5 px-2.5 rounded-xl border text-xs font-bold transition truncate">
                                                    Sistema CMS
                                                </button>
                                                <button type="button" @click="colorMode = 'custom'; scheduleSave()"
                                                        :class="colorMode === 'custom' ? 'bg-brandDark text-white border-brandDark' : 'bg-gray-50 text-gray-600 border-gray-200'"
                                                        class="py-2.5 px-2.5 rounded-xl border text-xs font-bold transition truncate">
                                                    Personalizada
                                                </button>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1.5">Estilo Visual / Dirección de Arte</label>
                                            <select x-model="visualMood"
                                                    class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-xs sm:text-sm font-semibold text-gray-700 focus:outline-none focus:border-brandLight">
                                                <option value="auto">Acorde al giro del negocio</option>
                                                <option value="corporativo">Corporativo y confiable</option>
                                                <option value="saas">Moderno / Tech SaaS (Bento + Glow)</option>
                                                <option value="editorial">Minimalista y editorial</option>
                                                <option value="premium_dark">Premium / Mayor peso en fondos oscuros</option>
                                                <option value="comercial">Vibrante / Oferta directa</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Muestras de color activas del CMS -->
                                    <div x-show="colorMode === 'cms'" class="p-3 bg-gray-50 rounded-xl border border-gray-200 flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <template x-for="(hex, token) in (cfg.theme_colors || {})" :key="token">
                                                <div class="inline-flex items-center gap-1.5 bg-white px-2.5 py-1 rounded-lg border border-gray-200 text-[11px]">
                                                    <span class="pgm-swatch rounded-full border border-black/15 shrink-0" :style="'background-color:' + hex"></span>
                                                    <span class="font-bold text-gray-700" x-text="token"></span>
                                                    <span class="font-mono text-gray-400" x-text="hex"></span>
                                                </div>
                                            </template>
                                        </div>
                                        <span class="text-[11px] font-semibold text-brandDark bg-purple-50 border border-brandLight/30 px-2.5 py-1 rounded-lg">
                                            <i class="fa-solid fa-font mr-1 text-[10px]"></i>
                                            <span x-text="cfg.theme_heading_font ? (cfg.theme_heading_font + ' / ' + (cfg.theme_font || 'Sans')) : (cfg.theme_font || 'Sans')"></span>
                                        </span>
                                    </div>

                                    <div x-show="colorMode === 'custom'" style="display: none;">
                                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Describe la paleta o colores HEX del proyecto</label>
                                        <input type="text" x-model="customPalette"
                                               placeholder="Ej. Paleta elegante en negro, dorado y blanco con contraste alto..."
                                               class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brandLight">
                                    </div>

                                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-600 cursor-pointer">
                                        <input type="checkbox" x-model="allowGlowEffect" class="rounded text-brandDark focus:ring-brandLight">
                                        Permitir clase <code class="px-1.5 py-0.5 bg-gray-100 rounded text-[11px] font-mono text-brandDark">glow-effect</code> en botones o tarjetas destacadas
                                    </label>
                                </div>

                                <!-- Datos comerciales del negocio -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-4">
                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Servicios Principales o Productos *</label>
                                        <input type="text" x-model="services"
                                               placeholder="Ej. Diseño web a medida, Tiendas en línea, Chatbot IA + CRM, Google Ads..."
                                               class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brandLight">
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Diferenciadores / Métricas reales</label>
                                            <input type="text" x-model="differentiators"
                                                   placeholder="Ej. +10 años, +150 proyectos, respuesta en <15 min"
                                                   class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brandLight">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Público Objetivo y Tono de Voz</label>
                                            <input type="text" x-model="audience"
                                                   placeholder="Ej. PyMEs y negocios locales; tono claro, directo y cercano"
                                                   class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brandLight">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">
                                            Planes / Precios / Oferta exacta (Opcional)
                                        </label>
                                        <textarea x-model="pricingDetails" rows="2"
                                                  placeholder="Ej. Plan Básico $2,500 MXN (1 página), Plan Pro $4,900 MXN (5 páginas + CRM), o promociones vigentes..."
                                                  class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-none focus:border-brandLight"></textarea>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">
                                            Instrucciones Adicionales / Texto Libre (Opcional)
                                        </label>
                                        <textarea x-model="freeText" rows="3"
                                                  placeholder="Textos exactos que quieras conservar, estructura especial, preguntas frecuentes reales, zonas de servicio..."
                                                  class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-xs sm:text-sm focus:outline-none focus:border-brandLight"></textarea>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">
                                            Restricciones / Qué EVITAR (Opcional)
                                        </label>
                                        <input type="text" x-model="restrictions"
                                               placeholder="Ej. No inventar precios, no mencionar testimonios falsos, no usar emojis excesivos"
                                               class="w-full px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== TAB 2: SECCIONES Y VARIANTES ==================== -->
                            <div x-show="stepTab === 'secciones'" style="display: none;" class="space-y-4">

                                <!-- Aviso si es 1 Solo Módulo -->
                                <div x-show="pageType === 'single_module'" style="display: none;"
                                     class="p-4 bg-amber-50 border border-amber-200 rounded-2xl text-xs text-amber-900 space-y-1">
                                    <div>
                                        <i class="fa-solid fa-cube mr-1.5"></i>
                                        Estás en modo <strong>1 Solo Módulo</strong>. Marca opcionalmente <strong>un molde de referencia</strong> abajo para detallar su estructura (o deja ninguno si prefieres describirlo libremente en la pestaña 1).
                                    </div>
                                    <div x-show="activeSectionsCount > 1" style="display: none;" class="text-rose-700 font-bold">
                                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                                        Tienes <span x-text="activeSectionsCount"></span> secciones marcadas; para un solo bloque conviene dejar únicamente 1 (o cambiar arriba a <strong>Página / Blog</strong>).
                                    </div>
                                </div>

                                <!-- Aviso si es blog -->
                                <div x-show="pageType === 'blog_post'" style="display: none;"
                                     class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-xs text-emerald-900">
                                    <i class="fa-solid fa-circle-info mr-1.5"></i>
                                    Estás en modo <strong>Artículo de Blog (SEO)</strong>. Las secciones marcadas abajo se integrarán como bloques complementarios envueltos en <code class="font-mono">not-prose</code> dentro del artículo (se omite <strong>Hero</strong>).
                                </div>

                                <!-- Presets rápidos (solo páginas completas) -->
                                <div x-show="pageType !== 'single_module' && pageType !== 'blog_post'"
                                     class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-sm space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label class="text-xs font-black uppercase tracking-wider text-brandDark">Presets Rápidos</label>
                                        <button type="button" @click="clearAllSections()"
                                                class="text-[11px] font-bold text-gray-500 hover:text-red-600 transition">
                                            Desmarcar todas
                                        </button>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" @click="applyPreset('home')" class="px-3 py-1.5 rounded-lg bg-purple-50 hover:bg-purple-100 text-brandDark border border-brandLight/40 text-[11px] font-bold transition">Inicio Completo</button>
                                        <button type="button" @click="applyPreset('landing')" class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-[11px] font-bold transition">Landing Ads</button>
                                        <button type="button" @click="applyPreset('service')" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 text-[11px] font-bold transition">Servicio</button>
                                        <button type="button" @click="applyPreset('pricing')" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold transition">Precios / Planes</button>
                                        <button type="button" @click="applyPreset('catalog_promo')" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold transition">Vitrina Catálogo</button>
                                        <button type="button" @click="applyPreset('about')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 text-[11px] font-bold transition">Nosotros</button>
                                        <button type="button" @click="applyPreset('contact')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 text-[11px] font-bold transition">Contacto</button>
                                    </div>
                                </div>

                                <!-- Variantes de Hero y Tarjetas -->
                                <div class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-sm grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Variante de Hero</label>
                                        <select x-model="heroVariant"
                                                class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs font-semibold text-gray-700 focus:outline-none focus:border-brandLight">
                                            <option value="split">Split 2 columnas (Texto + Imagen/Card)</option>
                                            <option value="centered">Centrado de alto impacto + Métricas</option>
                                            <option value="slider">Carrusel / Slider interactivo (Alpine.js)</option>
                                            <option value="media_bg">Imagen o video de fondo con overlay</option>
                                            <option value="compact">Compacto para página interior</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Estilo visual de Tarjetas / Servicios</label>
                                        <select x-model="cardsStyle"
                                                class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs font-semibold text-gray-700 focus:outline-none focus:border-brandLight">
                                            <option value="icons">Íconos FontAwesome 6</option>
                                            <option value="images">Fotografía superior en cada tarjeta</option>
                                            <option value="mixed">Fotografía + badge de ícono</option>
                                            <option value="circle_cta">Círculo centrado (ícono/foto) + botón</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Grupos de Secciones -->
                                <template x-for="grp in sectionGroups" :key="grp.key">
                                    <div class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-sm space-y-2.5">
                                        <div class="flex items-center justify-between">
                                            <h4 class="text-xs font-black uppercase tracking-wider text-brandDark flex items-center gap-2">
                                                <i class="fa-solid" :class="grp.icon + ' text-brandLight'"></i>
                                                <span x-text="grp.title"></span>
                                            </h4>
                                            <span class="text-[11px] text-gray-400" x-text="grp.subtitle"></span>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                            <template x-for="sec in sectionsByGroup(grp.key)" :key="sec.id">
                                                <label class="flex items-start gap-2 p-2.5 rounded-xl border cursor-pointer transition min-w-0"
                                                       :class="sec.enabled ? 'bg-purple-50/70 border-brandLight text-brandDark font-bold' : 'bg-gray-50 border-gray-200 text-gray-600 hover:border-gray-300'">
                                                    <input type="checkbox" x-model="sec.enabled" class="mt-0.5 rounded text-brandDark focus:ring-brandLight shrink-0">
                                                    <div class="min-w-0">
                                                        <span class="block truncate" x-text="sec.label"></span>
                                                        <span class="block text-[10px] font-normal text-gray-400 truncate" x-text="sec.hint"></span>
                                                    </div>
                                                </label>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- ==================== TAB 3: CONTACTO, ENLACES Y FORMULARIO ==================== -->
                            <div x-show="stepTab === 'contacto'" style="display: none;" class="space-y-4">

                                <!-- Teléfonos, Correo, Redes y Datos -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-2.5">
                                        <h4 class="text-xs font-black uppercase tracking-wider text-brandDark flex items-center gap-2">
                                            <i class="fa-solid fa-address-book text-brandLight"></i>
                                            Datos de Contacto y Redes
                                        </h4>
                                        <span class="text-[11px] text-gray-400">Normalización <code class="text-brandDark font-bold">tel:</code> / <code class="text-emerald-600 font-bold">wa.me</code></span>
                                    </div>

                                    <div class="space-y-2">
                                        <div x-show="phones.length === 0" class="text-xs text-gray-400 italic bg-gray-50 p-3 rounded-xl border border-dashed border-gray-200">
                                            No hay teléfonos en Configuración Global. Puedes agregar uno temporal abajo.
                                        </div>

                                        <template x-for="(ph, idx) in phones" :key="idx">
                                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                                        <span class="text-xs font-bold text-brandDark" x-text="ph.label"></span>
                                                        <span class="text-xs font-mono text-gray-700" x-text="ph.display"></span>
                                                    </div>
                                                    <div class="text-[10px] font-mono text-gray-500 flex flex-wrap gap-x-3 gap-y-0.5 mt-0.5 break-all">
                                                        <span x-show="ph.use_call" class="text-blue-700" x-text="ph.call_href"></span>
                                                        <span x-show="ph.use_wa" class="text-emerald-700" x-text="ph.wa_href"></span>
                                                    </div>
                                                </div>
                                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-bold cursor-pointer transition"
                                                           :class="ph.use_call ? 'bg-blue-50 border-blue-300 text-blue-800' : 'bg-white border-gray-200 text-gray-400'">
                                                        <input type="checkbox" x-model="ph.use_call" class="rounded text-blue-600 focus:ring-0">
                                                        <i class="fa-solid fa-phone text-[10px]"></i> Llamada
                                                    </label>
                                                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-bold cursor-pointer transition"
                                                           :class="ph.use_wa ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-white border-gray-200 text-gray-400'">
                                                        <input type="checkbox" x-model="ph.use_wa" class="rounded text-emerald-600 focus:ring-0">
                                                        <i class="fa-brands fa-whatsapp text-xs"></i> WhatsApp
                                                    </label>
                                                    <button type="button" @click="phones.splice(idx, 1)" class="text-red-400 hover:text-red-600 px-1" title="Quitar de este prompt">
                                                        <i class="fa-solid fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>

                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 pt-1">
                                            <input type="text" x-model="newPhoneLabel" placeholder="Etiqueta (ej. Ventas)"
                                                   @keydown.enter.prevent="addCustomPhone()"
                                                   class="sm:col-span-4 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                            <input type="text" x-model="newPhoneRaw" placeholder="Número (ej. +5215539796157)"
                                                   @keydown.enter.prevent="addCustomPhone()"
                                                   class="sm:col-span-5 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                            <button type="button" @click="addCustomPhone()"
                                                    class="sm:col-span-3 px-3 py-2 bg-gray-800 hover:bg-brandDark text-white rounded-xl text-xs font-bold transition">
                                                + Teléfono
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Correo -->
                                    <div class="pt-2 border-t border-gray-100">
                                        <label class="inline-flex items-center gap-2 text-[11px] font-bold uppercase text-gray-500 cursor-pointer mb-1.5">
                                            <input type="checkbox" x-model="includeEmail" class="rounded text-brandDark focus:ring-brandLight">
                                            Incluir Correo Electrónico Principal
                                        </label>
                                        <input type="email" x-model="contactEmail" :disabled="!includeEmail"
                                               placeholder="contacto@tudominio.com"
                                               :class="includeEmail ? 'bg-gray-50 text-gray-800' : 'bg-gray-100 text-gray-400'"
                                               class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                    </div>

                                    <!-- Redes -->
                                    <div class="pt-2 border-t border-gray-100 space-y-2">
                                        <label class="block text-[11px] font-bold uppercase text-gray-500">Redes Sociales Oficiales</label>
                                        <div class="flex flex-wrap gap-2" x-show="socials.length > 0">
                                            <template x-for="(soc, idx) in socials" :key="idx">
                                                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs cursor-pointer transition max-w-full"
                                                       :class="soc.selected ? 'bg-purple-50 border-brandLight text-brandDark font-bold' : 'bg-gray-50 border-gray-200 text-gray-500'">
                                                    <input type="checkbox" x-model="soc.selected" class="rounded text-brandDark focus:ring-brandLight">
                                                    <span class="truncate" x-text="soc.network"></span>
                                                    <button type="button" @click.prevent="socials.splice(idx, 1)" class="text-gray-400 hover:text-red-500 ml-1">
                                                        <i class="fa-solid fa-times text-[10px]"></i>
                                                    </button>
                                                </label>
                                            </template>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                                            <select x-model="newSocialNetwork" class="sm:col-span-4 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none">
                                                <option value="Facebook">Facebook</option>
                                                <option value="Instagram">Instagram</option>
                                                <option value="TikTok">TikTok</option>
                                                <option value="YouTube">YouTube</option>
                                                <option value="LinkedIn">LinkedIn</option>
                                                <option value="X / Twitter">X / Twitter</option>
                                                <option value="Google Business">Google Business</option>
                                            </select>
                                            <input type="url" x-model="newSocialUrl" placeholder="https://instagram.com/tuempresa"
                                                   @keydown.enter.prevent="addCustomSocial()"
                                                   class="sm:col-span-5 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                            <button type="button" @click="addCustomSocial()"
                                                    class="sm:col-span-3 px-3 py-2 bg-gray-800 hover:bg-brandDark text-white rounded-xl text-xs font-bold transition">
                                                + Red
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Otros datos -->
                                    <div class="pt-2 border-t border-gray-100 space-y-2.5">
                                        <label class="block text-[11px] font-bold uppercase text-gray-500">Otros Datos (Opcionales)</label>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <input type="text" x-model="otherContact.address" placeholder="Dirección física"
                                                   class="px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                            <input type="text" x-model="otherContact.schedule" placeholder="Horario (ej. Lun–Dom 24 h)"
                                                   class="px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                            <input type="text" x-model="otherContact.coverage" placeholder="Zona de cobertura"
                                                   class="px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                            <input type="url" x-model="otherContact.mapsUrl" placeholder="URL Google Maps"
                                                   class="px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        </div>
                                    </div>
                                </div>

                                <!-- Enlaces Internos Reales del CMS -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3" x-show="(cfg.internal_links || []).length > 0">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-2">
                                        <div>
                                            <h4 class="text-xs font-black uppercase tracking-wider text-brandDark flex items-center gap-2">
                                                <i class="fa-solid fa-link text-brandLight"></i>
                                                Enlaces Internos Reales del CMS
                                            </h4>
                                            <p class="text-[11px] text-gray-400">Marca las rutas reales (Páginas, Catálogo, Blog, <code class="font-mono text-emerald-700">#carrito</code>) que la IA debe enlazar.</p>
                                        </div>
                                        <input type="text" x-model="linkFilter" placeholder="Filtrar enlaces..."
                                               class="w-40 px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:border-brandLight">
                                    </div>

                                    <div class="max-h-48 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-1.5 pr-1">
                                        <template x-for="lnk in filteredInternalLinks" :key="lnk.url">
                                            <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-xs cursor-pointer transition min-w-0"
                                                   :class="isLinkSelected(lnk.url) ? 'bg-indigo-50 border-indigo-300 text-indigo-950 font-semibold' : 'bg-gray-50 border-gray-200 text-gray-600'">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <input type="checkbox" :checked="isLinkSelected(lnk.url)" @change="toggleLink(lnk)" class="rounded text-indigo-600 shrink-0">
                                                    <div class="min-w-0">
                                                        <span class="block truncate" x-text="lnk.label"></span>
                                                        <span class="block text-[10px] font-mono text-gray-400 truncate" x-text="lnk.url"></span>
                                                    </div>
                                                </div>
                                                <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-white text-gray-500 border border-gray-200 shrink-0" x-text="lnk.group"></span>
                                            </label>
                                        </template>
                                    </div>
                                </div>

                                <!-- Configuración del Formulario (#contacto) -->
                                <div x-show="hasContactSection && pageType !== 'blog_post'" style="display: none;"
                                     class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-2">
                                        <h4 class="text-xs font-black uppercase tracking-wider text-brandDark flex items-center gap-2">
                                            <i class="fa-solid fa-envelope-open-text text-brandLight"></i>
                                            Formulario CRM + WhatsApp + GTM
                                        </h4>
                                        <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-gray-600 cursor-pointer">
                                            <input type="checkbox" x-model="formConfig.includeTurnstile" class="rounded text-brandDark">
                                            Incluir Turnstile
                                        </label>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">ID Único del Formulario</label>
                                            <input type="text" x-model="formConfig.formId" @input="formIdTouched = true"
                                                   placeholder="form-contacto-inicio"
                                                   class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs font-mono focus:outline-none focus:border-brandLight">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Texto del Botón Enviar</label>
                                            <input type="text" x-model="formConfig.submitLabel"
                                                   placeholder="Enviar y cotizar por WhatsApp"
                                                   class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Evento GTM</label>
                                            <select x-model="formConfig.gtmEvent"
                                                    class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs font-mono text-gray-700 focus:outline-none focus:border-brandLight">
                                                <option value="cms_lead_submitted">cms_lead_submitted</option>
                                                <option value="cf7_submission">cf7_submission</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1.5">Campos (<code class="text-brandDark">name="..."</code>)</label>
                                        <div class="flex flex-wrap gap-2">
                                            <template x-for="field in formConfig.fields" :key="field.name">
                                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border text-xs cursor-pointer transition"
                                                       :class="field.enabled ? 'bg-emerald-50 border-emerald-300 text-emerald-900 font-bold' : 'bg-gray-50 border-gray-200 text-gray-500'">
                                                    <input type="checkbox" x-model="field.enabled" class="rounded text-emerald-600">
                                                    <span x-text="field.label"></span>
                                                </label>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Campos Extra (separados por coma)</label>
                                            <input type="text" x-model="formConfig.extraFields"
                                                   placeholder="Ej. tipo_evento, numero_invitados, presupuesto"
                                                   class="w-full px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        </div>
                                        <div class="flex items-end pb-1">
                                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-600 cursor-pointer">
                                                <input type="checkbox" x-model="formConfig.allowIntlPhone" class="rounded text-brandDark">
                                                Permitir teléfonos internacionales (sin máscara rígida)
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== TAB 4: MULTIMEDIA ==================== -->
                            <div x-show="stepTab === 'multimedia'" style="display: none;" class="space-y-4">

                                <!-- Imágenes -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-500">
                                                Imágenes para el Sitio (URLs reales)
                                            </label>
                                            <p class="text-[11px] text-gray-400">
                                                Elige de tu biblioteca o pega URLs; luego indica en qué sección va cada imagen y su orden.
                                            </p>
                                        </div>
                                        <button type="button" @click="openMediaPicker()"
                                                class="inline-flex items-center gap-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold px-3 py-1.5 rounded-lg transition shrink-0">
                                            <i class="fas fa-images"></i> Biblioteca
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                                        <input type="url" x-model="newImageUrl" placeholder="Pega URL de imagen (https://...)"
                                               @keydown.enter.prevent="addImage(newImageUrl, newImageNote)"
                                               class="sm:col-span-5 px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        <input type="text" x-model="newImageNote" placeholder="Ubicación (ej. Hero, Nosotros, Galería)"
                                               @keydown.enter.prevent="addImage(newImageUrl, newImageNote)"
                                               class="sm:col-span-4 px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        <button type="button" @click="addImage(newImageUrl, newImageNote)"
                                                class="sm:col-span-3 px-4 py-2 bg-brandDark hover:bg-brandLight hover:text-brandDark text-white rounded-xl text-xs font-bold transition">
                                            + Agregar
                                        </button>
                                    </div>

                                    <div class="space-y-2.5 pt-1" x-show="images.length > 0" style="display: none;">
                                        <template x-for="(img, idx) in images" :key="img._uid">
                                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 flex flex-col sm:flex-row sm:items-start gap-3">
                                                <div class="flex items-center justify-between sm:justify-start gap-2.5 shrink-0">
                                                    <div class="relative w-14 h-14 rounded-xl overflow-hidden bg-white border border-gray-200 shrink-0">
                                                        <img :src="img.url" alt="Vista previa" class="w-full h-full object-cover">
                                                        <span class="absolute bottom-0.5 left-0.5 px-1.5 py-0.5 rounded bg-brandDark/85 text-white text-[9px] font-bold leading-none"
                                                              x-text="'#' + (idx + 1)"></span>
                                                    </div>
                                                    <div class="flex sm:hidden items-center gap-1">
                                                        <button type="button" @click="moveItem(images, idx, -1)" :disabled="idx === 0" class="w-7 h-7 rounded bg-white border border-gray-200 text-gray-600 disabled:opacity-40"><i class="fa-solid fa-chevron-up text-[10px]"></i></button>
                                                        <button type="button" @click="moveItem(images, idx, 1)" :disabled="idx === images.length - 1" class="w-7 h-7 rounded bg-white border border-gray-200 text-gray-600 disabled:opacity-40"><i class="fa-solid fa-chevron-down text-[10px]"></i></button>
                                                        <button type="button" @click="removeImage(idx)" class="text-red-500 bg-red-50 px-2.5 py-1 rounded-lg text-[11px] font-bold"><i class="fas fa-trash-alt"></i></button>
                                                    </div>
                                                </div>

                                                <div class="flex-1 min-w-0 space-y-2">
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                        <div>
                                                            <label class="block text-[10px] font-bold uppercase text-gray-500 mb-0.5">Ubicación / Instrucción</label>
                                                            <input type="text" x-model="img.note"
                                                                   placeholder="Ej. Hero derecha, Tarjeta 1, Galería..."
                                                                   class="w-full px-3 py-1.5 bg-white rounded-lg border border-gray-200 text-xs text-brandDark font-medium focus:outline-none focus:border-brandLight">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[10px] font-bold uppercase text-gray-500 mb-0.5">URL</label>
                                                            <input type="url" x-model="img.url" placeholder="https://..."
                                                                   class="w-full px-3 py-1.5 bg-white rounded-lg border border-gray-200 text-xs font-mono text-gray-600 focus:outline-none focus:border-brandLight">
                                                        </div>
                                                    </div>
                                                    <div class="flex flex-wrap gap-1">
                                                        <template x-for="tag in ['Hero', 'Nosotros', 'Tarjeta', 'Galería', 'Antes/Después', 'Fondo CTA']" :key="tag">
                                                            <button type="button" @click="img.note = tag; scheduleSave()"
                                                                    class="px-2 py-0.5 rounded bg-white hover:bg-purple-50 border border-gray-200 hover:border-brandLight text-[10px] font-semibold text-gray-600 hover:text-brandDark transition"
                                                                    x-text="tag"></button>
                                                        </template>
                                                    </div>
                                                </div>

                                                <div class="hidden sm:flex flex-col items-center gap-1 shrink-0 pt-1">
                                                    <button type="button" @click="moveItem(images, idx, -1)" :disabled="idx === 0" class="w-7 h-7 rounded-lg bg-white border border-gray-200 hover:bg-gray-100 text-gray-500 disabled:opacity-30" title="Subir"><i class="fa-solid fa-chevron-up text-[10px]"></i></button>
                                                    <button type="button" @click="moveItem(images, idx, 1)" :disabled="idx === images.length - 1" class="w-7 h-7 rounded-lg bg-white border border-gray-200 hover:bg-gray-100 text-gray-500 disabled:opacity-30" title="Bajar"><i class="fa-solid fa-chevron-down text-[10px]"></i></button>
                                                    <button type="button" @click="removeImage(idx)" class="w-7 h-7 rounded-lg text-red-500 hover:bg-red-50 transition" title="Quitar"><i class="fas fa-trash-alt text-xs"></i></button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Videos YouTube -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-500">
                                            Videos de YouTube (Opcional)
                                        </label>
                                        <p class="text-[11px] text-gray-400">
                                            Soporta enlaces normales, <code class="font-mono">youtu.be</code>, <code class="font-mono">/shorts/</code> y <code class="font-mono">/embed/</code>. El prompt incluye automáticamente la URL embebible.
                                        </p>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                                        <input type="url" x-model="newVideoUrl" placeholder="https://www.youtube.com/watch?v=..."
                                               @keydown.enter.prevent="addVideo()"
                                               class="sm:col-span-5 px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        <input type="text" x-model="newVideoTitle" placeholder="Título o dónde colocarlo"
                                               @keydown.enter.prevent="addVideo()"
                                               class="sm:col-span-4 px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        <button type="button" @click="addVideo()"
                                                class="sm:col-span-3 px-4 py-2 bg-brandDark hover:bg-brandLight hover:text-brandDark text-white rounded-xl text-xs font-bold transition">
                                            + Agregar
                                        </button>
                                    </div>

                                    <div class="space-y-2.5 pt-1" x-show="videos.length > 0" style="display: none;">
                                        <template x-for="(vid, idx) in videos" :key="vid._uid">
                                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 flex flex-col sm:flex-row sm:items-start gap-3">
                                                <div class="flex items-center justify-between sm:justify-start gap-2.5 shrink-0">
                                                    <div class="w-16 h-11 rounded-lg overflow-hidden bg-red-50 border border-red-100 text-red-600 flex items-center justify-center shrink-0">
                                                        <template x-if="extractYouTubeId(vid.url)">
                                                            <img :src="'https://img.youtube.com/vi/' + extractYouTubeId(vid.url) + '/mqdefault.jpg'" alt="Video" class="w-full h-full object-cover">
                                                        </template>
                                                        <template x-if="!extractYouTubeId(vid.url)">
                                                            <i class="fab fa-youtube text-lg"></i>
                                                        </template>
                                                    </div>
                                                    <button type="button" @click="removeVideo(idx)" class="sm:hidden text-red-500 bg-red-50 px-2.5 py-1 rounded-lg text-[11px] font-bold"><i class="fas fa-trash-alt"></i></button>
                                                </div>

                                                <div class="flex-1 min-w-0 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-[10px] font-bold uppercase text-gray-500 mb-0.5">Título / Ubicación</label>
                                                        <input type="text" x-model="vid.title" placeholder="Ej. Video presentación en Nosotros..."
                                                               class="w-full px-3 py-1.5 bg-white rounded-lg border border-gray-200 text-xs text-brandDark font-medium focus:outline-none focus:border-brandLight">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[10px] font-bold uppercase text-gray-500 mb-0.5">URL YouTube</label>
                                                        <input type="url" x-model="vid.url" placeholder="https://www.youtube.com/watch?v=..."
                                                               class="w-full px-3 py-1.5 bg-white rounded-lg border border-gray-200 text-xs font-mono text-gray-600 focus:outline-none focus:border-brandLight">
                                                    </div>
                                                    <div class="sm:col-span-2 text-[10px] font-mono text-emerald-700" x-show="extractYouTubeId(vid.url)">
                                                        Embed detectado: <span x-text="'https://www.youtube.com/embed/' + extractYouTubeId(vid.url)"></span>
                                                    </div>
                                                </div>

                                                <button type="button" @click="removeVideo(idx)" class="hidden sm:flex items-center justify-center w-8 h-8 rounded-lg text-red-500 hover:bg-red-50 shrink-0 sm:mt-3" title="Quitar video">
                                                    <i class="fas fa-trash-alt text-xs"></i>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pie de navegación rápido entre pestañas -->
                        <div class="px-4 py-2.5 bg-white border-t border-gray-200/80 flex items-center justify-between gap-2 shrink-0">
                            <button type="button" @click="prevStep()" :disabled="stepTab === 'proyecto'"
                                    class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold disabled:opacity-40 transition">
                                <i class="fa-solid fa-arrow-left mr-1"></i> Anterior
                            </button>
                            <div class="text-[11px] text-gray-400 font-semibold hidden sm:block"
                                 x-text="activeSectionsCount + ' secciones · ' + (images.length + videos.length) + ' recursos · ' + selectedLinks.length + ' enlaces'"></div>
                            <button type="button" @click="nextStep()" :disabled="stepTab === 'multimedia'"
                                    class="px-3 py-1.5 rounded-lg bg-brandDark hover:bg-brandLight hover:text-brandDark text-white text-xs font-bold disabled:opacity-40 transition">
                                Siguiente <i class="fa-solid fa-arrow-right ml-1"></i>
                            </button>
                        </div>
                    </div>

                    <!-- COLUMNA DERECHA: Resultado listo para copiar -->
                    <div :class="mobileTab === 'preview' ? 'flex' : 'hidden'"
                         class="pgm-right flex-1 flex-col p-3 sm:p-5 lg:border-l border-gray-200/80 min-h-0 overflow-hidden">
                        <div class="pgm-dark-card bg-slate-950 text-slate-100 rounded-2xl p-4 sm:p-5 flex flex-col flex-1 min-h-0 border border-slate-800 shadow-lg space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-800 shrink-0">
                                <div class="min-w-0">
                                    <span class="block text-xs font-bold uppercase tracking-wider text-brandLight whitespace-nowrap">
                                        Prompt Listo para Copiar
                                    </span>
                                    <span class="text-[10px] font-mono text-slate-400 whitespace-nowrap" x-text="promptStats"></span>
                                </div>
                                <button type="button" @click="copyPrompt()"
                                        class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider whitespace-nowrap transition flex items-center gap-2 shadow shrink-0"
                                        :class="copied ? 'bg-emerald-500 text-slate-950' : 'bg-brandLight hover:bg-white text-brandDark'">
                                    <i class="fas" :class="copied ? 'fa-check' : 'fa-copy'"></i>
                                    <span x-text="copied ? '¡Copiado!' : 'Copiar Prompt'"></span>
                                </button>
                            </div>

                            <textarea readonly :value="assembledPrompt"
                                      class="pgm-textarea w-full flex-1 bg-slate-900/90 text-slate-200 font-mono text-xs leading-relaxed p-3.5 sm:p-4 rounded-xl border border-slate-800 focus:outline-none resize-none"></textarea>

                            <p class="text-[11px] text-slate-400 leading-relaxed shrink-0"
                               x-text="pageType === 'single_module'
                                   ? 'Pégalo en tu IA favorita, copia la <section> resultante y agrégala en tu editor o en un bloque HTML manual.'
                                   : 'Pégalo en tu IA favorita, copia el código HTML devuelto y pégalo directamente en el editor de esta página o entrada.'"></p>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Sub-Modal: Selector rápido de imágenes -->
            <div x-show="mediaPickerOpen" style="display: none;"
                 @click.self.stop="mediaPickerOpen = false"
                 class="pgm-submodal-backdrop fixed inset-0 flex items-center justify-center bg-black/75 p-2 sm:p-4">
                <div @click.stop
                     class="bg-white rounded-2xl sm:rounded-3xl shadow-2xl w-full max-w-4xl h-[86dvh] sm:h-[78dvh] flex flex-col overflow-hidden">
                    <div class="px-4 py-3 sm:px-6 sm:py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-2 bg-gray-50 shrink-0">
                        <div>
                            <h4 class="font-bold text-brandDark uppercase tracking-wider text-xs sm:text-sm flex items-center gap-2">
                                <i class="fas fa-images"></i> Biblioteca de Medios
                            </h4>
                            <p class="text-[11px] text-gray-500">Marca las imágenes que necesites; al dar Listo podrás indicar dónde va cada una.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="mediaSearch" placeholder="Buscar imagen..."
                                   class="w-36 sm:w-48 px-3 py-1.5 bg-white border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brandLight">
                            <button type="button" @click.stop="mediaPickerOpen = false"
                                    class="bg-brandDark hover:bg-brandLight hover:text-brandDark text-white px-4 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                                Listo (<span x-text="images.length"></span>)
                            </button>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto p-3 sm:p-6 bg-gray-50/50">
                        <div x-show="loadingMedia" class="text-center py-12 text-gray-400">
                            <i class="fas fa-spinner fa-spin text-3xl mb-2"></i>
                            <p class="text-xs">Cargando biblioteca...</p>
                        </div>

                        <div x-show="!loadingMedia && filteredMediaList.length === 0" class="text-center py-12 text-gray-400">
                            <i class="far fa-folder-open text-3xl mb-2"></i>
                            <p class="text-xs">No se encontraron imágenes.</p>
                        </div>

                        <div x-show="!loadingMedia && filteredMediaList.length > 0"
                             class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                            <template x-for="item in filteredMediaList" :key="item.url">
                                <div @click.stop="toggleMediaImage(item.url)"
                                     :class="images.some(i => (i.url || '').trim() === item.url) ? 'ring-4 ring-brandLight border-brandDark' : 'border-gray-200'"
                                     class="cursor-pointer bg-white rounded-xl border overflow-hidden hover:shadow-md transition relative">
                                    <div class="aspect-square bg-gray-100 relative">
                                        <img :src="item.url" class="w-full h-full object-cover">
                                        <div x-show="images.some(i => (i.url || '').trim() === item.url)"
                                             class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-brandDark text-white text-xs flex items-center justify-center shadow">
                                            <i class="fas fa-check"></i>
                                        </div>
                                    </div>
                                    <p class="p-1.5 text-[10px] text-gray-600 truncate text-center font-semibold" x-text="item.name"></p>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

<script type="application/json" id="cms-prompt-config"><?php echo json_encode($promptConfigPayload, 15, 512) ?></script>

<?php if (! $__env->hasRenderedOnce('219faa0e-564f-47f9-9ecf-c6a758af5b45')): $__env->markAsRenderedOnce('219faa0e-564f-47f9-9ecf-c6a758af5b45'); ?>

<script>
function promptBuilderModal() {
    const STEP_ORDER = ['proyecto', 'secciones', 'contacto', 'multimedia'];

    return {
        isOpen: false,
        mobileTab: 'form',
        stepTab: 'proyecto',
        copied: false,
        mediaPickerOpen: false,
        loadingMedia: false,
        mediaList: [],
        mediaSearch: '',
        draftSavedAt: null,
        _saveTimer: null,

        cfg: {},
        pageType: 'home',
        prevFullPageType: 'home',
        prevFullSectionIds: ['hero', 'servicios', 'proceso', 'testimonios', 'faq', 'contacto'],
        pageTitle: '',
        pageGoal: '',

        // Opciones para 1 Solo Módulo
        singleModuleTopic: '',
        moduleTone: 'auto',
        singleModuleUseH1: false,

        // Opciones para Blog SEO
        seoKeyword: '',
        blogLength: 'media',
        blogIncludeFaq: true,
        blogIncludeCta: true,

        // Diseño y Marca
        colorMode: 'cms',
        customPalette: '',
        visualMood: 'auto',
        allowGlowEffect: true,
        heroVariant: 'split',
        cardsStyle: 'icons',

        // Datos del Negocio
        services: '',
        differentiators: '',
        audience: '',
        pricingDetails: '',
        freeText: '',
        restrictions: '',

        // Contacto y redes (siempre cargan frescos de Configuración Global)
        phones: [],
        newPhoneLabel: '',
        newPhoneRaw: '',
        includeEmail: false,
        contactEmail: '',
        socials: [],
        newSocialNetwork: 'Instagram',
        newSocialUrl: '',
        otherContact: {
            address: '',
            schedule: '',
            coverage: '',
            mapsUrl: ''
        },

        // Enlaces internos seleccionados del CMS
        linkFilter: '',
        selectedLinks: [],

        // Formulario (#contacto)
        formIdTouched: false,
        formConfig: {
            formId: 'form-contacto-inicio',
            submitLabel: 'Enviar y cotizar por WhatsApp',
            gtmEvent: 'cms_lead_submitted',
            includeTurnstile: true,
            allowIntlPhone: true,
            extraFields: '',
            fields: [
                { name: 'nombre',       label: 'Nombre *',           type: 'text',     required: true,  enabled: true },
                { name: 'telefono',     label: 'Teléfono/WA *',      type: 'tel',      required: true,  enabled: true },
                { name: 'email',        label: 'Correo',             type: 'email',    required: false, enabled: true },
                { name: 'servicio',     label: 'Servicio',           type: 'select',   required: false, enabled: true },
                { name: 'fecha_evento', label: 'Fecha',              type: 'date',     required: false, enabled: false },
                { name: 'ubicacion',    label: 'Ciudad / Zona',      type: 'text',     required: false, enabled: false },
                { name: 'empresa',      label: 'Empresa',            type: 'text',     required: false, enabled: false },
                { name: 'mensaje',      label: 'Mensaje / Detalles', type: 'textarea', required: false, enabled: true }
            ]
        },

        // Multimedia
        newImageUrl: '',
        newImageNote: '',
        images: [],
        newVideoUrl: '',
        newVideoTitle: '',
        videos: [],

        sectionGroups: [
            { key: 'esenciales', title: 'Esenciales',              icon: 'fa-cube',          subtitle: 'Estructura base' },
            { key: 'conversion', title: 'Conversión y Ventas',     icon: 'fa-bullseye',      subtitle: 'Precios, CRM y catálogos' },
            { key: 'confianza',  title: 'Confianza y Autoridad',   icon: 'fa-shield-halved', subtitle: 'Prueba social y FAQ' },
            { key: 'multimedia', title: 'Multimedia y Especiales', icon: 'fa-images',        subtitle: 'Galerías, carta y sedes' }
        ],

        sections: [
            // Esenciales
            { id: 'hero',            group: 'esenciales', label: 'Hero + Métricas',         hint: 'Cabecera principal',      enabled: true },
            { id: 'servicios',       group: 'esenciales', label: 'Servicios / Tarjetas',    hint: 'Grid hacia #contacto',    enabled: true },
            { id: 'proceso',         group: 'esenciales', label: 'Proceso 01–04',           hint: 'Pasos de trabajo',        enabled: true },
            { id: 'diferenciadores', group: 'esenciales', label: 'Diferenciadores',         hint: 'Por qué elegirnos',       enabled: false },
            { id: 'nosotros',        group: 'esenciales', label: 'Quiénes Somos / Misión',  hint: 'Identidad y valores',     enabled: false },

            // Conversión
            { id: 'precios',         group: 'conversion', label: 'Tablas de Precios',       hint: 'Planes + switch opcional',enabled: false },
            { id: 'comparativa',     group: 'conversion', label: 'Comparativa',             hint: 'Nosotros vs tradicional', enabled: false },
            { id: 'catalogo_vitrina',group: 'conversion', label: 'Vitrina Catálogo',        hint: 'Enlaza /catalogo/#carrito',enabled: false },
            { id: 'cotizador',       group: 'conversion', label: 'Cotizador Interactivo',   hint: 'Cálculo estimado Alpine', enabled: false },
            { id: 'quiz',            group: 'conversion', label: 'Quiz / Embudo Guiado',    hint: '2–3 pasos interactivos',  enabled: false },
            { id: 'banner_urgencia', group: 'conversion', label: 'Banner Urgencia',         hint: 'Oferta + contador',       enabled: false },
            { id: 'cta_cierre',      group: 'conversion', label: 'Franja CTA Cierre',       hint: 'Llamado final',           enabled: false },
            { id: 'contacto',        group: 'conversion', label: 'Contacto + CRM / WA',     hint: 'Formulario + canales',    enabled: true },

            // Confianza
            { id: 'logos',           group: 'confianza',  label: 'Cintillo de Logos',       hint: 'Clientes o alianzas',     enabled: false },
            { id: 'testimonios',     group: 'confianza',  label: 'Testimonios',             hint: 'Prueba social',           enabled: true },
            { id: 'equipo',          group: 'confianza',  label: 'Equipo / Especialistas',  hint: 'Perfiles y credenciales', enabled: false },
            { id: 'linea_tiempo',    group: 'confianza',  label: 'Línea del Tiempo',        hint: 'Historia de la marca',    enabled: false },
            { id: 'faq',             group: 'confianza',  label: 'FAQ Acordeón',            hint: 'Usa x-collapse',          enabled: true },

            // Multimedia y Especiales
            { id: 'galeria_fotos',   group: 'multimedia', label: 'Galería de Fotos',        hint: 'Grid / lightbox x-trap',  enabled: false },
            { id: 'antes_despues',   group: 'multimedia', label: 'Antes y Después',         hint: 'Comparador deslizable',   enabled: false },
            { id: 'galeria_videos',  group: 'multimedia', label: 'Galería Videos YT',       hint: 'Embeds responsivos',      enabled: false },
            { id: 'menu_carta',      group: 'multimedia', label: 'Carta / Menú',            hint: 'Pestañas con precios',    enabled: false },
            { id: 'eventos',         group: 'multimedia', label: 'Cartelera de Eventos',    hint: 'Fechas y reserva',        enabled: false },
            { id: 'sucursales',      group: 'multimedia', label: 'Sucursales / Horarios',   hint: 'Selector por zona',       enabled: false },
            { id: 'descargables',    group: 'multimedia', label: 'Descargables / PDFs',     hint: 'Fichas o catálogos',      enabled: false }
        ],

        get modalHeading() {
            if (this.pageType === 'single_module') return 'Generador de Prompt por Módulo (1 Sección)';
            if (this.pageType === 'blog_post') return 'Generador de Prompt para Blog (SEO)';
            return 'Generador Inteligente de Prompts';
        },

        get draftStorageKey() {
            return 'cms_prompt_builder_draft_t' + (this.cfg.tenant_id || 1);
        },

        init() {
            try {
                this.cfg = JSON.parse(document.getElementById('cms-prompt-config').textContent || '{}');
            } catch (e) {
                this.cfg = {};
            }

            // Cargar datos vivos desde Configuración Global
            this.phones = Array.isArray(this.cfg.phones) ? this.cfg.phones.map(p => ({ ...p })) : [];
            this.socials = Array.isArray(this.cfg.socials) ? this.cfg.socials.map(s => ({ ...s })) : [];
            this.contactEmail = this.cfg.contact_email || '';
            this.includeEmail = this.contactEmail !== '';
            this.otherContact = {
                address: this.cfg.contact_address || '',
                schedule: this.cfg.contact_schedule || '',
                coverage: this.cfg.contact_coverage || '',
                mapsUrl: this.cfg.contact_maps_url || ''
            };

            this.loadDraft();
        },

        hydrateTitleFromEditor() {
            if (!this.pageTitle.trim()) {
                const titleInput = document.querySelector('input[name="title"]');
                if (titleInput && titleInput.value.trim()) {
                    this.pageTitle = titleInput.value.trim();
                }
            }
        },

        open() {
            this.hydrateTitleFromEditor();
            this.mobileTab = 'form';
            this.isOpen = true;
        },

        openFromEvent(detail) {
            const d = detail || {};
            this.hydrateTitleFromEditor();

            if (d.pageType === 'single_module') {
                this.switchToSingleModuleMode(
                    typeof d.topic === 'string' ? d.topic : '',
                    typeof d.tone === 'string' ? d.tone : '',
                    typeof d.sectionId === 'string' ? d.sectionId : ''
                );
            } else if (typeof d.pageType === 'string' && d.pageType !== '') {
                this.pageType = d.pageType;
                this.onPageTypeChange();
            }

            if (typeof d.title === 'string' && d.title.trim()) {
                this.pageTitle = d.title.trim();
            }
            if (typeof d.stepTab === 'string' && STEP_ORDER.includes(d.stepTab)) {
                this.stepTab = d.stepTab;
            }
            this.mobileTab = 'form';
            this.isOpen = true;
        },

        handleEscape() {
            if (!this.isOpen) return;
            if (this.mediaPickerOpen) {
                this.mediaPickerOpen = false;
            } else {
                this.isOpen = false;
            }
        },

        nextStep() {
            const idx = STEP_ORDER.indexOf(this.stepTab);
            if (idx > -1 && idx < STEP_ORDER.length - 1) this.stepTab = STEP_ORDER[idx + 1];
        },

        prevStep() {
            const idx = STEP_ORDER.indexOf(this.stepTab);
            if (idx > 0) this.stepTab = STEP_ORDER[idx - 1];
        },

        switchToSingleModuleMode(customTopic = '', customTone = '', customSectionId = '') {
            if (this.pageType !== 'single_module') {
                this.prevFullPageType = this.pageType;
                this.prevFullSectionIds = this.sections.filter(s => s.enabled).map(s => s.id);
            }
            this.pageType = 'single_module';
            this.sections.forEach(s => { s.enabled = false; });

            if (customTopic) this.singleModuleTopic = customTopic;
            if (customTone && ['auto', 'light', 'dark'].includes(customTone)) {
                this.moduleTone = customTone;
            }
            if (customSectionId) {
                const found = this.sections.find(s => s.id === customSectionId);
                if (found) found.enabled = true;
                this.singleModuleUseH1 = (customSectionId === 'hero');
            }

            this.syncDefaultFormId();
            this.stepTab = 'proyecto';
            this.scheduleSave();
        },

        switchToFullMode() {
            if (this.pageType !== 'single_module') return;
            this.pageType = (this.prevFullPageType && this.prevFullPageType !== 'single_module')
                ? this.prevFullPageType
                : 'home';

            if (Array.isArray(this.prevFullSectionIds) && this.prevFullSectionIds.length > 0) {
                this.sections.forEach(s => { s.enabled = this.prevFullSectionIds.includes(s.id); });
            } else {
                this.applyPreset(this.pageType === 'blog_post' ? 'home' : this.pageType);
            }

            this.syncDefaultFormId();
            this.scheduleSave();
        },

        pickSingleModuleTemplate(topicLabel, sectionId) {
            this.singleModuleTopic = topicLabel;
            this.sections.forEach(s => { s.enabled = Boolean(sectionId && s.id === sectionId); });
            this.singleModuleUseH1 = (sectionId === 'hero');
            this.scheduleSave();
        },

        sectionsByGroup(groupKey) {
            return this.sections.filter(s => s.group === groupKey);
        },

        get activeSectionsCount() {
            return this.sections.filter(s => s.enabled).length;
        },

        get hasContactSection() {
            return this.sections.some(s => s.id === 'contacto' && s.enabled);
        },

        get filteredMediaList() {
            const q = (this.mediaSearch || '').trim().toLowerCase();
            if (!q) return this.mediaList;
            return this.mediaList.filter(i =>
                (i.name || '').toLowerCase().includes(q) || (i.url || '').toLowerCase().includes(q)
            );
        },

        get filteredInternalLinks() {
            const all = Array.isArray(this.cfg.internal_links) ? this.cfg.internal_links : [];
            const q = (this.linkFilter || '').trim().toLowerCase();
            if (!q) return all;
            return all.filter(l =>
                (l.label || '').toLowerCase().includes(q) ||
                (l.url || '').toLowerCase().includes(q) ||
                (l.group || '').toLowerCase().includes(q)
            );
        },

        isLinkSelected(url) {
            return this.selectedLinks.some(l => l.url === url);
        },

        toggleLink(lnk) {
            const idx = this.selectedLinks.findIndex(l => l.url === lnk.url);
            if (idx > -1) {
                this.selectedLinks.splice(idx, 1);
            } else {
                this.selectedLinks.push({ label: lnk.label, url: lnk.url, group: lnk.group });
            }
            this.scheduleSave();
        },

        makeUid(prefix) {
            return prefix + '_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
        },

        moveItem(list, idx, delta) {
            const target = idx + delta;
            if (target < 0 || target >= list.length) return;
            const temp = list[idx];
            list.splice(idx, 1);
            list.splice(target, 0, temp);
            this.scheduleSave();
        },

        onPageTypeChange() {
            this.syncDefaultFormId();
            const presetTypes = ['home', 'landing', 'service', 'pricing', 'catalog_promo', 'about', 'contact'];
            if (presetTypes.includes(this.pageType)) {
                this.prevFullPageType = this.pageType;
                this.applyPreset(this.pageType);
            } else if (this.pageType === 'single_module') {
                this.sections.forEach(s => { s.enabled = false; });
                this.singleModuleUseH1 = false;
            } else if (this.pageType === 'blog_post') {
                this.prevFullPageType = 'blog_post';
                this.sections.forEach(s => { s.enabled = false; });
                if (this.blogIncludeFaq) {
                    const f = this.sections.find(s => s.id === 'faq');
                    if (f) f.enabled = true;
                }
            } else {
                this.prevFullPageType = this.pageType;
            }
            this.scheduleSave();
        },

        syncDefaultFormId() {
            if (this.formIdTouched) return;
            const map = {
                home: 'form-contacto-inicio',
                landing: 'form-cotizacion-landing',
                service: 'form-solicitud-servicio',
                pricing: 'form-planes-precios',
                catalog_promo: 'form-cotizacion-catalogo',
                about: 'form-contacto-nosotros',
                contact: 'form-contacto-principal',
                single_module: 'form-contacto-inicio'
            };
            this.formConfig.formId = map[this.pageType] || 'form-contacto-web';
        },

        applyPreset(preset) {
            const map = {
                home:          ['hero', 'servicios', 'proceso', 'testimonios', 'faq', 'contacto'],
                landing:       ['hero', 'diferenciadores', 'servicios', 'precios', 'testimonios', 'faq', 'contacto'],
                service:       ['hero', 'servicios', 'proceso', 'comparativa', 'faq', 'contacto'],
                pricing:       ['hero', 'precios', 'comparativa', 'faq', 'contacto'],
                catalog_promo: ['hero', 'catalogo_vitrina', 'diferenciadores', 'testimonios', 'faq', 'contacto'],
                about:         ['hero', 'nosotros', 'linea_tiempo', 'equipo', 'logos', 'cta_cierre', 'contacto'],
                contact:       ['hero', 'sucursales', 'contacto', 'faq']
            };
            const list = map[preset] || [];
            this.sections.forEach(s => { s.enabled = list.includes(s.id); });
            this.prevFullSectionIds = [...list];
            if (preset === 'service' || preset === 'about' || preset === 'contact') {
                this.heroVariant = 'compact';
            } else {
                this.heroVariant = 'split';
            }
            this.scheduleSave();
        },

        clearAllSections() {
            this.sections.forEach(s => { s.enabled = false; });
            this.scheduleSave();
        },

        extractYouTubeId(url) {
            const clean = (url || '').trim();
            if (!clean) return '';
            const match = clean.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
            return match ? match[1] : '';
        },

        normalizePhoneJs(raw) {
            const cleanedRaw = (raw || '').trim();
            const digits = cleanedRaw.replace(/\D+/g, '');
            if (!digits) return null;

            let mx10 = null;
            if (digits.length === 13 && digits.startsWith('521')) {
                mx10 = digits.slice(3);
            } else if (digits.length === 12 && digits.startsWith('52')) {
                mx10 = digits.slice(2);
            } else if (digits.length === 10) {
                mx10 = digits;
            }

            if (mx10) {
                const isTwoDigitArea = ['55', '33', '81'].includes(mx10.slice(0, 2));
                const display = isTwoDigitArea
                    ? `${mx10.slice(0, 2)} ${mx10.slice(2, 6)} ${mx10.slice(6, 10)}`
                    : `${mx10.slice(0, 3)} ${mx10.slice(3, 6)} ${mx10.slice(6, 10)}`;

                return {
                    raw: cleanedRaw,
                    display,
                    call_digits: mx10,
                    call_href: `tel:${mx10}`,
                    wa_digits: `521${mx10}`,
                    wa_href: `https://wa.me/521${mx10}`
                };
            }

            return {
                raw: cleanedRaw,
                display: cleanedRaw,
                call_digits: digits,
                call_href: `tel:+${digits}`,
                wa_digits: digits,
                wa_href: `https://wa.me/${digits}`
            };
        },

        addCustomPhone() {
            const norm = this.normalizePhoneJs(this.newPhoneRaw);
            if (!norm) return;
            this.phones.push({
                label: (this.newPhoneLabel || '').trim() || 'Contacto',
                ...norm,
                use_call: true,
                use_wa: true
            });
            this.newPhoneLabel = '';
            this.newPhoneRaw = '';
        },

        addCustomSocial() {
            const cleanUrl = (this.newSocialUrl || '').trim();
            if (!cleanUrl) return;
            this.socials.push({
                network: this.newSocialNetwork || 'Red Social',
                url: cleanUrl,
                selected: true
            });
            this.newSocialUrl = '';
        },

        async openMediaPicker() {
            this.mediaPickerOpen = true;
            if (this.mediaList.length === 0 && this.cfg.media_api_url) {
                this.loadingMedia = true;
                try {
                    const res = await fetch(this.cfg.media_api_url);
                    const data = await res.json();
                    this.mediaList = Array.isArray(data) ? data.filter(i => i.is_image) : [];
                } catch (e) {
                    console.error('Error cargando biblioteca:', e);
                }
                this.loadingMedia = false;
            }
        },

        toggleMediaImage(url) {
            const idx = this.images.findIndex(i => (i.url || '').trim() === url);
            if (idx > -1) {
                this.images.splice(idx, 1);
                this.scheduleSave();
            } else {
                this.addImage(url, '');
            }
        },

        addImage(url, note) {
            const clean = (url || '').trim();
            if (!clean) return;
            if (!this.images.some(i => (i.url || '').trim() === clean)) {
                this.images.push({
                    _uid: this.makeUid('img'),
                    url: clean,
                    note: (note || '').trim()
                });
            }
            this.newImageUrl = '';
            this.newImageNote = '';
            if (this.images.length >= 3 && this.pageType !== 'blog_post' && this.pageType !== 'single_module') {
                const sec = this.sections.find(s => s.id === 'galeria_fotos');
                if (sec) sec.enabled = true;
            }
            this.scheduleSave();
        },

        removeImage(idx) {
            this.images.splice(idx, 1);
            this.scheduleSave();
        },

        addVideo() {
            const clean = (this.newVideoUrl || '').trim();
            if (!clean) return;
            this.videos.push({
                _uid: this.makeUid('vid'),
                url: clean,
                title: (this.newVideoTitle || '').trim()
            });
            this.newVideoUrl = '';
            this.newVideoTitle = '';
            if (this.pageType !== 'blog_post' && this.pageType !== 'single_module') {
                const sec = this.sections.find(s => s.id === 'galeria_videos');
                if (sec) sec.enabled = true;
            }
            this.scheduleSave();
        },

        removeVideo(idx) {
            this.videos.splice(idx, 1);
            this.scheduleSave();
        },

        scheduleSave() {
            if (this.pageType !== 'single_module') {
                this.prevFullPageType = this.pageType;
                this.prevFullSectionIds = this.sections.filter(s => s.enabled).map(s => s.id);
            }
            clearTimeout(this._saveTimer);
            this._saveTimer = setTimeout(() => this.saveDraft(), 400);
        },

        saveDraft() {
            try {
                const payload = {
                    pageType: this.pageType,
                    prevFullPageType: this.prevFullPageType,
                    prevFullSectionIds: this.prevFullSectionIds,
                    pageTitle: this.pageTitle,
                    pageGoal: this.pageGoal,
                    singleModuleTopic: this.singleModuleTopic,
                    moduleTone: this.moduleTone,
                    singleModuleUseH1: this.singleModuleUseH1,
                    seoKeyword: this.seoKeyword,
                    blogLength: this.blogLength,
                    blogIncludeFaq: this.blogIncludeFaq,
                    blogIncludeCta: this.blogIncludeCta,
                    colorMode: this.colorMode,
                    customPalette: this.customPalette,
                    visualMood: this.visualMood,
                    allowGlowEffect: this.allowGlowEffect,
                    heroVariant: this.heroVariant,
                    cardsStyle: this.cardsStyle,
                    services: this.services,
                    differentiators: this.differentiators,
                    audience: this.audience,
                    pricingDetails: this.pricingDetails,
                    freeText: this.freeText,
                    restrictions: this.restrictions,
                    selectedLinks: this.selectedLinks,
                    formIdTouched: this.formIdTouched,
                    formConfig: {
                        formId: this.formConfig.formId,
                        submitLabel: this.formConfig.submitLabel,
                        gtmEvent: this.formConfig.gtmEvent,
                        includeTurnstile: this.formConfig.includeTurnstile,
                        allowIntlPhone: this.formConfig.allowIntlPhone,
                        extraFields: this.formConfig.extraFields,
                        enabledFields: this.formConfig.fields.filter(f => f.enabled).map(f => f.name)
                    },
                    enabledSectionIds: this.sections.filter(s => s.enabled).map(s => s.id),
                    images: this.images,
                    videos: this.videos
                };
                localStorage.setItem(this.draftStorageKey, JSON.stringify(payload));
                this.draftSavedAt = Date.now();
            } catch (e) {}
        },

        loadDraft() {
            try {
                const raw = localStorage.getItem(this.draftStorageKey);
                if (!raw) return;
                const d = JSON.parse(raw);
                if (!d || typeof d !== 'object') return;

                if (d.pageType) this.pageType = d.pageType;
                if (d.prevFullPageType) this.prevFullPageType = d.prevFullPageType;
                if (Array.isArray(d.prevFullSectionIds)) this.prevFullSectionIds = d.prevFullSectionIds;
                if (typeof d.pageTitle === 'string') this.pageTitle = d.pageTitle;
                if (typeof d.pageGoal === 'string') this.pageGoal = d.pageGoal;
                if (typeof d.singleModuleTopic === 'string') this.singleModuleTopic = d.singleModuleTopic;
                if (d.moduleTone) this.moduleTone = d.moduleTone;
                if (typeof d.singleModuleUseH1 === 'boolean') this.singleModuleUseH1 = d.singleModuleUseH1;
                if (typeof d.seoKeyword === 'string') this.seoKeyword = d.seoKeyword;
                if (d.blogLength) this.blogLength = d.blogLength;
                if (typeof d.blogIncludeFaq === 'boolean') this.blogIncludeFaq = d.blogIncludeFaq;
                if (typeof d.blogIncludeCta === 'boolean') this.blogIncludeCta = d.blogIncludeCta;
                if (d.colorMode) this.colorMode = d.colorMode;
                if (typeof d.customPalette === 'string') this.customPalette = d.customPalette;
                if (d.visualMood) this.visualMood = d.visualMood;
                if (typeof d.allowGlowEffect === 'boolean') this.allowGlowEffect = d.allowGlowEffect;
                if (d.heroVariant) this.heroVariant = d.heroVariant;
                if (d.cardsStyle) this.cardsStyle = d.cardsStyle;
                if (typeof d.services === 'string') this.services = d.services;
                if (typeof d.differentiators === 'string') this.differentiators = d.differentiators;
                if (typeof d.audience === 'string') this.audience = d.audience;
                if (typeof d.pricingDetails === 'string') this.pricingDetails = d.pricingDetails;
                if (typeof d.freeText === 'string') this.freeText = d.freeText;
                if (typeof d.restrictions === 'string') this.restrictions = d.restrictions;
                if (Array.isArray(d.selectedLinks)) this.selectedLinks = d.selectedLinks;
                if (typeof d.formIdTouched === 'boolean') this.formIdTouched = d.formIdTouched;

                if (d.formConfig) {
                    if (d.formConfig.formId) this.formConfig.formId = d.formConfig.formId;
                    if (d.formConfig.submitLabel) this.formConfig.submitLabel = d.formConfig.submitLabel;
                    if (d.formConfig.gtmEvent) this.formConfig.gtmEvent = d.formConfig.gtmEvent;
                    if (typeof d.formConfig.includeTurnstile === 'boolean') this.formConfig.includeTurnstile = d.formConfig.includeTurnstile;
                    if (typeof d.formConfig.allowIntlPhone === 'boolean') this.formConfig.allowIntlPhone = d.formConfig.allowIntlPhone;
                    if (typeof d.formConfig.extraFields === 'string') this.formConfig.extraFields = d.formConfig.extraFields;
                    if (Array.isArray(d.formConfig.enabledFields)) {
                        this.formConfig.fields.forEach(f => { f.enabled = d.formConfig.enabledFields.includes(f.name); });
                    }
                }

                if (Array.isArray(d.enabledSectionIds)) {
                    this.sections.forEach(s => { s.enabled = d.enabledSectionIds.includes(s.id); });
                }
                if (Array.isArray(d.images)) this.images = d.images;
                if (Array.isArray(d.videos)) this.videos = d.videos;
                this.draftSavedAt = Date.now();
            } catch (e) {}
        },

        resetDraft() {
            if (!confirm('¿Limpiar los campos del borrador? (Tus datos de Configuración Global se conservan intactos).')) return;
            try { localStorage.removeItem(this.draftStorageKey); } catch (e) {}

            this.pageType = 'home';
            this.prevFullPageType = 'home';
            this.pageTitle = '';
            this.pageGoal = '';
            this.singleModuleTopic = '';
            this.moduleTone = 'auto';
            this.singleModuleUseH1 = false;
            this.seoKeyword = '';
            this.blogLength = 'media';
            this.blogIncludeFaq = true;
            this.blogIncludeCta = true;
            this.colorMode = 'cms';
            this.customPalette = '';
            this.visualMood = 'auto';
            this.allowGlowEffect = true;
            this.heroVariant = 'split';
            this.cardsStyle = 'icons';
            this.services = '';
            this.differentiators = '';
            this.audience = '';
            this.pricingDetails = '';
            this.freeText = '';
            this.restrictions = '';
            this.selectedLinks = [];
            this.images = [];
            this.videos = [];
            this.formIdTouched = false;
            this.formConfig.formId = 'form-contacto-inicio';
            this.formConfig.submitLabel = 'Enviar y cotizar por WhatsApp';
            this.formConfig.gtmEvent = 'cms_lead_submitted';
            this.formConfig.includeTurnstile = true;
            this.formConfig.allowIntlPhone = true;
            this.formConfig.extraFields = '';
            const defaultFormFields = ['nombre', 'telefono', 'email', 'servicio', 'mensaje'];
            this.formConfig.fields.forEach(f => { f.enabled = defaultFormFields.includes(f.name); });
            this.applyPreset('home');
            this.draftSavedAt = null;
        },

        get safeFormId() {
            return (this.formConfig.formId || 'form-contacto-web').trim().replace(/[^a-zA-Z0-9_-]/g, '-');
        },

        buildContactBlock() {
            const lines = [];

            const callPhones = this.phones.filter(p => p.use_call);
            if (callPhones.length > 0) {
                lines.push('Números para botones de LLAMADA DIRECTA (usa exactamente el formato tel: indicado):');
                callPhones.forEach(p => {
                    lines.push(`- ${p.label}: Texto visible "${p.display}" -> href="${p.call_href}"`);
                });
            }

            const waPhones = this.phones.filter(p => p.use_wa);
            if (waPhones.length > 0) {
                lines.push('Números para botones de WHATSAPP DIRECTO fuera del formulario (usa target="_blank" rel="noopener noreferrer"):');
                waPhones.forEach(p => {
                    lines.push(`- ${p.label}: Texto visible "${p.display}" -> href="${p.wa_href}"`);
                });
            }

            if (this.includeEmail && this.contactEmail.trim()) {
                const mail = this.contactEmail.trim();
                lines.push(`Correo electrónico principal: ${mail} -> href="mailto:${mail}"`);
            }

            const activeSocials = this.socials.filter(s => s.selected && s.url.trim());
            if (activeSocials.length > 0) {
                lines.push('Redes sociales oficiales:');
                activeSocials.forEach(s => {
                    lines.push(`- ${s.network}: ${s.url.trim()}`);
                });
            }

            const extras = [];
            if (this.otherContact.address.trim())  extras.push(`- Dirección: ${this.otherContact.address.trim()}`);
            if (this.otherContact.schedule.trim()) extras.push(`- Horario de atención: ${this.otherContact.schedule.trim()}`);
            if (this.otherContact.coverage.trim()) extras.push(`- Zona de cobertura: ${this.otherContact.coverage.trim()}`);
            if (this.otherContact.mapsUrl.trim())  extras.push(`- Google Maps: ${this.otherContact.mapsUrl.trim()}`);

            if (extras.length > 0) {
                lines.push('Otros datos de contacto:');
                lines.push(...extras);
            }

            if (this.cfg.legacy_contact_text && lines.length === 0) {
                lines.push(this.cfg.legacy_contact_text);
            }

            if (lines.length === 0) return '';

            return `\nDIRECTORIO DE CONTACTO Y REDES DEL SITIO (Respeta EXACTAMENTE estos números, enlaces tel:/wa.me y redes; NO inventes otros):\n${lines.join('\n')}\n`;
        },

        buildInternalLinksBlock() {
            if (!Array.isArray(this.selectedLinks) || this.selectedLinks.length === 0) return '';
            const lines = this.selectedLinks.map(l => `- ${l.label} (${l.group}): href="${l.url}"`);
            const hasCart = this.selectedLinks.some(l => l.url === '#carrito');
            const cartNote = hasCart
                ? '\n  (Nota: para abrir el drawer del carrito de cotización del catálogo usa exactamente href="#carrito"; el layout global lo detecta automáticamente.)'
                : '';
            return `\nENLACES INTERNOS REALES DEL CMS (Usa EXACTAMENTE estas rutas relativas; NO inventes URLs ni dejes "#"):\n${lines.join('\n')}${cartNote}\n`;
        },

        buildFormRulesBlock() {
            if (!this.hasContactSection || this.pageType === 'blog_post') return '';

            const formId = this.safeFormId;
            const submitLabel = (this.formConfig.submitLabel || 'Enviar y cotizar por WhatsApp').trim();
            const gtmEvent = (this.formConfig.gtmEvent || 'cms_lead_submitted').trim();
            const turnstileTag = this.cfg.turnstile_code || '<div class="cf-turnstile my-3" data-sitekey="TU_SITE_KEY_AQUI"></div>';

            const activeFields = this.formConfig.fields
                .filter(f => f.enabled)
                .map(f => `name="${f.name}" (${f.type}${f.required ? ', required' : ''})`);

            if (this.formConfig.extraFields.trim()) {
                this.formConfig.extraFields
                    .split(',')
                    .map(s => s.trim().toLowerCase().replace(/\s+/g, '_'))
                    .filter(Boolean)
                    .forEach(extra => activeFields.push(`name="${extra}" (text)`));
            }

            const turnstileRule = this.formConfig.includeTurnstile
                ? `5. Incluye el widget de Cloudflare Turnstile justo antes del botón de envío:\n   ${turnstileTag}`
                : `5. No incluyas widget de Cloudflare Turnstile en este formulario.`;

            const maskWarning = this.formConfig.allowIntlPhone
                ? ' (NO pongas máscara fija de 10 dígitos en name="telefono" para permitir prefijos internacionales como +52...)'
                : '';

            return `
REGLAS OBLIGATORIAS PARA EL FORMULARIO (#contacto):
El CMS cuenta con un motor global en Alpine.js que captura el formulario, lo guarda en el CRM, dispara el evento de conversión \`${gtmEvent}\` a Google Tag Manager / Google Ads (con Conversiones Avanzadas) y abre WhatsApp automáticamente. Para que todo funcione sin fallas, el <form> DEBE cumplir exactamente con esto:
1. La etiqueta <form> debe incluir un ID único y el manejador global:
   <form id="${formId}" @submit.prevent="sendWhatsAppMessage($event)" class="space-y-4">
2. Debe incluir como primer elemento el campo Honeypot anti-spam oculto:
   <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
3. Incluye exactamente estos campos usando el atributo \`name\` en minúsculas/guiones bajos (el CMS lee FormData dinámicamente y usa \`telefono\` y \`email\` para CRM y Conversiones Avanzadas)${maskWarning}:
   ${activeFields.join(', ')}
4. PROHIBIDO poner enlaces wa.me o lógica manual de envío dentro del <form>; el script global del CMS gestiona CRM, GTM y la apertura de WhatsApp.
${turnstileRule}
6. El botón de envío debe ser \`type="submit"\`, incluir \`:disabled="isSubmitting"\` para evitar envíos duplicados y mostrar el texto "${submitLabel}" (cambiando visualmente mientras \`isSubmitting\` es true).
`;
        },

        buildContrastBlock() {
            if (this.colorMode === 'cms' && this.cfg.contrast_rules_cms) {
                return `\nREGLAS ESTRICTAS DE CONTRASTE Y LEGIBILIDAD (OBLIGATORIO — NUNCA VIOLAR):\n${this.cfg.contrast_rules_cms}\n`;
            }

            return `\nREGLAS ESTRICTAS DE CONTRASTE Y LEGIBILIDAD (OBLIGATORIO — NUNCA VIOLAR):
1. PROHIBIDO poner texto oscuro sobre fondo oscuro (NUNCA combines fondos oscuros con text-gray-900, text-slate-900 o text-black). Sobre fondos oscuros usa SIEMPRE títulos en text-white y párrafos en text-slate-300 o text-white/80.
2. PROHIBIDO poner texto claro sobre fondo claro (NUNCA combines bg-white o bg-slate-50 con text-white o text-slate-200). Sobre fondos claros usa títulos en text-slate-900 y párrafos en text-slate-600 o text-slate-700.
3. En botones, badges, tarjetas y encabezados H1/H2/H3 declara SIEMPRE explícitamente el color de texto con ratio de contraste mínimo 4.5:1 (WCAG AA) respecto a su fondo directo.\n`;
        },

        buildMediaBlocks() {
            let imagesBlock = '';
            const validImages = this.images.filter(i => (i.url || '').trim() !== '');
            if (validImages.length > 0) {
                const items = validImages.map((i, idx) => {
                    const cleanUrl = i.url.trim();
                    const cleanNote = (i.note || '').trim();
                    return `${idx + 1}. ${cleanUrl}${cleanNote ? ' (Ubicación / Instrucción: ' + cleanNote + ')' : ''}`;
                }).join('\n');
                imagesBlock = `\nIMÁGENES REALES DISPONIBLES (Usa estas URLs exactas en etiquetas <img> con object-cover respetando el orden y ubicación indicada; incluye alt descriptivo; NO inventes URLs externas):\n${items}\n`;
            }

            let videosBlock = '';
            const validVideos = this.videos.filter(v => (v.url || '').trim() !== '');
            if (validVideos.length > 0) {
                const items = validVideos.map((v, idx) => {
                    const cleanUrl = v.url.trim();
                    const cleanTitle = (v.title || '').trim();
                    const ytId = this.extractYouTubeId(cleanUrl);
                    const embedHint = ytId ? ` -> iframe src="https://www.youtube.com/embed/${ytId}"` : '';
                    return `${idx + 1}. ${cleanUrl}${embedHint}${cleanTitle ? ' (Título / Ubicación: ' + cleanTitle + ')' : ''}`;
                }).join('\n');
                videosBlock = `\nVIDEOS REALES PARA INCRUSTAR (Usa las URLs /embed/ indicadas dentro de contenedores aspect-video rounded-2xl overflow-hidden con loading="lazy" y allowfullscreen):\n${items}\n`;
            }

            return { imagesBlock, videosBlock };
        },

        get assembledPrompt() {
            const siteName = (this.cfg.site_name || '[NOMBRE DE LA EMPRESA]').trim();
            const rawDesc = (this.cfg.site_description || '[GIRO O PROPUESTA DE VALOR]').trim().replace(/\.+$/, '');
            const cleanTitle = this.pageTitle.trim();

            const moodMap = {
                auto: 'Acorde al giro del negocio y de nivel de agencia UI/UX.',
                corporativo: 'Corporativo, sobrio, confiable y con jerarquía limpia.',
                saas: 'Moderno y tecnológico (Bento grids, badges sutiles, contraste nítido).',
                editorial: 'Minimalista, editorial, mucho aire visual y tipografía expresiva.',
                premium_dark: 'Elegante y de alto impacto con predominio de secciones oscuras.',
                comercial: 'Vibrante, enérgico y enfocado en conversión directa.'
            };

            let paletteText = '';
            if (this.colorMode === 'cms' && this.cfg.design_system) {
                const headingNote = this.cfg.theme_heading_font
                    ? `\n- Tipografías activas: encabezados H1–H6 / .font-heading usan "${this.cfg.theme_heading_font}" automáticamente; contenido usa "${this.cfg.theme_font || 'Sans'}" (añade \`font-sans\` en algún h4–h6 pequeño si quieres conservar la fuente de lectura).`
                    : '';
                paletteText = `- Sistema de diseño configurado en el sitio (USA ESTAS CLASES DE TAILWIND Y TIPOGRAFÍA — solo referencia del tema activo; NO copies las etiquetas <link>, <script> ni <style> en tu salida):\n${this.cfg.design_system}${headingNote}`;
            } else if (this.colorMode === 'custom' && this.customPalette.trim()) {
                paletteText = `- Paleta de colores: ${this.customPalette.trim()}`;
            } else {
                paletteText = `- Paleta de colores: Usa colores de alto contraste alternando secciones claras y oscuras.`;
            }

            const contrastBlock = this.buildContrastBlock();
            const contactBlock = this.buildContactBlock();
            const internalLinksBlock = this.buildInternalLinksBlock();
            const { imagesBlock, videosBlock } = this.buildMediaBlocks();

            const goalLine = this.pageGoal.trim() ? `\n- Objetivo principal de conversión: ${this.pageGoal.trim()}` : '';
            const pricingLine = this.pricingDetails.trim() ? `\n- Planes, precios u oferta vigente:\n${this.pricingDetails.trim()}` : '';
            const freeBlock = this.freeText.trim() ? `\nINFORMACIÓN E INSTRUCCIONES ADICIONALES:\n${this.freeText.trim()}\n` : '';
            const restrictBlock = this.restrictions.trim() ? `\nRESTRICCIONES ADICIONALES (EVITAR):\n${this.restrictions.trim()}\n` : '';
            const glowNote = this.allowGlowEffect ? '\n- Puedes usar la clase CSS `glow-effect` (ya definida en el layout) en botones CTA o tarjetas destacadas.' : '';

            const maskRule = this.formConfig.allowIntlPhone
                ? 'x-mask (@alpinejs/mask): formatear códigos postales o montos. Evita aplicar una máscara fija de 10 dígitos al campo name="telefono" si el sitio recibe números internacionales o con prefijo (+52...).'
                : 'x-mask (@alpinejs/mask): formatear teléfonos locales (99 9999 9999), códigos postales o montos en formularios.';

            // MODO ARTÍCULO DE BLOG SEO
            if (this.pageType === 'blog_post') {
                const lengthMap = {
                    corta: '700 a 900 palabras',
                    media: '1,000 a 1,400 palabras',
                    guia: '1,500 a 2,200 palabras'
                };
                const faqNote = this.blogIncludeFaq
                    ? '- Incluye al final una sección de Preguntas Frecuentes (FAQ) usando `not-prose`, Alpine.js (`x-data`), `x-collapse` y `style="display: none;"` en paneles cerrados.'
                    : '';
                const ctaNote = this.blogIncludeCta
                    ? '- Cierra con un banner de Llamado a la Acción (CTA) envuelto en `class="not-prose ..."` para que los estilos `prose` no sobrescriban colores de títulos ni botones.'
                    : '';

                const blogSectionNotes = {
                    comparativa: 'Incluye una comparativa clara en tabla o tarjetas con `not-prose`.',
                    precios: 'Incluye una tabla/tarjetas de precios con `not-prose`.',
                    galeria_fotos: 'Incluye una galería fotográfica responsiva con `not-prose` usando las imágenes indicadas.',
                    galeria_videos: 'Incluye un bloque responsivo de videos de YouTube con `not-prose` usando los enlaces `/embed/`.',
                    antes_despues: 'Incluye un bloque comparador Antes y Después en Alpine.js con `not-prose`.',
                    cta_cierre: 'Incluye una franja CTA de cierre con `not-prose`.',
                    faq: 'Incluye al final Preguntas Frecuentes (FAQ) en acordeón Alpine.js (`x-collapse`, `style="display: none;"`, `not-prose`).',
                    catalogo_vitrina: 'Incluye un bloque editorial enlazando a `/catalogo` o `#carrito` con `not-prose`.'
                };
                const pickedBlogSections = this.sections
                    .filter(s => s.enabled && s.id !== 'hero' && !(s.id === 'faq' && this.blogIncludeFaq) && !(s.id === 'cta_cierre' && this.blogIncludeCta))
                    .map(s => `- ${blogSectionNotes[s.id] || s.label + (s.hint ? ' (' + s.hint + ')' : '') + ' envuelto en `not-prose`.'}`)
                    .join('\n');
                const blogExtraBlock = pickedBlogSections
                    ? `\nBLOQUES COMPLEMENTARIOS SOLICITADOS (envueltos en \`not-prose\`):\n${pickedBlogSections}\n`
                    : '';

                return `Actúa como un Redactor SEO Senior y Estratega de Contenido para ${siteName}, dedicado a ${rawDesc}.
Escribe el contenido completo en HTML limpio para la entrada de blog${cleanTitle ? ` titulada "${cleanTitle}"` : ''}.

DATOS DEL ARTÍCULO:
${paletteText}
- Palabra clave SEO principal: ${this.seoKeyword.trim() || '[Definir palabra clave objetivo]'}
- Extensión aproximada: ${lengthMap[this.blogLength] || lengthMap.media}
- Público objetivo y tono: ${this.audience.trim() || 'Profesional, claro, escaneable y orientado a resolver la intención de búsqueda'}
- Servicios / Oferta relacionada: ${this.services.trim() || rawDesc}${goalLine}${pricingLine}
${contrastBlock}${contactBlock}${internalLinksBlock}${imagesBlock}${videosBlock}${freeBlock}${restrictBlock}${blogExtraBlock}
REGLAS TÉCNICAS ESTRICTAS PARA BLOG (RENDERIZADO DENTRO DE TAILWIND TYPOGRAPHY \`prose\`):
1. NO incluyas \`<h1>\` (el layout ya imprime el título como H1), \`<!DOCTYPE>\`, \`<html>\`, \`<head>\`, \`<body>\`, \`<header>\`, \`<nav>\`, \`<footer>\`, \`<link>\`, \`<script>\`, \`<style>\` ni sintaxis Blade.
2. Usa etiquetas semánticas limpias: \`<h2>\`, \`<h3>\`, \`<p>\`, \`<ul>\`, \`<ol>\`, \`<li>\`, \`<strong>\`, \`<blockquote>\` y tablas cuando aporten valor.
3. En cualquier recuadro destacado, tarjeta, tabla de precios, acordeón FAQ o banner CTA agrega SIEMPRE la clase \`not-prose\` al contenedor principal para evitar que \`prose\` sobrescriba los colores y subrayados.
4. Plugins de Alpine.js YA cargados en el núcleo (NO agregues \`<script>\` CDN): puedes usar \`x-collapse\`, \`x-intersect.once\` y \`style="display: none;"\` en paneles ocultos.${glowNote}
${faqNote}
${ctaNote}

Al final, fuera del bloque HTML, sugiere:
- **Meta Title** (máx. 60 caracteres)
- **Excerpt / Meta Description** (máx. 155 caracteres)

Entrega primero el código HTML dentro de un único bloque de código.`;
            }

            // DESCRIPCIONES DE SECCIONES
            const formId = this.safeFormId;
            const heroDescMap = {
                split: 'Hero Split en 2 columnas (propuesta de valor + CTAs a la izquierda; imagen, tarjeta destacada o métricas a la derecha)',
                centered: 'Hero centrado de alto impacto con badge superior, H1 grande, subtítulo, 2 botones CTA y barra de métricas clave',
                slider: 'Hero tipo Slider / Carrusel interactivo en Alpine.js (x-data) con flechas, indicadores y alto contraste',
                media_bg: 'Hero de ancho completo con imagen o video de fondo, overlay oscuro degradado y tipografía nítida (nunca ocultes el H1 con opacity-0)',
                compact: 'Hero compacto para página interior con breadcrumb sutil, H1 claro, subtítulo y CTA principal'
            };
            const cardsDescMap = {
                icons: 'íconos de FontAwesome 6 semánticamente acordes al giro',
                images: 'fotografía superior destacada (object-cover rounded-2xl) en cada tarjeta',
                mixed: 'fotografía superior combinada con badge de ícono FontAwesome',
                circle_cta: 'diseño centrado con círculo de ícono o foto, descripción breve y botón inferior'
            };

            const sectionDescriptions = {
                hero: `- Hero Section (${heroDescMap[this.heroVariant] || heroDescMap.split}), con 2 botones CTA claros (uno hacia #contacto o WhatsApp directo y otro hacia #servicios o llamada).`,
                servicios: (this.hasContactSection || this.pageType === 'single_module')
                    ? `- Sección de Servicios / Soluciones (#servicios) en cuadrícula moderna usando ${cardsDescMap[this.cardsStyle] || cardsDescMap.icons}. Los botones deben seleccionar el servicio en el <select name="servicio"> del formulario y hacer scroll suave a #contacto con Alpine.js (sin <script> extra; cada <option value="..."> debe coincidir exactamente con el nombre del botón):\n  @click="const s = document.querySelector('#${formId} [name=servicio]'); if (s) { s.value = 'Nombre exacto del servicio'; s.dispatchEvent(new Event('change', { bubbles: true })); } document.getElementById('contacto')?.scrollIntoView({ behavior: 'smooth' });"`
                    : `- Sección de Servicios / Soluciones (#servicios) en cuadrícula moderna usando ${cardsDescMap[this.cardsStyle] || cardsDescMap.icons}, con botones CTA hacia WhatsApp directo o el enlace interno correspondiente.`,
                proceso: '- Sección de Proceso Paso a Paso (01, 02, 03, 04) clara y escaneable.',
                diferenciadores: '- Sección de Diferenciadores / Por qué elegirnos con métricas y garantías.',
                nosotros: '- Sección Quiénes Somos con Historia, Misión, Visión y Valores.',
                precios: '- Sección de Planes y Tablas de Precios (2 a 4 paquetes con plan recomendado destacado; incluye switch interactivo en Alpine.js si aplica Mensual/Anual o Pago único/Suscripción).',
                comparativa: '- Tabla o tarjetas comparativas ("Nosotros vs. Lo Tradicional") con íconos de palomita y tache.',
                catalogo_vitrina: '- Sección Vitrina de Catálogo que destaque categorías o productos clave enlazando a las rutas reales (`/catalogo`, categorías/productos indicados arriba) y/o a `#carrito` para cotización.',
                cotizador: '- Cotizador / Calculadora interactiva en Alpine.js (sliders o selectores) que calcule un estimado claro y enlace al formulario `#contacto`.',
                quiz: '- Embudo / Quiz guiado de 2–3 pasos en Alpine.js que recomiende la mejor opción y envíe la elección hacia `#contacto`.',
                banner_urgencia: '- Franja promocional / Banner de urgencia con oferta clara y CTA directo (y contador si aplica).',
                cta_cierre: '- Franja CTA de cierre de alto impacto visual con doble acción (WhatsApp directo o `#contacto`).',
                contacto: '- Sección de Contacto y Conversión (#contacto) con tarjetas de los canales de contacto elegidos (llamada, WhatsApp, correo, dirección/horarios/redes) y el formulario conectado al CRM.',
                logos: '- Cintillo limpio de logotipos de clientes, alianzas o certificaciones.',
                testimonios: '- Sección de Prueba Social (Testimonios / Reseñas con calificación visual).',
                equipo: '- Sección de Equipo / Especialistas con foto, cargo, especialidad y credenciales.',
                linea_tiempo: '- Línea del Tiempo / Trayectoria visual por etapas o años.',
                faq: '- Sección de Preguntas Frecuentes (FAQ) con acordeón interactivo en Alpine.js usando `x-collapse` y `style="display: none;"` en los paneles cerrados.',
                galeria_fotos: '- Sección de Galería Fotográfica responsiva usando las imágenes proporcionadas (con lightbox en modal usando `x-trap.noscroll` y `style="display: none;"` si conviene).',
                antes_despues: '- Comparador interactivo "Antes y Después" con barra deslizante en Alpine.js.',
                galeria_videos: '- Sección de Galería de Videos incrustando los enlaces `/embed/` de YouTube indicados.',
                menu_carta: '- Carta / Menú por categorías con pestañas en Alpine.js, descripción y precios.',
                eventos: '- Cartelera de Eventos / Próximas Fechas con fecha destacada, sede y CTA de reserva.',
                sucursales: '- Directorio de Sucursales / Zonas con selector en Alpine.js, horario, dirección y mapa.',
                descargables: '- Centro de Descargables / Fichas Técnicas en tarjetas limpias.'
            };

            const formRulesBlock = this.buildFormRulesBlock();

            // MODO 1 SOLO MÓDULO
            if (this.pageType === 'single_module') {
                const toneMap = {
                    auto: 'Alto contraste acorde a la marca (bg-white / bg-brandBg o bg-brandDark).',
                    light: 'Fondo CLARO (bg-white o bg-brandBg con textos oscuros de alto contraste).',
                    dark: 'Fondo OSCURO (bg-brandDark o bg-slate-950 con títulos text-white y párrafos text-slate-300).'
                };
                const headingRule = this.singleModuleUseH1
                    ? 'Este módulo ES el Hero principal: usa una sola etiqueta `<h1>` para el titular.'
                    : 'Este módulo se insertará dentro de una página ya existente: usa `<h2>` y `<h3>` (NO uses `<h1>` para evitar duplicar encabezados SEO).';

                const pickedSections = this.sections
                    .filter(s => s.enabled)
                    .map(s => sectionDescriptions[s.id])
                    .join('\n');

                const moduleSpecBlock = pickedSections
                    ? `ESPECIFICACIÓN DEL MOLDE ELEGIDO:\n${pickedSections}\n`
                    : '';

                const pageContextLine = cleanTitle ? ` dentro de la página "${cleanTitle}"` : '';

                return `Actúa como un Arquitecto Web UI/UX Senior y Copywriter de Conversión. Crea el código HTML de **UN ÚNICO módulo/sección** (\`<section>...</section>\`) listo para integrarse${pageContextLine} en el sitio web de ${siteName}, dedicado a ${rawDesc}.

MÓDULO SOLICITADO:
- Descripción exacta: ${this.singleModuleTopic.trim() || this.freeText.trim() || '[Describe en la pestaña 1. Módulo qué sección necesitas]'}
- Fondo sugerido: ${toneMap[this.moduleTone] || toneMap.auto}
- Jerarquía tipográfica: ${headingRule}
- Dirección visual / estilo: ${moodMap[this.visualMood] || moodMap.auto}

DATOS DEL NEGOCIO A INTEGRAR:
${paletteText}
- Servicios / Oferta relacionada: ${this.services.trim() || rawDesc}
- Diferenciadores / Métricas: ${this.differentiators.trim() || 'Experiencia, atención profesional y resultados comprobables'}
- Público objetivo y tono: ${this.audience.trim() || 'Profesional, cercano y orientado a conversión'}${goalLine}${pricingLine}
${contrastBlock}${contactBlock}${internalLinksBlock}${imagesBlock}${videosBlock}${freeBlock}${restrictBlock}${moduleSpecBlock}
REGLAS TÉCNICAS ESTRICTAS DEL CMS (OBLIGATORIAS):
1. Entrega ÚNICAMENTE UN (1) fragmento HTML (\`<section>...</section>\`). PROHIBIDO generar secciones adicionales, <!DOCTYPE>, <html>, <head>, <body>, <header>, <nav>, <footer>, etiquetas <link> de fuentes, <script> de tailwind.config o librerías externas ni bloques <style>.
2. No uses sintaxis Blade (@if, @foreach, {{ }}) ni variables PHP. Todo debe ser HTML puro.
3. Usa exclusivamente Tailwind CSS, Alpine.js 3.x (x-data, x-show, @click, @submit.prevent) e íconos de FontAwesome 6 (<i class="fa-solid fa-..."></i> / <i class="fa-brands fa-..."></i>).
4. Plugins de Alpine.js YA cargados en el núcleo (úsalos directamente, NO agregues <script> CDN ni librerías externas):
   - x-intersect.once (@alpinejs/intersect): animaciones sutiles al hacer scroll o contadores. Nunca ocultes el contenido principal con opacity-0.
   - x-collapse (@alpinejs/collapse): acordeones de Preguntas Frecuentes (FAQ), filtros y desplegables con transición suave de altura.
   - x-trap / x-trap.noscroll (@alpinejs/focus): encerrar el foco del teclado dentro de modales, lightboxes y drawers.
   - ${maskRule}
5. En cualquier elemento con x-show que inicie oculto, agrega style="display: none;" para evitar parpadeos al cargar.
6. Usa contenedores amplios (py-16 md:py-20, max-w-7xl mx-auto px-4 sm:px-6 lg:px-8) y diseño 100% responsive.
7. Garantiza alto contraste en todos los textos, íconos y botones respetando las REGLAS ESTRICTAS DE CONTRASTE Y LEGIBILIDAD indicadas arriba.${glowNote}
${formRulesBlock}
Devuelve únicamente el código HTML de esa única \`<section>\` dentro de un solo bloque de código, sin explicaciones adicionales.`;
            }

            // MODO PÁGINAS COMPLETAS
            const pageLabels = {
                home: 'la página de inicio',
                landing: 'una landing page de alta conversión para campaña/Ads',
                service: 'una página interior de servicio',
                pricing: 'la página de planes y precios',
                catalog_promo: 'una vitrina / landing promocional del catálogo de productos',
                about: 'la página institucional / nosotros',
                contact: 'la página de contacto y atención al cliente',
                custom: 'una página web personalizada'
            };

            const selectedSections = this.sections
                .filter(s => s.enabled)
                .map(s => sectionDescriptions[s.id])
                .join('\n');

            const sectionsBlock = `ESTRUCTURA DE SECCIONES REQUERIDA:\n${selectedSections || '- Define las secciones óptimas para convertir con este tipo de página.'}`;
            const titleLine = cleanTitle ? ` — "${cleanTitle}"` : '';

            return `Actúa como un Arquitecto Web UI/UX Senior y Copywriter de Conversión. Crea el código HTML completo de ${pageLabels[this.pageType] || 'la página web'}${titleLine} para el sitio web de ${siteName}, dedicado a ${rawDesc}.

DATOS DEL NEGOCIO A INTEGRAR:
${paletteText}
- Dirección visual / estilo: ${moodMap[this.visualMood] || moodMap.auto}
- Servicios principales: ${this.services.trim() || '[Detallar servicios principales según el giro del negocio]'}
- Diferenciadores / Métricas: ${this.differentiators.trim() || 'Experiencia, atención profesional y resultados comprobables'}
- Público objetivo y tono: ${this.audience.trim() || 'Profesional, cercano y orientado a conversión'}${goalLine}${pricingLine}
${contrastBlock}${contactBlock}${internalLinksBlock}${imagesBlock}${videosBlock}${freeBlock}${restrictBlock}
REGLAS TÉCNICAS ESTRICTAS DEL CMS (OBLIGATORIAS):
1. Entrega ÚNICAMENTE fragmentos HTML (<section>...</section>). PROHIBIDO incluir <!DOCTYPE>, <html>, <head>, <body>, <header>, <nav>, <footer>, etiquetas <link> de fuentes, <script> de tailwind.config o librerías externas ni bloques <style>, ya que el CMS los inyecta desde el layout principal.
2. No uses sintaxis Blade (@if, @foreach, {{ }}) ni variables PHP. Todo debe ser HTML puro.
3. Usa exclusivamente Tailwind CSS, Alpine.js 3.x (x-data, x-show, @click, @submit.prevent) e íconos de FontAwesome 6 (<i class="fa-solid fa-..."></i> / <i class="fa-brands fa-..."></i>).
4. Plugins de Alpine.js YA cargados en el núcleo (úsalos directamente, NO agregues <script> CDN ni librerías externas):
   - x-intersect.once (@alpinejs/intersect): animaciones sutiles al hacer scroll o contadores. Nunca ocultes el Hero inicial con opacity-0.
   - x-collapse (@alpinejs/collapse): acordeones de Preguntas Frecuentes (FAQ), filtros y desplegables con transición suave de altura.
   - x-trap / x-trap.noscroll (@alpinejs/focus): encerrar el foco del teclado dentro de modales, lightboxes y drawers.
   - ${maskRule}
5. En cualquier elemento con x-show que inicie oculto, agrega style="display: none;" para evitar parpadeos al cargar.
6. Alterna secciones con fondos claros y oscuros usando contenedores amplios (py-20, max-w-7xl mx-auto px-4 sm:px-6 lg:px-8) y diseño 100% responsive.
7. Garantiza alto contraste en todos los textos, íconos y botones respetando las REGLAS ESTRICTAS DE CONTRASTE Y LEGIBILIDAD indicadas arriba.${glowNote}

${sectionsBlock}
${formRulesBlock}
Devuelve únicamente el código HTML limpio dentro de un solo bloque de código, sin explicaciones adicionales.`;
        },

        get promptStats() {
            const text = this.assembledPrompt || '';
            const words = text.trim() ? text.trim().split(/\s+/).length : 0;
            return `${text.length.toLocaleString('es-MX')} car. · ~${words.toLocaleString('es-MX')} palabras`;
        },

        async copyPrompt() {
            try {
                await navigator.clipboard.writeText(this.assembledPrompt);
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2500);
            } catch (e) {
                alert('No se pudo copiar automáticamente. Selecciona el texto del cuadro y presiona Ctrl+C.');
            }
        }
    };
}
</script>

<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/partials/prompt-generator-modal.blade.php ENDPATH**/ ?>