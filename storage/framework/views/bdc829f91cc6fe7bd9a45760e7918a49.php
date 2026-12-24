<?php
    $showTrigger       = $showTrigger ?? true;
    $showExpandTrigger = $showExpandTrigger ?? false;
    $triggerLabel      = $triggerLabel ?? 'Generar Prompt';
    $defaultMode       = $defaultMode ?? ((isset($post) && !empty($post->id)) ? 'expand' : 'create');

    $allSettings = \App\Models\Setting::pluck('value', 'key')->toArray();

    $activeTenantId = 1;
    if (class_exists(\App\Services\TenantContext::class)) {
        try {
            $activeTenantId = (int) (\App\Services\TenantContext::id() ?: 1);
        } catch (\Throwable $e) {
            $activeTenantId = 1;
        }
    }

    $isEditPost = isset($post) && !empty($post->id);
    $postId     = $isEditPost ? (int) $post->id : 0;

    // 1. Helper de normalización de teléfonos (MX 10 dígitos para tel:, 521+10 para wa.me)
    $normalizePhone = function (?string $raw): ?array {
        $raw = trim((string) $raw);
        if ($raw === '') return null;

        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === '') return null;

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
                'raw'       => $raw,
                'display'   => $display,
                'call_href' => 'tel:' . $mx10,
                'wa_href'   => 'https://wa.me/521' . $mx10,
            ];
        }

        return [
            'raw'       => $raw,
            'display'   => $raw,
            'call_href' => 'tel:+' . $digits,
            'wa_href'   => 'https://wa.me/' . $digits,
        ];
    };

    // 2. Sistema de diseño y contraste dinámico (YIQ)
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
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) return false;
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return ((($r * 299) + ($g * 587) + ($b * 114)) / 1000) < 140;
    };

    $darkIsDark  = $isHexDark($themeColors['brandDark']);
    $lightIsDark = $isHexDark($themeColors['brandLight']);
    $bgIsDark    = $isHexDark($themeColors['brandBg']);

    $contrastRules = implode("\n", [
        '- Sobre `bg-brandDark` (' . $themeColors['brandDark'] . '): ' . ($darkIsDark ? 'títulos `text-white`, párrafos `text-slate-300`.' : 'títulos `text-slate-900`, párrafos `text-slate-700`.'),
        '- Sobre `bg-brandBg` (' . $themeColors['brandBg'] . '): ' . ($bgIsDark ? 'títulos `text-white`, párrafos `text-slate-300` (NO `text-brandDark`).' : 'títulos `text-brandDark`/`text-slate-900`, párrafos `text-slate-600`.'),
        '- Sobre botones/badges `bg-brandLight` (' . $themeColors['brandLight'] . '): texto `' . ($lightIsDark ? 'text-white' : 'text-slate-950') . '`.',
        '- En cualquier caja de color, tabla comparativa, acordeón FAQ o banner CTA usa SIEMPRE `class="not-prose ..."` para que Tailwind Typography (`prose`) no sobrescriba colores ni subrayados.',
    ]);

    // 3. Directorio de contacto (para CTAs dentro del artículo)
    $phonesList     = [];
    $seenWaKeys     = [];
    $socialsList    = [];
    $seenSocialUrls = [];

    $pushPhone = function (string $label, string $number, bool $isCall, bool $isWa) use (&$phonesList, &$seenWaKeys, $normalizePhone) {
        $norm = $normalizePhone($number);
        if (!$norm) return;
        $dedupeKey = $norm['wa_href'];
        if (isset($seenWaKeys[$dedupeKey])) {
            $idx = $seenWaKeys[$dedupeKey];
            $phonesList[$idx]['use_call'] = $phonesList[$idx]['use_call'] || $isCall;
            $phonesList[$idx]['use_wa']   = $phonesList[$idx]['use_wa'] || $isWa;
            return;
        }
        $seenWaKeys[$dedupeKey] = count($phonesList);
        $phonesList[] = [
            'label'     => trim($label) !== '' ? trim($label) : 'Contacto',
            'display'   => $norm['display'],
            'call_href' => $norm['call_href'],
            'wa_href'   => $norm['wa_href'],
            'use_call'  => $isCall,
            'use_wa'    => $isWa,
        ];
    };

    $rawDirectory = $allSettings['contact_directory_json'] ?? $allSettings['contact_directory'] ?? '';
    if (!empty(trim($rawDirectory))) {
        $decoded = json_decode($rawDirectory, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            foreach ($decoded['phones'] ?? [] as $p) {
                if (empty($p['number'])) continue;
                $pushPhone($p['label'] ?? 'Principal', $p['number'], !empty($p['is_call']), !empty($p['is_whatsapp']));
            }
            foreach ($decoded['socials'] ?? [] as $s) {
                $url = trim((string) ($s['url'] ?? ''));
                if ($url === '') continue;
                $key = strtolower(rtrim($url, '/'));
                if (isset($seenSocialUrls[$key])) continue;
                $seenSocialUrls[$key] = true;
                $socialsList[] = [
                    'network'  => trim((string) ($s['network'] ?? 'Red Social')) ?: 'Red Social',
                    'url'      => $url,
                    'selected' => false,
                ];
            }
        }
    }
    if (!empty($allSettings['whatsapp_number'])) {
        $pushPhone('WhatsApp Principal CRM', $allSettings['whatsapp_number'], false, true);
    }

    // 4. Categorías reales del Blog del tenant activo (defensivo)
    $blogCategories = [];
    try {
        if (class_exists(\App\Models\PostCategory::class) && \Illuminate\Support\Facades\Schema::hasTable('post_categories')) {
            $blogCategories = \App\Models\PostCategory::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'description'])
                ->map(fn ($c) => [
                    'id'          => (int) $c->id,
                    'name'        => (string) $c->name,
                    'slug'        => (string) $c->slug,
                    'description' => (string) ($c->description ?? ''),
                ])
                ->values()
                ->all();
        }
    } catch (\Throwable $e) {
        $blogCategories = [];
    }

    // 5. Enlaces internos reales del tenant activo (Páginas, Blog, Catálogo)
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

    try {
        if (class_exists(\App\Models\Product::class) && \Illuminate\Support\Facades\Schema::hasTable('products')) {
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

            $prQuery = \App\Models\Product::query()->select(['name', 'slug'])->latest()->limit(20);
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
            $poQuery = \App\Models\Post::query()->select(['id', 'title', 'slug'])->latest()->limit(20);
            if (\Illuminate\Support\Facades\Schema::hasColumn('posts', 'is_published')) {
                $poQuery->where('is_published', true);
            }
            foreach ($poQuery->get() as $po) {
                if ($isEditPost && (int) $po->id === $postId) continue;
                $pushLink('Blog', $po->title, '/blog/' . ltrim($po->slug, '/'));
            }
        }
    } catch (\Throwable $e) {}

    $postPromptPayload = [
        'tenant_id'          => $activeTenantId,
        'is_edit'            => $isEditPost,
        'post_id'            => $postId,
        'default_mode'       => $defaultMode,
        'site_name'          => trim((string) ($allSettings['site_name'] ?? config('app.name'))),
        'site_description'   => trim((string) ($allSettings['site_description'] ?? '')),
        'editorial_voice'    => trim((string) ($allSettings['ai_prompt_posts'] ?? '')),
        'design_system'      => $designSystem,
        'theme_colors'       => $themeColors,
        'theme_font'         => $themeFont,
        'theme_heading_font' => $themeHeadingFont,
        'contrast_rules'     => $contrastRules,
        'phones'             => $phonesList,
        'socials'            => $socialsList,
        'contact_email'      => trim((string) ($allSettings['contact_email'] ?? '')),
        'categories'         => $blogCategories,
        'internal_links'     => $internalLinks,
        'media_api_url'      => route('admin.media.api'),
    ];
?>

<?php if (! $__env->hasRenderedOnce('792b2237-bba6-44dc-b544-731f8643d707')): $__env->markAsRenderedOnce('792b2237-bba6-44dc-b544-731f8643d707'); ?>
<style>
    .ppm-backdrop {
        z-index: 112;
    }
    .ppm-submodal-backdrop {
        z-index: 124;
    }
    .ppm-swatch {
        width: 14px;
        height: 14px;
    }
    @media (min-width: 1024px) {
        .ppm-modal-shell {
            width: 100% !important;
            max-width: 92rem !important;
            height: 93dvh !important;
        }
        .ppm-body {
            display: grid !important;
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr) !important;
            grid-template-rows: minmax(0, 1fr) !important;
        }
        .ppm-left,
        .ppm-right {
            display: flex !important;
            flex-direction: column !important;
            min-width: 0 !important;
            min-height: 0 !important;
            width: 100% !important;
            height: 100% !important;
            overflow: hidden !important;
        }
        .ppm-dark-card {
            display: flex !important;
            flex-direction: column !important;
            flex: 1 1 0% !important;
            width: 100% !important;
            min-width: 0 !important;
            min-height: 0 !important;
            overflow: hidden !important;
        }
        .ppm-textarea {
            width: 100% !important;
            flex: 1 1 0% !important;
            min-height: 240px !important;
        }
    }
    @media (max-width: 1023px) {
        .ppm-modal-shell {
            height: 96dvh;
        }
        .ppm-textarea {
            width: 100%;
            min-height: 300px;
        }
    }
</style>
<?php endif; ?>

<div x-data="postPromptBuilderModal()"
     x-init="init()"
     @open-post-prompt.window="openFromEvent($event.detail)"
     @keydown.escape.window="handleEscape()"
     class="inline-flex items-center gap-2">

    <?php if($showTrigger): ?>
        <button type="button" @click="open()"
                class="inline-flex items-center gap-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold px-3.5 sm:px-4 py-2 rounded-xl transition text-xs sm:text-sm shadow-sm whitespace-nowrap">
            <i class="fa-solid fa-terminal text-amber-600"></i>
            <span><?php echo e($triggerLabel); ?></span>
        </button>
    <?php endif; ?>

    <?php if($showExpandTrigger): ?>
        <button type="button" @click="openFromEvent({ mode: 'expand' })"
                class="inline-flex items-center gap-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-bold px-3 py-2 rounded-xl transition text-xs sm:text-sm shadow-sm whitespace-nowrap"
                title="Generar prompt para profundizar, editar o agregar imágenes/videos al artículo actual">
            <i class="fa-solid fa-wand-magic-sparkles text-indigo-600"></i>
            <span>Profundizar / Prompt</span>
        </button>
    <?php endif; ?>

    <!-- Modal principal teletransportado al <body> -->
    <template x-teleport="body">
        <div x-show="isOpen" style="display: none;"
             @click.self="if(!mediaPickerOpen) isOpen = false"
             class="ppm-backdrop fixed inset-0 flex items-center justify-center bg-brandDark/80 backdrop-blur-sm p-2 sm:p-4 lg:p-5"
             x-transition>
            <div class="ppm-modal-shell bg-white rounded-2xl sm:rounded-3xl shadow-2xl w-full max-w-7xl flex flex-col overflow-hidden border border-gray-100">

                <!-- Encabezado -->
                <div class="px-4 py-3 sm:px-6 sm:py-3.5 bg-brandDark text-white flex flex-wrap items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="hidden sm:flex w-10 h-10 rounded-2xl bg-brandLight/20 text-brandLight items-center justify-center text-lg shrink-0">
                            <i class="fa-solid" :class="workMode === 'expand' ? 'fa-pen-ruler' : (workMode === 'snippet' ? 'fa-puzzle-piece' : 'fa-feather-pointed')"></i>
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
                                <strong class="text-white" x-text="cfg.site_name"></strong> · HTML limpio con <code class="text-purple-100">not-prose</code>, imágenes/videos, enlaces reales y SEO en JSON.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="resetDraft()"
                                class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-purple-100 text-xs font-semibold whitespace-nowrap transition"
                                title="Limpiar campos del borrador de este artículo">
                            <i class="fa-solid fa-rotate-left text-[11px]"></i> Limpiar
                        </button>
                        <button type="button" @click="isOpen = false"
                                class="text-purple-200 hover:text-white text-xl sm:text-2xl leading-none p-1.5"
                                title="Cerrar">
                            <i class="fa-solid fa-times"></i>
                        </button>
                    </div>
                </div>

                <!-- Pestañas Móvil/Tablet (< lg) -->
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
                            <i class="fa-solid fa-code"></i> Prompt / Pegar
                        </button>
                    </div>
                    <button type="button" x-show="rightTab === 'prompt'" @click="copyPrompt()"
                            class="px-3 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition flex items-center gap-1.5 shrink-0 shadow-sm"
                            :class="copied ? 'bg-emerald-500 text-slate-950' : 'bg-brandLight text-brandDark'">
                        <i class="fas" :class="copied ? 'fa-check' : 'fa-copy'"></i>
                        <span x-text="copied ? 'Copiado' : 'Copiar'"></span>
                    </button>
                </div>

                <!-- Cuerpo en 2 columnas blindado con CSS Grid 7fr / 5fr -->
                <div class="ppm-body flex-1 min-h-0 flex flex-col overflow-hidden bg-gray-50/60">

                    <!-- COLUMNA IZQUIERDA (7fr): 4 pestañas -->
                    <div :class="mobileTab === 'form' ? 'flex' : 'hidden'"
                         @input="scheduleSave()"
                         @change="scheduleSave()"
                         class="ppm-left flex-1 flex-col min-h-0 overflow-hidden">

                        <!-- Selector de pestañas -->
                        <div class="px-3 sm:px-5 pt-3 pb-2 bg-white border-b border-gray-200/80 shrink-0 overflow-x-auto">
                            <div class="flex items-center gap-1.5 min-w-max">
                                <button type="button" @click="stepTab = 'objetivo'"
                                        :class="stepTab === 'objetivo' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2">
                                    <i class="fa-solid fa-bullseye"></i>
                                    <span>1. Objetivo & SEO</span>
                                </button>

                                <button type="button" @click="stepTab = 'estructura'"
                                        :class="stepTab === 'estructura' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2">
                                    <i class="fa-solid fa-layer-group"></i>
                                    <span>2. Estructura & Marca</span>
                                </button>

                                <button type="button" @click="stepTab = 'multimedia'"
                                        :class="stepTab === 'multimedia' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2">
                                    <i class="fa-solid fa-photo-film"></i>
                                    <span>3. Imágenes & Videos</span>
                                    <span x-show="(newImages.length + newVideos.length) > 0" style="display: none;"
                                          class="px-1.5 py-0.5 rounded-md text-[10px] font-black"
                                          :class="stepTab === 'multimedia' ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-800'"
                                          x-text="newImages.length + newVideos.length"></span>
                                </button>

                                <button type="button" @click="stepTab = 'enlaces'"
                                        :class="stepTab === 'enlaces' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2">
                                    <i class="fa-solid fa-link"></i>
                                    <span>4. Enlaces Internos</span>
                                    <span x-show="selectedLinks.length > 0" style="display: none;"
                                          class="px-1.5 py-0.5 rounded-md text-[10px] font-black"
                                          :class="stepTab === 'enlaces' ? 'bg-white/20 text-white' : 'bg-purple-100 text-brandDark'"
                                          x-text="selectedLinks.length"></span>
                                </button>
                            </div>
                        </div>

                        <!-- Contenido desplazable -->
                        <div class="flex-1 overflow-y-auto p-3 sm:p-5 space-y-4 min-h-0">

                            <!-- ==================== TAB 1: OBJETIVO & SEO ==================== -->
                            <div x-show="stepTab === 'objetivo'" class="space-y-4">

                                <!-- Modo de trabajo (Crear / Profundizar / Bloque suelto) -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <label class="block text-xs font-black uppercase tracking-wider text-brandDark">¿Qué necesitas hacer con este artículo?</label>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <button type="button" @click="setWorkMode('create')"
                                                :class="workMode === 'create' ? 'bg-brandDark text-white border-brandDark shadow-sm' : 'bg-gray-50 text-gray-700 border-gray-200 hover:border-brandLight'"
                                                class="p-3 rounded-xl border text-left transition">
                                            <span class="flex items-center gap-1.5 text-xs font-black">
                                                <i class="fa-solid fa-feather-pointed"></i> Artículo Nuevo
                                            </span>
                                            <span class="block text-[10px] mt-0.5 opacity-80">Redacta desde cero con H2/H3 y SEO.</span>
                                        </button>

                                        <button type="button" @click="setWorkMode('expand')"
                                                :class="workMode === 'expand' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-gray-50 text-gray-700 border-gray-200 hover:border-indigo-300'"
                                                class="p-3 rounded-xl border text-left transition">
                                            <span class="flex items-center gap-1.5 text-xs font-black">
                                                <i class="fa-solid fa-magnifying-glass-plus"></i> Profundizar / Mejorar
                                            </span>
                                            <span class="block text-[10px] mt-0.5 opacity-80">Amplía, edita o mete fotos al actual.</span>
                                        </button>

                                        <button type="button" @click="setWorkMode('snippet')"
                                                :class="workMode === 'snippet' ? 'bg-amber-500 text-slate-950 border-amber-500 shadow-sm' : 'bg-gray-50 text-gray-700 border-gray-200 hover:border-amber-300'"
                                                class="p-3 rounded-xl border text-left transition">
                                            <span class="flex items-center gap-1.5 text-xs font-black">
                                                <i class="fa-solid fa-puzzle-piece"></i> Bloque Suelto
                                            </span>
                                            <span class="block text-[10px] mt-0.5 opacity-80">Tabla, FAQ, video o sección extra.</span>
                                        </button>
                                    </div>

                                    <!-- Detector en vivo del contenido actual del editor -->
                                    <div x-show="workMode === 'expand' || hasCurrentHtml" style="display: none;"
                                         class="p-3 rounded-xl border text-xs flex flex-wrap items-center justify-between gap-2"
                                         :class="hasCurrentHtml ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900'">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <i class="fa-solid" :class="hasCurrentHtml ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-amber-600'"></i>
                                            <span x-show="hasCurrentHtml">
                                                <strong>Contenido en editor:</strong> <span x-text="currentStats.words"></span> palabras · <span x-text="currentStats.headings"></span> H2/H3 · <span x-text="detectedImages.length"></span> img · <span x-text="detectedVideos.length"></span> vid.
                                            </span>
                                            <span x-show="!hasCurrentHtml">
                                                <strong>Editor vacío todavía.</strong> Puedes pegar tu borrador abajo o cambiar a <em>Artículo Nuevo</em>.
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0">
                                            <label x-show="workMode === 'expand' && hasCurrentHtml" class="inline-flex items-center gap-1.5 text-[11px] font-bold cursor-pointer">
                                                <input type="checkbox" x-model="includeCurrentHtml" class="rounded text-emerald-600">
                                                Incluir HTML base
                                            </label>
                                            <button type="button" @click="inspectEditorContent()" class="text-[11px] font-bold underline">
                                                Re-leer
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Datos principales del artículo -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">
                                                <span x-text="workMode === 'snippet' ? 'Artículo donde se insertará' : 'Título o Tema principal *'"></span>
                                            </label>
                                            <input type="text" x-model="topicTitle"
                                                   placeholder="Ej. Cómo elegir el mejor CRM con WhatsApp para tu PyME"
                                                   class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brandLight">
                                        </div>

                                        <div x-show="(cfg.categories || []).length > 0">
                                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Categoría del Blog</label>
                                            <select x-model="selectedCategoryId"
                                                    class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm font-semibold text-brandDark focus:outline-none focus:border-brandLight">
                                                <option value="">— Dejar libre / Sin especificar —</option>
                                                <template x-for="cat in (cfg.categories || [])" :key="cat.id">
                                                    <option :value="String(cat.id)" x-text="cat.name"></option>
                                                </template>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3" x-show="workMode !== 'snippet'">
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Formato / Estilo</label>
                                            <select x-model="articleStyle"
                                                    class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs font-semibold text-gray-800">
                                                <option value="guia">Guía práctica paso a paso</option>
                                                <option value="comparativa">Comparativa (pros / contras)</option>
                                                <option value="caso_exito">Caso de éxito / estudio</option>
                                                <option value="noticias">Tendencias / noticias</option>
                                                <option value="listicle">Listado (Top / Claves / Tips)</option>
                                                <option value="opinion">Análisis / opinión experta</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Extensión objetivo</label>
                                            <select x-model="articleLength"
                                                    class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs font-semibold text-gray-800">
                                                <option value="corta">Corta (700–900 palabras)</option>
                                                <option value="media">Media (1,000–1,400 palabras)</option>
                                                <option value="profunda">Profunda (1,600–2,300 palabras)</option>
                                                <option value="pilar">Artículo Pilar (2,500+ palabras)</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Tono de voz</label>
                                            <select x-model="tone"
                                                    class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs font-semibold text-gray-800">
                                                <option value="profesional_cercano">Profesional y cercano</option>
                                                <option value="didactico">Didáctico / fácil de leer</option>
                                                <option value="tecnico">Técnico / especializado</option>
                                                <option value="comercial">Persuasivo / comercial</option>
                                                <option value="ejecutivo">Directivo / B2B sobrio</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Palabra clave SEO principal</label>
                                            <input type="text" x-model="seoKeyword"
                                                   placeholder="Ej. CRM para WhatsApp en México"
                                                   class="w-full px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Palabras clave secundarias / LSI</label>
                                            <input type="text" x-model="secondaryKeywords"
                                                   placeholder="Ej. automatizar ventas, atención al cliente, chatbot"
                                                   class="w-full px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Público objetivo / País o ciudad (opcional)</label>
                                        <input type="text" x-model="audience"
                                               placeholder="Ej. Dueños de PyMEs y clínicas en México"
                                               class="w-full px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                    </div>
                                </div>

                                <!-- Instrucción específica + chips rápidos -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label class="block text-xs font-black uppercase tracking-wider text-brandDark">
                                            <span x-text="workMode === 'expand' ? '¿Qué quieres profundizar o mejorar?' : (workMode === 'snippet' ? 'Describe el bloque que deseas agregar *' : 'Enfoque, puntos obligatorios o notas (opcional)')"></span>
                                        </label>
                                        <button type="button" x-show="instructions.trim()" style="display: none;" @click="instructions = ''"
                                                class="text-[11px] text-gray-400 hover:text-red-500 font-semibold">
                                            Limpiar
                                        </button>
                                    </div>

                                    <div class="flex flex-wrap gap-1.5" x-show="workMode === 'expand'" style="display: none;">
                                        <button type="button" @click="appendChip('Profundiza cada H2 existente agregando explicaciones prácticas, pasos accionables y errores comunes a evitar.')"
                                                class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-[11px] font-bold transition">+ Profundizar secciones</button>
                                        <button type="button" @click="appendChip('Agrega ejemplos concretos y casos reales ilustrativos (sin inventar cifras falsas ni clientes ficticios).')"
                                                class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-[11px] font-bold transition">+ Ejemplos reales</button>
                                        <button type="button" @click="appendChip('Agrega una tabla comparativa clara envuelta en class="not-prose".')"
                                                class="px-2.5 py-1 rounded-lg bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 text-[11px] font-bold transition">+ Tabla comparativa</button>
                                        <button type="button" @click="appendChip('Conserva todas las secciones, enlaces e imágenes actuales que no se pidió eliminar.')"
                                                class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold transition">+ Preservar lo actual</button>
                                        <button type="button" @click="appendChip('Agrega al final una sección FAQ de 5 preguntas usando Alpine.js, x-collapse y not-prose.')"
                                                class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold transition">+ FAQ al final</button>
                                        <button type="button" @click="appendChip('Mejora la legibilidad: divide párrafos largos en máx. 3 líneas, usa negritas estratégicas y listas escaneables.')"
                                                class="px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 border border-gray-200 text-[11px] font-bold transition">+ Más escaneable</button>
                                    </div>

                                    <div class="flex flex-wrap gap-1.5" x-show="workMode === 'snippet'" style="display: none;">
                                        <button type="button" @click="appendChip('Un recuadro destacado de Puntos Clave / Resumen Ejecutivo envuelto en not-prose.')"
                                                class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-[11px] font-bold transition">Puntos Clave</button>
                                        <button type="button" @click="appendChip('Una tabla comparativa responsiva envuelta en not-prose con scroll horizontal en móvil.')"
                                                class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-[11px] font-bold transition">Tabla Comparativa</button>
                                        <button type="button" @click="appendChip('Un acordeón interactivo de 5 Preguntas Frecuentes (FAQ) usando x-data, x-collapse, style="display: none;" y not-prose.')"
                                                class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-[11px] font-bold transition">FAQ Acordeón</button>
                                        <button type="button" @click="appendChip('Una galería responsiva de 2 o 3 columnas usando exactamente las imágenes indicadas en la pestaña 3, con pie de foto y not-prose.')"
                                                class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-[11px] font-bold transition">Galería Imágenes</button>
                                        <button type="button" @click="appendChip('Un bloque de video responsivo con los enlaces embed de YouTube indicados en la pestaña 3 y not-prose.')"
                                                class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-[11px] font-bold transition">Bloque Video YT</button>
                                        <button type="button" @click="appendChip('Un banner CTA de alto contraste con not-prose invitando a cotizar o contactar por WhatsApp.')"
                                                class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-[11px] font-bold transition">Banner CTA</button>
                                    </div>

                                    <textarea x-model="instructions" rows="3"
                                              :placeholder="workMode === 'expand'
                                                  ? 'Ej. Profundiza la sección de beneficios, integra las 2 imágenes que agregué en la pestaña 3, añade un video tutorial de YouTube y cierra con FAQ.'
                                                  : (workMode === 'snippet'
                                                      ? 'Ej. Crea una tabla comparativa entre CRM tradicional vs CRM con IA + WhatsApp con 6 filas y conclusión.'
                                                      : 'Ej. Enfócate en negocios en México, incluye checklist final y explica errores frecuentes al contratar.')"
                                              class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brandLight leading-relaxed"></textarea>
                                </div>

                                <!-- Incluir SEO en el mismo prompt -->
                                <div class="bg-emerald-50/70 p-4 rounded-2xl border border-emerald-200 space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label class="inline-flex items-center gap-2 text-xs font-black uppercase tracking-wider text-emerald-950 cursor-pointer">
                                            <input type="checkbox" x-model="includeSeoBlock" class="rounded text-emerald-600">
                                            Incluir información SEO completa en el mismo prompt
                                        </label>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white text-emerald-800 border border-emerald-200">
                                            Copiable y auto-importable
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-emerald-900 leading-relaxed">
                                        Pide a la IA externa un segundo bloque <code class="font-mono font-bold">```json</code> con <strong>meta_title</strong>, <strong>meta_description</strong>, <strong>meta_keywords</strong>, <strong>excerpt</strong> y <strong>slug</strong>. Al pegarlo en <em>2. Pegar Resultado</em>, se rellenan solos.
                                    </p>
                                    <div x-show="includeSeoBlock" class="flex flex-wrap gap-4 pt-1 text-xs text-emerald-950">
                                        <label class="inline-flex items-center gap-1.5 font-semibold cursor-pointer">
                                            <input type="checkbox" x-model="seoAskTitle" class="rounded text-emerald-600">
                                            Sugerir H1 / Título SEO
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 font-semibold cursor-pointer">
                                            <input type="checkbox" x-model="seoAskSlug" class="rounded text-emerald-600">
                                            Sugerir Slug
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 font-semibold cursor-pointer">
                                            <input type="checkbox" x-model="seoAskOgPrompt" class="rounded text-emerald-600">
                                            Incluir prompt visual portada OG (16:9)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== TAB 2: ESTRUCTURA & MARCA ==================== -->
                            <div x-show="stepTab === 'estructura'" style="display: none;" class="space-y-4">

                                <!-- Extras editoriales -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label class="text-xs font-black uppercase tracking-wider text-brandDark">Elementos editoriales recomendados</label>
                                        <span class="text-[11px] text-gray-400">Todos usan <code class="font-mono text-brandDark">not-prose</code> donde aplica</span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                        <template x-for="ex in editorialExtras" :key="ex.id">
                                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition"
                                                   :class="ex.enabled ? 'bg-purple-50/70 border-brandLight text-brandDark font-bold' : 'bg-gray-50 border-gray-200 text-gray-600'">
                                                <input type="checkbox" x-model="ex.enabled" class="mt-0.5 rounded text-brandDark shrink-0">
                                                <div class="min-w-0">
                                                    <span class="block" x-text="ex.label"></span>
                                                    <span class="block text-[10px] font-normal text-gray-500" x-text="ex.hint"></span>
                                                </div>
                                            </label>
                                        </template>
                                    </div>
                                </div>

                                <!-- Paleta y reglas del sitio -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label class="text-xs font-black uppercase tracking-wider text-brandDark">Paleta de Marca y Voz Editorial</label>
                                        <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-gray-600 cursor-pointer">
                                            <input type="checkbox" x-model="includeBrandStyle" class="rounded text-brandDark">
                                            Incluir colores CMS
                                        </label>
                                    </div>

                                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <template x-for="(hex, token) in (cfg.theme_colors || {})" :key="token">
                                                <div class="inline-flex items-center gap-1.5 bg-white px-2.5 py-1 rounded-lg border border-gray-200 text-[11px]">
                                                    <span class="ppm-swatch rounded-full border border-black/15 shrink-0" :style="'background-color:' + hex"></span>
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

                                    <label x-show="(cfg.editorial_voice || '').trim()" class="inline-flex items-center gap-2 text-xs text-gray-700 font-semibold cursor-pointer">
                                        <input type="checkbox" x-model="includeGlobalVoice" class="rounded text-brandDark">
                                        Incluir guía de voz guardada en <code class="px-1.5 py-0.5 bg-gray-100 rounded text-[11px] font-mono">ai_prompt_posts</code>
                                    </label>
                                </div>

                                <!-- Contacto opcional para CTAs del blog -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <label class="block text-xs font-black uppercase tracking-wider text-brandDark">
                                        Canales de contacto (para CTAs dentro del artículo)
                                    </label>

                                    <div x-show="phones.length === 0 && !contactEmail" class="text-xs text-gray-400 italic">
                                        No hay teléfonos configurados en Configuración Global.
                                    </div>

                                    <div class="space-y-2" x-show="phones.length > 0">
                                        <template x-for="(ph, idx) in phones" :key="idx">
                                            <div class="p-2.5 bg-gray-50 rounded-xl border border-gray-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                                                <div>
                                                    <strong class="text-brandDark" x-text="ph.label"></strong>
                                                    <span class="font-mono text-gray-700 ml-1.5" x-text="ph.display"></span>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <label class="inline-flex items-center gap-1 px-2 py-0.5 rounded border text-[11px] font-bold cursor-pointer"
                                                           :class="ph.use_call ? 'bg-blue-50 border-blue-300 text-blue-800' : 'bg-white border-gray-200 text-gray-400'">
                                                        <input type="checkbox" x-model="ph.use_call" class="rounded text-blue-600"> Llamada
                                                    </label>
                                                    <label class="inline-flex items-center gap-1 px-2 py-0.5 rounded border text-[11px] font-bold cursor-pointer"
                                                           :class="ph.use_wa ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-white border-gray-200 text-gray-400'">
                                                        <input type="checkbox" x-model="ph.use_wa" class="rounded text-emerald-600"> WA
                                                    </label>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <label x-show="contactEmail" class="inline-flex items-center gap-2 text-xs text-gray-700 font-semibold cursor-pointer">
                                        <input type="checkbox" x-model="includeEmail" class="rounded text-brandDark">
                                        <span>Incluir correo: <span class="font-mono" x-text="contactEmail"></span></span>
                                    </label>
                                </div>

                                <!-- Restricciones -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-2">
                                    <label class="block text-xs font-bold uppercase text-gray-500">Restricciones / Qué EVITAR (opcional)</label>
                                    <input type="text" x-model="restrictions"
                                           placeholder="Ej. No inventar precios ni estadísticas, evitar tecnicismos innecesarios, no usar emojis excesivos"
                                           class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                </div>
                            </div>

                            <!-- ==================== TAB 3: IMÁGENES & VIDEOS ==================== -->
                            <div x-show="stepTab === 'multimedia'" style="display: none;" class="space-y-4">

                                <!-- Imágenes ACTUALES detectadas en el artículo (modo profundizar) -->
                                <div x-show="detectedImages.length > 0 && workMode === 'expand'" style="display: none;"
                                     class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div>
                                        <h4 class="text-xs font-black uppercase tracking-wider text-brandDark">
                                            Imágenes actuales en el artículo (<span x-text="detectedImages.length"></span>)
                                        </h4>
                                        <p class="text-[11px] text-gray-400">Indica si alguna debe mantenerse, reemplazarse o eliminarse al profundizar.</p>
                                    </div>

                                    <div class="space-y-2">
                                        <template x-for="(img, idx) in detectedImages" :key="img._uid">
                                            <div class="p-2.5 rounded-xl border space-y-2"
                                                 :class="img.action === 'delete' ? 'bg-rose-50/80 border-rose-300' : (img.action === 'replace' ? 'bg-amber-50/70 border-amber-300' : 'bg-gray-50 border-gray-200')">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div class="flex items-center gap-2.5 min-w-0">
                                                        <img :src="img.src" class="w-11 h-11 rounded-lg object-cover border border-gray-200 bg-white shrink-0"
                                                             :class="img.action === 'delete' ? 'opacity-40 grayscale' : ''">
                                                        <div class="min-w-0">
                                                            <span class="block text-xs font-bold text-gray-800 truncate" x-text="'#' + img.pos + ' ' + (img.alt || 'Imagen actual')"></span>
                                                            <span class="block text-[10px] font-mono text-gray-500 truncate max-w-[260px]" x-text="img.src"></span>
                                                        </div>
                                                    </div>
                                                    <div class="inline-flex bg-white p-0.5 rounded-lg border border-gray-200 text-[10px] font-bold shrink-0">
                                                        <button type="button" @click="img.action = 'keep'" :class="img.action === 'keep' ? 'bg-slate-800 text-white' : 'text-gray-500'" class="px-2 py-1 rounded">Mantener</button>
                                                        <button type="button" @click="img.action = 'replace'" :class="img.action === 'replace' ? 'bg-amber-500 text-slate-950' : 'text-gray-500'" class="px-2 py-1 rounded">Cambiar</button>
                                                        <button type="button" @click="img.action = 'delete'" :class="img.action === 'delete' ? 'bg-rose-600 text-white' : 'text-gray-500'" class="px-2 py-1 rounded">Eliminar</button>
                                                    </div>
                                                </div>
                                                <div x-show="img.action === 'replace'" style="display: none;" class="flex gap-1.5">
                                                    <input type="url" x-model="img.newUrl" placeholder="Nueva URL (https://...)"
                                                           class="flex-1 min-w-0 px-2.5 py-1.5 bg-white rounded-lg border border-amber-300 text-xs font-mono">
                                                    <button type="button" @click="openMediaPickerFor({ type: 'replace-img', idx: idx })"
                                                            class="px-2.5 py-1.5 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg text-xs font-bold shrink-0">
                                                        <i class="fa-solid fa-images"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- NUEVAS imágenes para agregar al contenido -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <label class="block text-xs font-black uppercase tracking-wider text-brandDark">
                                                Imágenes para insertar en el artículo (<span x-text="newImages.length"></span>)
                                            </label>
                                            <p class="text-[11px] text-gray-400">Elige de tu Biblioteca o pega URLs; luego indica ubicación exacta y texto <code class="font-mono">alt</code> SEO.</p>
                                        </div>
                                        <button type="button" @click="openMediaPickerFor({ type: 'new-img', idx: -1 })"
                                                class="inline-flex items-center gap-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold px-3 py-1.5 rounded-lg transition shrink-0">
                                            <i class="fas fa-images"></i> Biblioteca
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                                        <input type="url" x-model="newImageUrl" placeholder="URL de imagen (https://...)"
                                               @keydown.enter.prevent="addNewImage()"
                                               class="sm:col-span-5 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        <input type="text" x-model="newImageNote" placeholder="Dónde colocarla (ej. Tras intro)"
                                               @keydown.enter.prevent="addNewImage()"
                                               class="sm:col-span-4 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        <button type="button" @click="addNewImage()"
                                                class="sm:col-span-3 px-3 py-2 bg-brandDark hover:bg-brandLight hover:text-brandDark text-white rounded-xl text-xs font-bold transition">
                                            + Agregar
                                        </button>
                                    </div>

                                    <div class="space-y-2.5 pt-1" x-show="newImages.length > 0" style="display: none;">
                                        <template x-for="(img, idx) in newImages" :key="img._uid">
                                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 flex flex-col sm:flex-row sm:items-start gap-3">
                                                <div class="relative w-14 h-14 rounded-xl overflow-hidden bg-white border border-gray-200 shrink-0">
                                                    <img :src="img.url" alt="" class="w-full h-full object-cover">
                                                    <span class="absolute bottom-0.5 left-0.5 px-1.5 py-0.5 rounded bg-brandDark/85 text-white text-[9px] font-bold" x-text="'#' + (idx + 1)"></span>
                                                </div>

                                                <div class="flex-1 min-w-0 space-y-2">
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                        <div>
                                                            <label class="block text-[10px] font-bold uppercase text-gray-500 mb-0.5">Ubicación en el artículo</label>
                                                            <input type="text" x-model="img.note" placeholder="Ej. Después de la introducción"
                                                                   class="w-full px-2.5 py-1.5 bg-white rounded-lg border border-gray-200 text-xs font-medium text-brandDark">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[10px] font-bold uppercase text-gray-500 mb-0.5">Texto alt / pie de foto</label>
                                                            <input type="text" x-model="img.alt" placeholder="Descripción SEO breve"
                                                                   class="w-full px-2.5 py-1.5 bg-white rounded-lg border border-gray-200 text-xs">
                                                        </div>
                                                    </div>
                                                    <input type="url" x-model="img.url" class="w-full px-2.5 py-1 bg-white rounded-lg border border-gray-200 text-[10px] font-mono text-gray-600">
                                                    <div class="flex flex-wrap gap-1">
                                                        <template x-for="tag in ['Después de la intro', 'Sección #2', 'Antes del CTA', 'Galería interna', 'Ejemplo / caso']" :key="tag">
                                                            <button type="button" @click="img.note = tag; scheduleSave()"
                                                                    class="px-2 py-0.5 rounded bg-white hover:bg-purple-50 border border-gray-200 hover:border-brandLight text-[10px] font-semibold text-gray-600 hover:text-brandDark transition"
                                                                    x-text="tag"></button>
                                                        </template>
                                                    </div>
                                                </div>

                                                <div class="flex sm:flex-col items-center gap-1 shrink-0">
                                                    <button type="button" @click="moveItem(newImages, idx, -1)" :disabled="idx === 0" class="w-7 h-7 rounded-lg bg-white border border-gray-200 text-gray-500 disabled:opacity-30"><i class="fa-solid fa-chevron-up text-[10px]"></i></button>
                                                    <button type="button" @click="moveItem(newImages, idx, 1)" :disabled="idx === newImages.length - 1" class="w-7 h-7 rounded-lg bg-white border border-gray-200 text-gray-500 disabled:opacity-30"><i class="fa-solid fa-chevron-down text-[10px]"></i></button>
                                                    <button type="button" @click="newImages.splice(idx, 1); scheduleSave()" class="w-7 h-7 rounded-lg text-red-500 hover:bg-red-50"><i class="fas fa-trash-alt text-xs"></i></button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Videos actuales detectados (modo profundizar) -->
                                <div x-show="detectedVideos.length > 0 && workMode === 'expand'" style="display: none;"
                                     class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-2.5">
                                    <h4 class="text-xs font-black uppercase tracking-wider text-brandDark">
                                        Videos actuales detectados (<span x-text="detectedVideos.length"></span>)
                                    </h4>
                                    <template x-for="(vid, idx) in detectedVideos" :key="vid._uid">
                                        <div class="p-2.5 rounded-xl border space-y-2"
                                             :class="vid.action === 'delete' ? 'bg-rose-50/80 border-rose-300' : (vid.action === 'replace' ? 'bg-amber-50/70 border-amber-300' : 'bg-gray-50 border-gray-200')">
                                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                                <span class="font-mono text-gray-600 truncate max-w-[300px]" x-text="'#' + vid.pos + ' ' + vid.src"></span>
                                                <div class="inline-flex bg-white p-0.5 rounded-lg border border-gray-200 text-[10px] font-bold">
                                                    <button type="button" @click="vid.action = 'keep'" :class="vid.action === 'keep' ? 'bg-slate-800 text-white' : 'text-gray-500'" class="px-2 py-0.5 rounded">Mantener</button>
                                                    <button type="button" @click="vid.action = 'replace'" :class="vid.action === 'replace' ? 'bg-amber-500 text-slate-950' : 'text-gray-500'" class="px-2 py-0.5 rounded">Cambiar</button>
                                                    <button type="button" @click="vid.action = 'delete'" :class="vid.action === 'delete' ? 'bg-rose-600 text-white' : 'text-gray-500'" class="px-2 py-0.5 rounded">Eliminar</button>
                                                </div>
                                            </div>
                                            <input x-show="vid.action === 'replace'" style="display: none;" type="url" x-model="vid.newUrl"
                                                   placeholder="Nuevo enlace YouTube..." class="w-full px-2.5 py-1.5 bg-white rounded-lg border border-amber-300 text-xs font-mono">
                                        </div>
                                    </template>
                                </div>

                                <!-- NUEVOS videos de YouTube -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div>
                                        <label class="block text-xs font-black uppercase tracking-wider text-brandDark">
                                            Videos de YouTube para incrustar (<span x-text="newVideos.length"></span>)
                                        </label>
                                        <p class="text-[11px] text-gray-400">Soporta enlaces normales, <code class="font-mono">youtu.be</code>, <code class="font-mono">/shorts/</code> y <code class="font-mono">/embed/</code>.</p>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                                        <input type="url" x-model="newVideoUrl" placeholder="https://www.youtube.com/watch?v=..."
                                               @keydown.enter.prevent="addNewVideo()"
                                               class="sm:col-span-5 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        <input type="text" x-model="newVideoTitle" placeholder="Título o en qué sección va"
                                               @keydown.enter.prevent="addNewVideo()"
                                               class="sm:col-span-4 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        <button type="button" @click="addNewVideo()"
                                                class="sm:col-span-3 px-3 py-2 bg-brandDark hover:bg-brandLight hover:text-brandDark text-white rounded-xl text-xs font-bold transition">
                                            + Video
                                        </button>
                                    </div>

                                    <div class="space-y-2" x-show="newVideos.length > 0" style="display: none;">
                                        <template x-for="(vid, idx) in newVideos" :key="vid._uid">
                                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 flex flex-col sm:flex-row sm:items-center gap-3">
                                                <div class="w-16 h-11 rounded-lg overflow-hidden bg-red-50 border border-red-100 text-red-600 flex items-center justify-center shrink-0">
                                                    <template x-if="extractYouTubeId(vid.url)">
                                                        <img :src="'https://img.youtube.com/vi/' + extractYouTubeId(vid.url) + '/mqdefault.jpg'" class="w-full h-full object-cover">
                                                    </template>
                                                    <template x-if="!extractYouTubeId(vid.url)">
                                                        <i class="fab fa-youtube text-lg"></i>
                                                    </template>
                                                </div>
                                                <div class="flex-1 min-w-0 space-y-1">
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                                        <input type="text" x-model="vid.title" placeholder="Título / dónde colocarlo" class="px-2.5 py-1 bg-white rounded-lg border border-gray-200 text-xs font-medium text-brandDark">
                                                        <input type="url" x-model="vid.url" class="px-2.5 py-1 bg-white rounded-lg border border-gray-200 text-[11px] font-mono text-gray-600">
                                                    </div>
                                                    <div x-show="extractYouTubeId(vid.url)" class="text-[10px] font-mono text-emerald-700">
                                                        Embed: <span x-text="'https://www.youtube.com/embed/' + extractYouTubeId(vid.url)"></span>
                                                    </div>
                                                </div>
                                                <button type="button" @click="newVideos.splice(idx, 1); scheduleSave()" class="text-rose-500 hover:bg-rose-50 w-8 h-8 rounded-lg shrink-0">
                                                    <i class="fas fa-trash-alt text-xs"></i>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== TAB 4: ENLACES INTERNOS ==================== -->
                            <div x-show="stepTab === 'enlaces'" style="display: none;" class="space-y-4">
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-2">
                                        <div>
                                            <h4 class="text-xs font-black uppercase tracking-wider text-brandDark">
                                                Enlaces internos reales del CMS
                                            </h4>
                                            <p class="text-[11px] text-gray-400">Marca las páginas, artículos, productos o <code class="font-mono text-emerald-700">#carrito</code> que la IA debe enlazar de forma natural.</p>
                                        </div>
                                        <input type="text" x-model="linkFilter" placeholder="Filtrar..."
                                               class="w-40 px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none">
                                    </div>

                                    <div x-show="(cfg.internal_links || []).length === 0" class="text-xs text-gray-400 italic py-6 text-center">
                                        No hay páginas, productos ni otros artículos publicados aún.
                                    </div>

                                    <div x-show="(cfg.internal_links || []).length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-80 overflow-y-auto pr-1">
                                        <template x-for="lnk in filteredInternalLinks" :key="lnk.url">
                                            <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg border text-xs cursor-pointer transition min-w-0"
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
                            </div>

                        </div>

                        <!-- Pie navegación -->
                        <div class="px-4 py-2.5 bg-white border-t border-gray-200/80 flex items-center justify-between gap-2 shrink-0">
                            <button type="button" @click="prevStep()" :disabled="stepTab === 'objetivo'"
                                    class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold disabled:opacity-40 transition">
                                <i class="fa-solid fa-arrow-left mr-1"></i> Anterior
                            </button>
                            <div class="text-[11px] text-gray-400 font-semibold hidden sm:block"
                                 x-text="activeExtrasCount + ' extras · ' + (newImages.length + newVideos.length) + ' nuevos medios · ' + selectedLinks.length + ' enlaces'"></div>
                            <button type="button" @click="nextStep()" :disabled="stepTab === 'enlaces'"
                                    class="px-3 py-1.5 rounded-lg bg-brandDark hover:bg-brandLight hover:text-brandDark text-white text-xs font-bold disabled:opacity-40 transition">
                                Siguiente <i class="fa-solid fa-arrow-right ml-1"></i>
                            </button>
                        </div>
                    </div>

                    <!-- COLUMNA DERECHA (5fr): Prompt + Pegar Resultado -->
                    <div :class="mobileTab === 'preview' ? 'flex' : 'hidden'"
                         class="ppm-right flex-1 flex-col p-3 sm:p-5 lg:border-l border-gray-200/80 min-h-0 overflow-hidden">
                        <div class="ppm-dark-card bg-slate-950 text-slate-100 rounded-2xl p-4 sm:p-5 flex flex-col flex-1 min-h-0 border border-slate-800 shadow-lg space-y-3">

                            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-800 shrink-0">
                                <div class="inline-flex bg-slate-900 p-1 rounded-xl border border-slate-800 shrink-0">
                                    <button type="button" @click="rightTab = 'prompt'"
                                            :class="rightTab === 'prompt' ? 'bg-brandLight text-slate-950 font-black' : 'text-slate-400 hover:text-white font-semibold'"
                                            class="px-3 py-1.5 rounded-lg text-[11px] whitespace-nowrap transition">
                                        1. Prompt
                                    </button>
                                    <button type="button" @click="rightTab = 'paste'"
                                            :class="rightTab === 'paste' ? 'bg-emerald-500 text-slate-950 font-black' : 'text-slate-400 hover:text-white font-semibold'"
                                            class="px-3 py-1.5 rounded-lg text-[11px] whitespace-nowrap transition">
                                        2. Pegar Resultado
                                    </button>
                                </div>

                                <button type="button" x-show="rightTab === 'prompt'" @click="copyPrompt()"
                                        class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase tracking-wider whitespace-nowrap transition flex items-center gap-1.5 shadow shrink-0"
                                        :class="copied ? 'bg-emerald-500 text-slate-950' : 'bg-brandLight hover:bg-white text-brandDark'">
                                    <i class="fas" :class="copied ? 'fa-check' : 'fa-copy'"></i>
                                    <span x-text="copied ? '¡Copiado!' : 'Copiar'"></span>
                                </button>
                            </div>

                            <!-- Vista 1: Prompt generado -->
                            <div x-show="rightTab === 'prompt'" class="flex-1 flex flex-col min-w-0 min-h-0 space-y-2">
                                <textarea readonly :value="assembledPrompt"
                                          class="ppm-textarea w-full flex-1 bg-slate-900/90 text-slate-200 font-mono text-xs leading-relaxed p-3.5 rounded-xl border border-slate-800 focus:outline-none resize-none"></textarea>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400 shrink-0">
                                    <span class="whitespace-nowrap" x-text="promptStats"></span>
                                    <button type="button" @click="rightTab = 'paste'" class="text-emerald-400 hover:text-emerald-300 font-bold whitespace-nowrap">
                                        ¿Ya tienes respuesta? Pegar resultado →
                                    </button>
                                </div>
                            </div>

                            <!-- Vista 2: Pegar HTML + JSON SEO y aplicar al editor -->
                            <div x-show="rightTab === 'paste'" style="display: none;" class="flex-1 flex flex-col min-w-0 min-h-0 space-y-2.5">
                                <p class="text-[11px] text-slate-300 leading-relaxed shrink-0">
                                    Pega la respuesta completa de tu IA externa (puede traer el bloque <code class="text-amber-300">```html</code>, el bloque <code class="text-emerald-300">```json</code> de SEO, o ambos juntos).
                                </p>

                                <textarea x-model="pastedResponse"
                                          placeholder="Pega aquí el HTML y/o el JSON SEO devuelto por tu IA..."
                                          class="ppm-textarea w-full flex-1 bg-slate-900/90 text-emerald-100 font-mono text-xs leading-relaxed p-3.5 rounded-xl border border-slate-700 focus:outline-none focus:border-emerald-500 resize-none"></textarea>

                                <!-- Diagnóstico automático de lo detectado -->
                                <div x-show="pastedResponse.trim()" style="display: none;" class="space-y-1.5 shrink-0 text-[11px]">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span class="px-2 py-0.5 rounded-md font-bold"
                                              :class="parsedResponse.html ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-slate-800 text-slate-400'">
                                            HTML: <span x-text="parsedResponse.html ? (parsedResponse.html.length.toLocaleString('es-MX') + ' car.') : 'no detectado'"></span>
                                        </span>
                                        <span class="px-2 py-0.5 rounded-md font-bold"
                                              :class="parsedResponse.seoCount > 0 ? 'bg-purple-500/20 text-purple-200 border border-purple-400/30' : 'bg-slate-800 text-slate-400'">
                                            SEO JSON: <span x-text="parsedResponse.seoCount > 0 ? (parsedResponse.seoCount + ' campo(s)') : 'no detectado'"></span>
                                        </span>
                                    </div>

                                    <template x-for="(warn, wi) in parsedResponse.warnings" :key="wi">
                                        <div class="text-amber-300 flex items-start gap-1.5">
                                            <i class="fa-solid fa-triangle-exclamation mt-0.5 shrink-0"></i>
                                            <span x-text="warn"></span>
                                        </div>
                                    </template>
                                </div>

                                <!-- Opciones de inserción -->
                                <div class="grid grid-cols-1 gap-2 shrink-0 text-[11px] text-slate-200 bg-slate-900/70 p-2.5 rounded-xl border border-slate-800">
                                    <div x-show="parsedResponse.html" class="flex items-center justify-between gap-2">
                                        <span class="text-slate-400 font-semibold">Cómo aplicar el HTML:</span>
                                        <select x-model="insertMode" class="bg-slate-800 border border-slate-700 rounded-lg px-2 py-1 text-[11px] font-bold text-white">
                                            <option value="replace">Reemplazar todo el artículo</option>
                                            <option value="append">Insertar al final</option>
                                            <option value="cursor">Insertar donde está el cursor</option>
                                            <option value="prepend">Insertar al inicio</option>
                                        </select>
                                    </div>

                                    <label x-show="parsedResponse.seoCount > 0" class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" x-model="applySeoOnPaste" class="rounded text-emerald-500">
                                        <span>Aplicar también campos SEO y excerpt detectados</span>
                                    </label>
                                    <label x-show="parsedResponse.seo && parsedResponse.seo.title" class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" x-model="applyTitleOnPaste" class="rounded text-emerald-500">
                                        <span>Sobrescribir el título principal (<span class="text-amber-300" x-text="parsedResponse.seo?.title"></span>)</span>
                                    </label>
                                    <label x-show="parsedResponse.seo && parsedResponse.seo.slug" class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" x-model="applySlugOnPaste" class="rounded text-emerald-500">
                                        <span>Sobrescribir el Slug (<span class="font-mono text-amber-300" x-text="parsedResponse.seo?.slug"></span>)</span>
                                    </label>
                                </div>

                                <button type="button" @click="applyParsedResponse()"
                                        :disabled="!parsedResponse.html && parsedResponse.seoCount === 0"
                                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-40 text-slate-950 text-xs font-black uppercase tracking-wider transition flex items-center justify-center gap-2 shrink-0">
                                    <i class="fa-solid fa-check"></i> Aplicar al Artículo
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Sub-Modal: Biblioteca de Medios -->
            <div x-show="mediaPickerOpen" style="display: none;"
                 @click.self.stop="mediaPickerOpen = false"
                 class="ppm-submodal-backdrop fixed inset-0 flex items-center justify-center bg-black/75 p-2 sm:p-4">
                <div @click.stop class="bg-white rounded-2xl sm:rounded-3xl shadow-2xl w-full max-w-4xl h-[85dvh] sm:h-[76dvh] flex flex-col overflow-hidden">
                    <div class="px-4 py-3 sm:px-6 sm:py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-2 bg-gray-50 shrink-0">
                        <div>
                            <h4 class="font-bold text-brandDark uppercase tracking-wider text-xs sm:text-sm">
                                <i class="fas fa-images mr-1.5"></i> Biblioteca de Medios
                            </h4>
                            <p class="text-[11px] text-gray-500"
                               x-text="mediaPickerTarget?.type === 'new-img' ? 'Marca las imágenes que necesites; al dar Listo indicarás su ubicación.' : 'Haz clic en la imagen de reemplazo.'"></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="mediaSearch" placeholder="Buscar..."
                                   class="w-36 sm:w-48 px-3 py-1.5 bg-white border border-gray-200 rounded-xl text-xs focus:outline-none">
                            <button type="button" @click.stop="mediaPickerOpen = false"
                                    class="bg-brandDark text-white px-4 py-1.5 rounded-xl text-xs font-bold shrink-0">
                                Listo
                            </button>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto p-3 sm:p-6 bg-gray-50/50">
                        <div x-show="loadingMedia" class="text-center py-12 text-gray-400">
                            <i class="fas fa-spinner fa-spin text-3xl mb-2"></i>
                            <p class="text-xs">Cargando biblioteca...</p>
                        </div>
                        <div x-show="!loadingMedia && filteredMediaList.length === 0" class="text-center py-12 text-gray-400 text-xs">
                            No se encontraron imágenes.
                        </div>
                        <div x-show="!loadingMedia && filteredMediaList.length > 0"
                             class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                            <template x-for="item in filteredMediaList" :key="item.url">
                                <div @click.stop="selectMediaItem(item.url)"
                                     :class="mediaPickerTarget?.type === 'new-img' && newImages.some(n => n.url === item.url) ? 'ring-4 ring-brandLight border-brandDark' : 'border-gray-200'"
                                     class="cursor-pointer bg-white rounded-xl border overflow-hidden hover:shadow-md transition relative">
                                    <div class="aspect-square bg-gray-100 relative">
                                        <img :src="item.url" class="w-full h-full object-cover">
                                        <div x-show="mediaPickerTarget?.type === 'new-img' && newImages.some(n => n.url === item.url)"
                                             class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-brandDark text-white text-xs flex items-center justify-center">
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

<script type="application/json" id="cms-post-prompt-config"><?php echo json_encode($postPromptPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>

<?php if (! $__env->hasRenderedOnce('0feddf71-c1b9-4069-a6bb-da97c866bc07')): $__env->markAsRenderedOnce('0feddf71-c1b9-4069-a6bb-da97c866bc07'); ?>

<script>
function postPromptBuilderModal() {
    const STEP_ORDER = ['objetivo', 'estructura', 'multimedia', 'enlaces'];

    return {
        isOpen: false,
        mobileTab: 'form',
        stepTab: 'objetivo',
        rightTab: 'prompt',
        copied: false,

        cfg: {},
        workMode: 'create',
        topicTitle: '',
        selectedCategoryId: '',
        articleStyle: 'guia',
        articleLength: 'media',
        tone: 'profesional_cercano',
        seoKeyword: '',
        secondaryKeywords: '',
        audience: '',
        instructions: '',
        restrictions: '',

        // Opciones SEO incluidas en el prompt
        includeSeoBlock: true,
        seoAskTitle: true,
        seoAskSlug: true,
        seoAskOgPrompt: true,

        // Contenido actual leído del editor CodeMirror
        currentHtml: '',
        currentStats: { words: 0, headings: 0 },
        includeCurrentHtml: true,
        detectedImages: [],
        detectedVideos: [],

        // Extras editoriales
        editorialExtras: [
            { id: 'summary_box',    label: 'Puntos clave / Resumen inicial',   hint: 'Caja not-prose al inicio',      enabled: true },
            { id: 'toc',            label: 'Índice navegable (TOC)',           hint: 'Enlaces ancla a cada H2',       enabled: false },
            { id: 'tables',         label: 'Tabla comparativa / datos',        hint: 'En not-prose con scroll móvil', enabled: false },
            { id: 'examples',       label: 'Ejemplos / pasos prácticos',       hint: 'Aplicación real paso a paso',   enabled: true },
            { id: 'callouts',       label: 'Tips / advertencias destacadas',   hint: 'Recuadros de lectura rápida',   enabled: true },
            { id: 'faq',            label: 'FAQ acordeón (x-collapse)',        hint: 'Interactivo + not-prose',       enabled: true },
            { id: 'cta',            label: 'Banner CTA al cierre',             hint: 'Alto contraste + not-prose',    enabled: true },
            { id: 'catalog_bridge', label: 'Mención natural a Catálogo/Carrito', hint: 'Enlaza /catalogo o #carrito', enabled: false }
        ],

        // Marca y contacto
        includeBrandStyle: true,
        includeGlobalVoice: true,
        phones: [],
        includeEmail: false,
        contactEmail: '',

        // Multimedia nueva
        newImageUrl: '',
        newImageNote: '',
        newImages: [],
        newVideoUrl: '',
        newVideoTitle: '',
        newVideos: [],

        // Enlaces internos
        linkFilter: '',
        selectedLinks: [],

        // Pegar y aplicar respuesta
        pastedResponse: '',
        insertMode: 'replace',
        applySeoOnPaste: true,
        applyTitleOnPaste: false,
        applySlugOnPaste: false,

        // Biblioteca
        mediaPickerOpen: false,
        mediaPickerTarget: null,
        loadingMedia: false,
        mediaList: [],
        mediaSearch: '',

        draftSavedAt: null,
        _saveTimer: null,

        init() {
            try {
                this.cfg = JSON.parse(document.getElementById('cms-post-prompt-config').textContent || '{}');
            } catch (e) {
                this.cfg = {};
            }

            this.workMode = this.cfg.default_mode || 'create';
            this.phones = Array.isArray(this.cfg.phones) ? this.cfg.phones.map(p => ({ ...p })) : [];
            this.contactEmail = this.cfg.contact_email || '';
            this.includeEmail = false;
            this.seoAskSlug = !this.cfg.is_edit;

            this.loadDraft();
        },

        get modalHeading() {
            if (this.workMode === 'expand') return 'Prompt de Blog: Profundizar / Mejorar';
            if (this.workMode === 'snippet') return 'Prompt de Blog: Bloque / Sección Suelta';
            return 'Generador de Prompt para Blog (SEO)';
        },

        get draftStorageKey() {
            const suffix = this.cfg.is_edit ? ('edit_' + (this.cfg.post_id || 0)) : 'create';
            return 'cms_post_prompt_draft_t' + (this.cfg.tenant_id || 1) + '_' + suffix;
        },

        get hasCurrentHtml() {
            return (this.currentHtml || '').trim().length >= 30;
        },

        get activeExtrasCount() {
            return this.editorialExtras.filter(e => e.enabled).length;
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

        get filteredMediaList() {
            const q = (this.mediaSearch || '').trim().toLowerCase();
            if (!q) return this.mediaList;
            return this.mediaList.filter(i =>
                (i.name || '').toLowerCase().includes(q) || (i.url || '').toLowerCase().includes(q)
            );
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

        open() {
            this.hydrateFromEditor();
            this.inspectEditorContent();
            this.rightTab = 'prompt';
            this.mobileTab = 'form';
            this.isOpen = true;
        },

        openFromEvent(detail) {
            const d = detail || {};
            this.hydrateFromEditor();
            this.inspectEditorContent();
            if (d.mode && ['create', 'expand', 'snippet'].includes(d.mode)) {
                this.setWorkMode(d.mode);
            }
            if (d.stepTab && STEP_ORDER.includes(d.stepTab)) {
                this.stepTab = d.stepTab;
            }
            this.rightTab = 'prompt';
            this.mobileTab = 'form';
            this.isOpen = true;
        },

        hydrateFromEditor() {
            const titleEl = document.querySelector('input[name="title"]');
            if (titleEl && titleEl.value.trim() && !this.topicTitle.trim()) {
                this.topicTitle = titleEl.value.trim();
            }
            const catEl = document.querySelector('select[name="post_category_id"]');
            if (catEl && catEl.value && !this.selectedCategoryId) {
                this.selectedCategoryId = catEl.value;
            }
            this.applyTitleOnPaste = !(titleEl && titleEl.value.trim());
            const slugEl = document.querySelector('input[name="slug"]');
            this.applySlugOnPaste = !this.cfg.is_edit && !(slugEl && slugEl.value.trim());
        },

        readEditorHtml() {
            const ta = document.querySelector('textarea[name="content"]');
            if (ta && ta._cmInstance && typeof ta._cmInstance.getValue === 'function') {
                return ta._cmInstance.getValue();
            }
            if (window.editor && typeof window.editor.getValue === 'function') {
                return window.editor.getValue();
            }
            return ta ? (ta.value || '') : '';
        },

        inspectEditorContent() {
            const html = this.readEditorHtml();
            this.currentHtml = (html || '').trim();

            if (!this.currentHtml) {
                this.currentStats = { words: 0, headings: 0 };
                this.detectedImages = [];
                this.detectedVideos = [];
                return;
            }

            const cleaned = this.currentHtml
                .replace(/<!--[\s\S]*?-->/g, ' ')
                .replace(/<script[\s\S]*?<\/script>/gi, ' ')
                .replace(/<style[\s\S]*?<\/style>/gi, ' ');

            const doc = new DOMParser().parseFromString(cleaned, 'text/html');
            const bodyText = (doc.body ? doc.body.textContent : '').replace(/\s+/g, ' ').trim();
            this.currentStats = {
                words: bodyText ? bodyText.split(/\s+/).length : 0,
                headings: doc.querySelectorAll('h2, h3').length
            };

            const dImgs = [];
            Array.from(doc.querySelectorAll('img')).forEach((el, idx) => {
                const src = (el.getAttribute('src') || '').trim();
                if (!src) return;
                dImgs.push({
                    _uid: this.makeUid('pdimg_' + idx),
                    pos: idx + 1,
                    src,
                    alt: (el.getAttribute('alt') || '').trim(),
                    action: 'keep',
                    newUrl: ''
                });
            });
            this.detectedImages = dImgs;

            const dVids = [];
            let vp = 1;
            Array.from(doc.querySelectorAll('iframe')).forEach((el) => {
                const src = (el.getAttribute('src') || '').trim();
                if (/youtube\.com|youtu\.be|vimeo\.com|\.mp4|\.webm/i.test(src)) {
                    dVids.push({ _uid: this.makeUid('pdvid_' + vp), pos: vp++, src, action: 'keep', newUrl: '' });
                }
            });
            this.detectedVideos = dVids;
        },

        setWorkMode(mode) {
            this.workMode = mode;
            if (mode === 'snippet') {
                this.insertMode = 'append';
                this.includeSeoBlock = false;
            } else {
                this.insertMode = 'replace';
                this.includeSeoBlock = true;
            }
            this.scheduleSave();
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

        appendChip(snippet) {
            const clean = (this.instructions || '').trim();
            this.instructions = clean ? clean + '\n- ' + snippet : '- ' + snippet;
            this.scheduleSave();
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

        extractYouTubeId(url) {
            const clean = (url || '').trim();
            if (!clean) return '';
            const m = clean.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
            return m ? m[1] : '';
        },

        addNewImage() {
            const url = (this.newImageUrl || '').trim();
            if (!url) return;
            if (!this.newImages.some(i => (i.url || '').trim() === url)) {
                this.newImages.push({
                    _uid: this.makeUid('pimg'),
                    url,
                    note: (this.newImageNote || '').trim(),
                    alt: ''
                });
            }
            this.newImageUrl = '';
            this.newImageNote = '';
            this.scheduleSave();
        },

        addNewVideo() {
            const url = (this.newVideoUrl || '').trim();
            if (!url) return;
            this.newVideos.push({
                _uid: this.makeUid('pvid'),
                url,
                title: (this.newVideoTitle || '').trim()
            });
            this.newVideoUrl = '';
            this.newVideoTitle = '';
            this.scheduleSave();
        },

        async openMediaPickerFor(target) {
            this.mediaPickerTarget = target;
            this.mediaSearch = '';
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

        selectMediaItem(url) {
            const t = this.mediaPickerTarget;
            if (!t) return;

            if (t.type === 'replace-img' && this.detectedImages[t.idx]) {
                this.detectedImages[t.idx].newUrl = url;
                this.detectedImages[t.idx].action = 'replace';
                this.mediaPickerOpen = false;
            } else if (t.type === 'new-img') {
                const idx = this.newImages.findIndex(i => (i.url || '').trim() === url);
                if (idx > -1) {
                    this.newImages.splice(idx, 1);
                } else {
                    this.newImages.push({ _uid: this.makeUid('pimg'), url, note: '', alt: '' });
                }
                this.scheduleSave();
            }
        },

        getSelectedCategoryObj() {
            if (!this.selectedCategoryId) return null;
            return (this.cfg.categories || []).find(c => String(c.id) === String(this.selectedCategoryId)) || null;
        },

        get assembledPrompt() {
            const siteName = this.cfg.site_name || '[MARCA]';
            const siteDesc = (this.cfg.site_description || '').replace(/\.+$/, '');
            const cat = this.getSelectedCategoryObj();

            const styleMap = {
                guia: 'Guía práctica paso a paso, didáctica y orientada a resolver dudas reales.',
                comparativa: 'Comparativa detallada con criterios claros, pros/contras y recomendación honesta.',
                caso_exito: 'Caso de estudio: contexto inicial, estrategia paso a paso y aprendizajes.',
                noticias: 'Análisis de tendencias y novedades: qué cambió, impacto práctico y próximos pasos.',
                listicle: 'Listado numerado de claves/consejos de alto valor, directo y escaneable.',
                opinion: 'Análisis de experto con argumentos claros y recomendaciones accionables.'
            };
            const lengthMap = {
                corta: '700 a 900 palabras',
                media: '1,000 a 1,400 palabras',
                profunda: '1,600 a 2,300 palabras',
                pilar: '2,500 a 3,200 palabras (artículo pilar exhaustivo)'
            };
            const toneMap = {
                profesional_cercano: 'Profesional, cercano, claro y humano en español de México.',
                didactico: 'Didáctico, paciente y fácil de entender incluso para principiantes.',
                tecnico: 'Técnico, preciso y con autoridad en la materia.',
                comercial: 'Persuasivo, orientado a beneficios y conversión sin sonar exagerado.',
                ejecutivo: 'Sobrio, directo y enfocado en toma de decisiones B2B.'
            };

            const parts = [];

            if (this.workMode === 'expand') {
                parts.push(`Actúa como un Redactor SEO Senior y Editor Web experto en Tailwind CSS y Alpine.js 3.x para "${siteName}"${siteDesc ? ` (${siteDesc})` : ''}.`);
                parts.push('Tu tarea es PROFUNDIZAR, AMPLIAR y MEJORAR el artículo HTML base proporcionado abajo, respetando su tema, enlaces válidos e imágenes existentes que no se pidió eliminar.');
            } else if (this.workMode === 'snippet') {
                parts.push(`Actúa como un Diseñador Editorial Web experto en Tailwind CSS y Alpine.js 3.x para "${siteName}"${siteDesc ? ` (${siteDesc})` : ''}.`);
                parts.push('Tu tarea es crear ÚNICAMENTE UN BLOQUE / SECCIÓN HTML lista para insertar dentro de un artículo de blog existente.');
            } else {
                parts.push(`Actúa como un Redactor SEO Senior y Estratega de Contenido para "${siteName}"${siteDesc ? ` (${siteDesc})` : ''}.`);
                parts.push('Escribe el cuerpo completo en HTML limpio para un artículo de blog profesional y optimizado para buscadores.');
            }

            const dataLines = [];
            if (this.topicTitle.trim()) dataLines.push(`- Título / Tema principal: ${this.topicTitle.trim()}`);
            if (cat) dataLines.push(`- Categoría del blog: ${cat.name}${cat.description ? ' (' + cat.description + ')' : ''}`);
            if (this.workMode !== 'snippet') {
                dataLines.push(`- Formato editorial: ${styleMap[this.articleStyle] || styleMap.guia}`);
                dataLines.push(`- Extensión aproximada: ${lengthMap[this.articleLength] || lengthMap.media}`);
                dataLines.push(`- Tono de voz: ${toneMap[this.tone] || toneMap.profesional_cercano}`);
            }
            if (this.seoKeyword.trim()) dataLines.push(`- Palabra clave SEO principal: ${this.seoKeyword.trim()}`);
            if (this.secondaryKeywords.trim()) dataLines.push(`- Palabras clave secundarias / LSI: ${this.secondaryKeywords.trim()}`);
            if (this.audience.trim()) dataLines.push(`- Público objetivo / ubicación: ${this.audience.trim()}`);

            parts.push('=== DATOS DEL ARTÍCULO ===\n' + dataLines.join('\n'));

            if (this.includeGlobalVoice && (this.cfg.editorial_voice || '').trim()) {
                parts.push('=== GUÍA DE VOZ EDITORIAL GUARDADA EN EL CMS (referencia) ===\n' + this.cfg.editorial_voice.trim());
            }

            if (this.instructions.trim()) {
                parts.push('=== INSTRUCCIONES ESPECÍFICAS DEL USUARIO (PRIORIDAD ALTA) ===\n' + this.instructions.trim());
            }

            // Extras editoriales
            const extraDesc = {
                summary_box: 'Caja de "Puntos Clave / Resumen Ejecutivo" al inicio con class="not-prose ...".',
                toc: 'Índice / Tabla de contenidos al inicio con enlaces ancla (#id) hacia cada <h2>.',
                tables: 'Tabla comparativa o de resumen dentro de un contenedor responsive (`overflow-x-auto not-prose`).',
                examples: 'Ejemplos concretos o pasos accionables en cada sección importante (sin inventar clientes ni cifras falsas).',
                callouts: 'Recuadros breves de "Tip práctico" o "Importante" envueltos en `not-prose`.',
                faq: 'Sección de Preguntas Frecuentes (FAQ) al final con acordeón interactivo Alpine.js (`x-data="{ open: 0 }"`, `x-collapse`, `style="display: none;"`) envuelta en `not-prose`.',
                cta: 'Banner de Llamado a la Acción (CTA) al cierre con `class="not-prose ..."` y alto contraste invitando a contactar o cotizar.',
                catalog_bridge: 'Bloque o mención editorial enlazando de forma natural al catálogo (`/catalogo`) o carrito (`#carrito`) usando los enlaces reales indicados.'
            };
            const selectedExtras = this.editorialExtras.filter(e => e.enabled).map(e => '- ' + extraDesc[e.id]);
            if (selectedExtras.length > 0 && this.workMode !== 'snippet') {
                parts.push('=== ELEMENTOS EDITORIALES A INCLUIR ===\n' + selectedExtras.join('\n'));
            }

            // Paleta y contraste
            if (this.includeBrandStyle && this.cfg.contrast_rules) {
                let brandTxt = '=== PALETA Y CONTRASTE DEL SITIO (solo referencia; NO copies <link>, <script> ni <style>) ===\n';
                if (this.cfg.design_system) brandTxt += this.cfg.design_system + '\n';
                if (this.cfg.theme_heading_font) {
                    brandTxt += `- Tipografías activas: encabezados H1–H6 / .font-heading usan "${this.cfg.theme_heading_font}" (ya aplicado globalmente); contenido usa "${this.cfg.theme_font || 'Sans'}" (usa \`font-sans\` en algún h4–h6 pequeño si quieres que conserve la fuente de lectura).\n`;
                }
                brandTxt += this.cfg.contrast_rules;
                parts.push(brandTxt);
            }

            // Contacto para CTAs
            const cLines = [];
            this.phones.filter(p => p.use_call).forEach(p => cLines.push(`- Llamada (${p.label}): "${p.display}" -> href="${p.call_href}"`));
            this.phones.filter(p => p.use_wa).forEach(p => cLines.push(`- WhatsApp (${p.label}): "${p.display}" -> href="${p.wa_href}" (target="_blank" rel="noopener noreferrer")`));
            if (this.includeEmail && this.contactEmail.trim()) cLines.push(`- Correo: ${this.contactEmail.trim()} -> href="mailto:${this.contactEmail.trim()}"`);
            if (cLines.length > 0) {
                parts.push('=== DATOS DE CONTACTO REALES (para CTAs; NO inventes otros) ===\n' + cLines.join('\n'));
            }

            // Enlaces internos
            if (this.selectedLinks.length > 0) {
                const lLines = this.selectedLinks.map(l => `- ${l.label} (${l.group}): href="${l.url}"`);
                parts.push('=== ENLACES INTERNOS REALES DEL CMS (intégralos naturalmente con texto ancla útil) ===\n' + lLines.join('\n'));
            }

            // Cambios a imágenes/videos actuales
            if (this.workMode === 'expand') {
                const rImgs = this.detectedImages.filter(i => i.action === 'replace');
                const dImgs = this.detectedImages.filter(i => i.action === 'delete');
                const imgOps = [];
                rImgs.forEach(i => imgOps.push(`- REEMPLAZAR Imagen #${i.pos} ("${i.src}") por "${i.newUrl.trim() || '[NUEVA URL]'}"`));
                dImgs.forEach(i => imgOps.push(`- ELIMINAR Imagen #${i.pos} ("${i.src}") y su <figure>/contenedor`));
                if (imgOps.length > 0) parts.push('=== CAMBIOS A IMÁGENES ACTUALES ===\n' + imgOps.join('\n'));

                const rVids = this.detectedVideos.filter(v => v.action === 'replace');
                const dVids = this.detectedVideos.filter(v => v.action === 'delete');
                const vidOps = [];
                rVids.forEach(v => {
                    const ytId = this.extractYouTubeId(v.newUrl);
                    const dest = ytId ? `https://www.youtube.com/embed/${ytId}` : (v.newUrl.trim() || '[NUEVA URL]');
                    vidOps.push(`- REEMPLAZAR Video #${v.pos} ("${v.src}") por "${dest}"`);
                });
                dVids.forEach(v => vidOps.push(`- ELIMINAR Video #${v.pos} ("${v.src}")`));
                if (vidOps.length > 0) parts.push('=== CAMBIOS A VIDEOS ACTUALES ===\n' + vidOps.join('\n'));
            }

            // Nuevas imágenes
            const validNewImgs = this.newImages.filter(i => (i.url || '').trim());
            if (validNewImgs.length > 0) {
                const lines = validNewImgs.map((i, idx) => {
                    const extras = [];
                    if ((i.note || '').trim()) extras.push('Ubicación: ' + i.note.trim());
                    if ((i.alt || '').trim()) extras.push('alt="' + i.alt.trim() + '"');
                    return `${idx + 1}. ${i.url.trim()}${extras.length ? ' (' + extras.join(' | ') + ')' : ''}`;
                });
                parts.push('=== IMÁGENES REALES A INSERTAR EN EL ARTÍCULO (usa <figure class="not-prose my-8"> con <img ... class="w-full rounded-2xl object-cover shadow-sm" loading="lazy">; NO inventes URLs) ===\n' + lines.join('\n'));
            }

            // Nuevos videos YouTube
            const validNewVids = this.newVideos.filter(v => (v.url || '').trim());
            if (validNewVids.length > 0) {
                const lines = validNewVids.map((v, idx) => {
                    const ytId = this.extractYouTubeId(v.url);
                    const embed = ytId ? `https://www.youtube.com/embed/${ytId}` : v.url.trim();
                    return `${idx + 1}. iframe src="${embed}"${(v.title || '').trim() ? ' (Título / ubicación: ' + v.title.trim() + ')' : ''}`;
                });
                parts.push('=== VIDEOS REALES PARA INCRUSTAR (contenedores `not-prose my-8 aspect-video rounded-2xl overflow-hidden shadow-sm` con `loading="lazy" allowfullscreen`) ===\n' + lines.join('\n'));
            }

            if (this.restrictions.trim()) {
                parts.push('=== RESTRICCIONES (EVITAR) ===\n' + this.restrictions.trim());
            }

            // Reglas técnicas del CMS para Blog
            parts.push(`=== REGLAS TÉCNICAS ESTRICTAS PARA BLOG (TAILWIND TYPOGRAPHY \`prose\`) ===
1. NO incluyas \`<h1>\` (el layout ya imprime el título del artículo como H1), \`<!DOCTYPE>\`, \`<html>\`, \`<head>\`, \`<body>\`, \`<header>\`, \`<nav>\`, \`<footer>\`, \`<link>\`, \`<script>\`, \`<style>\` ni sintaxis Blade (\`@if\`, \`@foreach\`, \`{{ }}\`).
2. Usa HTML semántico limpio: \`<h2>\`, \`<h3>\`, \`<p>\`, \`<ul>\`, \`<ol>\`, \`<li>\`, \`<strong>\`, \`<blockquote>\`, \`<figure>\`.
3. En CUALQUIER caja de color, tarjeta, tabla comparativa, acordeón FAQ, galería, video o banner CTA agrega SIEMPRE la clase \`not-prose\` al contenedor principal para evitar que \`prose\` sobrescriba colores o agregue subrayados.
4. Plugins de Alpine.js YA cargados en el sitio (NO agregues CDN): \`x-collapse\`, \`x-intersect.once\`, \`x-trap.noscroll\` y \`x-mask\`. Todo elemento con \`x-show\` que inicie oculto debe llevar \`style="display: none;"\`.
5. No inventes URLs externas, testimonios falsos ni precios que no se hayan indicado.`);

            if (this.workMode === 'expand' && this.includeCurrentHtml && this.hasCurrentHtml) {
                parts.push('=== HTML ACTUAL DEL ARTÍCULO (BASE OBLIGATORIA) ===\n' + this.currentHtml);
            }

            // Formato de respuesta
            if (this.includeSeoBlock) {
                const jsonFields = [];
                if (this.seoAskTitle) jsonFields.push('  "title": "Título H1 optimizado y atractivo"');
                jsonFields.push('  "excerpt": "Resumen editorial de 2 líneas (140 a 190 car.) para tarjetas del blog"');
                jsonFields.push('  "meta_title": "50 a 60 caracteres, palabra clave al inicio"');
                jsonFields.push('  "meta_description": "135 a 155 caracteres persuasivos con llamado a la acción"');
                jsonFields.push('  "meta_keywords": "5 a 8 frases clave separadas por comas, en minúsculas"');
                if (this.seoAskSlug) jsonFields.push('  "slug": "url-amigable-en-minusculas-con-guiones"');
                if (this.seoAskOgPrompt) jsonFields.push('  "og_image_prompt": "Prompt en INGLÉS para imagen horizontal 16:9 (1200x630) sin texto incrustado"');

                parts.push(`=== FORMATO DE ENTREGA OBLIGATORIO (2 BLOQUES EXACTOS) ===
Entrega EXACTAMENTE estos dos bloques de código en orden, sin explicaciones extra:
1. Un bloque \`\`\`html ... \`\`\` con el cuerpo HTML listo para pegar.
2. Debajo, un bloque \`\`\`json ... \`\`\` con la información SEO lista para copiar/importar:
\`\`\`json
{
${jsonFields.join(',\n')}
}
\`\`\``);
            } else {
                parts.push('=== FORMATO DE ENTREGA ===\nDevuelve únicamente el código HTML dentro de un solo bloque ```html ... ```, sin explicaciones adicionales.');
            }

            return parts.join('\n\n');
        },

        get promptStats() {
            const text = this.assembledPrompt || '';
            const words = text.trim() ? text.trim().split(/\s+/).length : 0;
            return `${text.length.toLocaleString('es-MX')} car. · ~${words.toLocaleString('es-MX')} palabras`;
        },

        get parsedResponse() {
            const raw = (this.pastedResponse || '').trim();
            if (!raw) return { html: '', seo: null, seoCount: 0, warnings: [] };

            let html = '';
            let seo = null;
            const warnings = [];

            // 1. Extraer bloque ```html
            const htmlBlockMatch = raw.match(/```(?:html|htm)\s*\n?([\s\S]*?)```/i);
            if (htmlBlockMatch) {
                html = htmlBlockMatch[1].trim();
            }

            // 2. Extraer bloque ```json
            const jsonBlockMatch = raw.match(/```json\s*\n?([\s\S]*?)```/i);
            if (jsonBlockMatch) {
                try {
                    const obj = JSON.parse(jsonBlockMatch[1].trim());
                    if (obj && typeof obj === 'object' && !Array.isArray(obj)) seo = obj;
                } catch (e) {
                    warnings.push('Se detectó un bloque ```json, pero tiene un error de formato JSON.');
                }
            }

            // 3. Fallbacks cuando la IA no usó etiquetas de lenguaje
            if (!seo && !html) {
                const stripped = raw.replace(/^\s*```\w*\s*\n?/i, '').replace(/\n?\s*```\s*$/i, '').trim();
                if (stripped.startsWith('{') && stripped.endsWith('}')) {
                    try {
                        const obj = JSON.parse(stripped);
                        if (obj && typeof obj === 'object' && !Array.isArray(obj)) seo = obj;
                    } catch (e) {}
                } else if (/<(h2|h3|p|div|section|ul|ol|table|figure|blockquote)\b/i.test(stripped)) {
                    html = stripped;
                }
            }

            // 4. Fallback si devolvió metadatos en texto plano debajo del HTML
            if (!seo) {
                const metaObj = {};
                const patterns = [
                    { key: 'meta_title',       rx: /(?:meta\s*t[ií]tulo|meta\s*title)\s*[:\-]\s*(.+)/i },
                    { key: 'meta_description', rx: /(?:meta\s*descripci[oó]n|meta\s*description)\s*[:\-]\s*(.+)/i },
                    { key: 'excerpt',          rx: /(?:excerpt|resumen)\s*[:\-]\s*(.+)/i },
                    { key: 'meta_keywords',    rx: /(?:meta\s*keywords|palabras\s*clave|keywords)\s*[:\-]\s*(.+)/i },
                    { key: 'slug',             rx: /\bslug\s*[:\-]\s*([a-zA-Z0-9\-\/]+)/i }
                ];
                patterns.forEach(({ key, rx }) => {
                    const m = raw.match(rx);
                    if (m && m[1]) {
                        const val = m[1].replace(/^\*+|\*+$/g, '').trim();
                        if (val) metaObj[key] = val;
                    }
                });
                if (Object.keys(metaObj).length > 0) seo = metaObj;
            }

            // Validaciones sobre el HTML detectado
            if (html) {
                if (/<h1\b/i.test(html)) warnings.push('Incluye una etiqueta <h1>; en el blog el título ya se renderiza como H1.');
                if (/<!doctype\b|<html\b|<head\b|<body\b/i.test(html)) {
                    warnings.push('Contiene etiquetas de documento completo (<html>/<head>/<body>). Pega solo el cuerpo editorial.');
                }
                if (/@(if|foreach|php|include|extends)\b/.test(html) || /\{\{[\s\S]*?\}\}/.test(html)) {
                    warnings.push('Contiene sintaxis Blade (@if / {{ }}); este editor requiere HTML puro.');
                }
            }

            const allowedSeoKeys = ['title', 'excerpt', 'meta_title', 'meta_description', 'meta_keywords', 'slug', 'og_image_prompt'];
            const seoCount = seo
                ? allowedSeoKeys.filter(k => seo[k] !== undefined && String(seo[k] ?? '').trim() !== '').length
                : 0;

            return { html, seo, seoCount, warnings };
        },

        setField(selector, val) {
            const el = document.querySelector(selector);
            if (!el) return;
            el.value = val;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        },

        applyParsedResponse() {
            const parsed = this.parsedResponse;
            if (!parsed.html && parsed.seoCount === 0) return;

            if (parsed.html) {
                if (this.insertMode === 'replace') {
                    window.dispatchEvent(new CustomEvent('blog-content-set', { detail: { html: parsed.html } }));
                } else {
                    window.dispatchEvent(new CustomEvent('blog-content-insert', { detail: { html: parsed.html, mode: this.insertMode } }));
                }
            }

            if (this.applySeoOnPaste && parsed.seo) {
                const s = parsed.seo;
                if (this.applyTitleOnPaste && s.title && String(s.title).trim()) {
                    this.setField('input[name="title"]', String(s.title).trim());
                }
                if (s.excerpt && String(s.excerpt).trim()) {
                    this.setField('textarea[name="excerpt"]', String(s.excerpt).trim());
                }
                if (this.applySlugOnPaste && s.slug && String(s.slug).trim()) {
                    const cleanSlug = String(s.slug).trim().toLowerCase()
                        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                        .replace(/[^a-z0-9-]+/g, '-').replace(/^-+|-+$/g, '');
                    if (cleanSlug) this.setField('input[name="slug"]', cleanSlug);
                }

                // Notificar al panel SEO de Blog y propagar metadatos
                window.dispatchEvent(new CustomEvent('blog-seo-applied', {
                    detail: {
                        meta_title:       s.meta_title || '',
                        meta_description: s.meta_description || '',
                        meta_keywords:    Array.isArray(s.meta_keywords) ? s.meta_keywords.join(', ') : (s.meta_keywords || ''),
                        excerpt:          s.excerpt || '',
                        og_image_prompt:  s.og_image_prompt || '',
                        apply_slug:       false
                    }
                }));
            }

            this.pastedResponse = '';
            this.isOpen = false;
        },

        scheduleSave() {
            clearTimeout(this._saveTimer);
            this._saveTimer = setTimeout(() => this.saveDraft(), 400);
        },

        saveDraft() {
            try {
                const payload = {
                    workMode: this.workMode,
                    topicTitle: this.topicTitle,
                    selectedCategoryId: this.selectedCategoryId,
                    articleStyle: this.articleStyle,
                    articleLength: this.articleLength,
                    tone: this.tone,
                    seoKeyword: this.seoKeyword,
                    secondaryKeywords: this.secondaryKeywords,
                    audience: this.audience,
                    instructions: this.instructions,
                    restrictions: this.restrictions,
                    includeSeoBlock: this.includeSeoBlock,
                    seoAskTitle: this.seoAskTitle,
                    seoAskSlug: this.seoAskSlug,
                    seoAskOgPrompt: this.seoAskOgPrompt,
                    includeCurrentHtml: this.includeCurrentHtml,
                    includeBrandStyle: this.includeBrandStyle,
                    includeGlobalVoice: this.includeGlobalVoice,
                    enabledExtras: this.editorialExtras.filter(e => e.enabled).map(e => e.id),
                    newImages: this.newImages,
                    newVideos: this.newVideos,
                    selectedLinks: this.selectedLinks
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

                if (d.workMode && ['create', 'expand', 'snippet'].includes(d.workMode)) this.workMode = d.workMode;
                if (typeof d.topicTitle === 'string') this.topicTitle = d.topicTitle;
                if (typeof d.selectedCategoryId === 'string') this.selectedCategoryId = d.selectedCategoryId;
                if (d.articleStyle) this.articleStyle = d.articleStyle;
                if (d.articleLength) this.articleLength = d.articleLength;
                if (d.tone) this.tone = d.tone;
                if (typeof d.seoKeyword === 'string') this.seoKeyword = d.seoKeyword;
                if (typeof d.secondaryKeywords === 'string') this.secondaryKeywords = d.secondaryKeywords;
                if (typeof d.audience === 'string') this.audience = d.audience;
                if (typeof d.instructions === 'string') this.instructions = d.instructions;
                if (typeof d.restrictions === 'string') this.restrictions = d.restrictions;
                if (typeof d.includeSeoBlock === 'boolean') this.includeSeoBlock = d.includeSeoBlock;
                if (typeof d.seoAskTitle === 'boolean') this.seoAskTitle = d.seoAskTitle;
                if (typeof d.seoAskSlug === 'boolean') this.seoAskSlug = d.seoAskSlug;
                if (typeof d.seoAskOgPrompt === 'boolean') this.seoAskOgPrompt = d.seoAskOgPrompt;
                if (typeof d.includeCurrentHtml === 'boolean') this.includeCurrentHtml = d.includeCurrentHtml;
                if (typeof d.includeBrandStyle === 'boolean') this.includeBrandStyle = d.includeBrandStyle;
                if (typeof d.includeGlobalVoice === 'boolean') this.includeGlobalVoice = d.includeGlobalVoice;
                if (Array.isArray(d.enabledExtras)) {
                    this.editorialExtras.forEach(e => { e.enabled = d.enabledExtras.includes(e.id); });
                }
                if (Array.isArray(d.newImages)) this.newImages = d.newImages;
                if (Array.isArray(d.newVideos)) this.newVideos = d.newVideos;
                if (Array.isArray(d.selectedLinks)) this.selectedLinks = d.selectedLinks;
                this.draftSavedAt = Date.now();
            } catch (e) {}
        },

        resetDraft() {
            if (!confirm('¿Limpiar los campos del borrador de prompt? (No borra tu artículo ni tu Configuración Global).')) return;
            try { localStorage.removeItem(this.draftStorageKey); } catch (e) {}

            this.topicTitle = '';
            this.seoKeyword = '';
            this.secondaryKeywords = '';
            this.audience = '';
            this.instructions = '';
            this.restrictions = '';
            this.newImages = [];
            this.newVideos = [];
            this.selectedLinks = [];
            this.draftSavedAt = null;
        },

        async copyPrompt() {
            try {
                await navigator.clipboard.writeText(this.assembledPrompt);
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2500);
            } catch (e) {
                alert('No se pudo copiar automáticamente. Selecciona el texto y presiona Ctrl+C.');
            }
        }
    };
}
</script>

<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/posts/partials/post-prompt-modal.blade.php ENDPATH**/ ?>