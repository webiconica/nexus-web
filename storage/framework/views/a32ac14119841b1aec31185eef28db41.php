<?php
    $allSettings = \App\Models\Setting::pluck('value', 'key')->toArray();

    // 1. Sistema de Diseño (Google Fonts + tailwind.config + estilos de encabezados)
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

    // 2. Colores HEX activos, tipografías (contenido / encabezados) y reglas dinámicas de contraste (YIQ)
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

    $contrastSummary = implode("\n", [
        "- Sobre `bg-brandDark` ({$themeColors['brandDark']}): " . ($darkIsDark ? 'títulos `text-white` y párrafos `text-slate-300`.' : 'títulos `text-slate-900` y párrafos `text-slate-700`.'),
        "- Sobre `bg-brandBg` ({$themeColors['brandBg']}): " . ($bgIsDark ? 'títulos `text-white` y párrafos `text-slate-300` (NO `text-brandDark`).' : 'títulos `text-brandDark`/`text-slate-900` y párrafos `text-brandGray`/`text-slate-600`.'),
        "- Sobre botones/badges `bg-brandLight` ({$themeColors['brandLight']}): usa siempre `" . ($lightIsDark ? 'text-white' : 'text-slate-950') . "`.",
        $grayIsDark
            ? "- No uses `text-brandGray` sobre fondos oscuros (`bg-brandDark`, `bg-slate-900`, `bg-slate-950`" . ($bgIsDark ? ', `bg-brandBg`' : '') . "); usa `text-slate-300`."
            : "- En fondos claros prefiere `text-slate-600` o `text-slate-700` si `text-brandGray` queda pálido.",
        "- Declara explícitamente alto contraste (WCAG AA 4.5:1) en títulos, textos y botones.",
    ]);

    // 3. Turnstile por si el módulo contiene un <form>
    $turnstileCode = trim((string) ($allSettings['turnstile_widget_code'] ?? $allSettings['turnstile_code'] ?? ''));
    if ($turnstileCode === '') {
        $siteKey = trim((string) ($allSettings['turnstile_site_key'] ?? ''))
            ?: trim((string) config('services.turnstile.site_key', ''))
            ?: trim((string) env('TURNSTILE_SITE_KEY', ''));
        if ($siteKey !== '') {
            $turnstileCode = '<div class="cf-turnstile my-3" data-sitekey="' . e($siteKey) . '"></div>';
        }
    }

    $refineConfigPayload = [
        'site_name'          => $allSettings['site_name'] ?? config('app.name'),
        'design_system'      => $designSystem,
        'theme_font'         => $themeFont,
        'theme_heading_font' => $themeHeadingFont,
        'contrast_summary'   => $contrastSummary,
        'turnstile_code'     => $turnstileCode,
        'media_api_url'      => route('admin.media.api'),
    ];
?>

<?php if (! $__env->hasRenderedOnce('6074c51c-be01-49a2-91d0-7ea31d441aa3')): $__env->markAsRenderedOnce('6074c51c-be01-49a2-91d0-7ea31d441aa3'); ?>
<style>
    .mrp-backdrop {
        z-index: 115;
    }
    .mrp-submodal-backdrop {
        z-index: 125;
    }
    @media (min-width: 1024px) {
        .mrp-modal-shell {
            width: 100% !important;
            max-width: 92rem !important;
            height: 93dvh !important;
        }
        .mrp-body {
            display: grid !important;
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr) !important;
            grid-template-rows: minmax(0, 1fr) !important;
        }
        .mrp-left,
        .mrp-right {
            display: flex !important;
            flex-direction: column !important;
            min-width: 0 !important;
            min-height: 0 !important;
            width: 100% !important;
            height: 100% !important;
            overflow: hidden !important;
        }
        .mrp-dark-card {
            display: flex !important;
            flex-direction: column !important;
            flex: 1 1 0% !important;
            width: 100% !important;
            min-width: 0 !important;
            min-height: 0 !important;
            overflow: hidden !important;
        }
        .mrp-textarea {
            width: 100% !important;
            flex: 1 1 0% !important;
            min-height: 240px !important;
        }
    }
    @media (max-width: 1023px) {
        .mrp-textarea {
            width: 100%;
            min-height: 300px;
        }
    }
</style>
<?php endif; ?>

<div x-data="moduleRefinePromptModal()"
     x-init="init()"
     @open-module-prompt.window="openFromEvent($event.detail)"
     @keydown.escape.window="handleEscape()">

    <template x-teleport="body">
        <div x-show="isOpen" style="display: none;"
             @click.self="if(!mediaPickerOpen) close()"
             class="mrp-backdrop fixed inset-0 flex items-center justify-center bg-brandDark/80 backdrop-blur-sm p-2 sm:p-4 lg:p-5"
             x-transition>
            <div class="mrp-modal-shell bg-white rounded-2xl sm:rounded-3xl shadow-2xl w-full max-w-7xl h-[96dvh] sm:h-[93dvh] flex flex-col overflow-hidden border border-gray-100">

                <!-- Encabezado -->
                <div class="px-4 py-3 sm:px-6 sm:py-3.5 bg-brandDark text-white flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="hidden sm:flex w-10 h-10 rounded-2xl bg-amber-400/20 text-amber-300 items-center justify-center text-lg shrink-0">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-black text-sm sm:text-base lg:text-lg tracking-wide truncate">
                                Ajustar Módulo con Prompt (Sin gastar IA interna)
                            </h3>
                            <p class="text-[11px] sm:text-xs text-purple-200/80 truncate">
                                Módulo: <strong class="text-white" x-text="moduleTitle || 'Módulo seleccionado'"></strong>
                                <span x-show="cleanHtml">
                                    · <span x-text="detectedImages.length"></span> img · <span x-text="detectedVideos.length"></span> vid · <span x-text="detectedIcons.length"></span> íconos · <span x-text="detectedLinks.length"></span> enlaces
                                </span>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="close()"
                            class="text-purple-200 hover:text-white text-xl sm:text-2xl leading-none p-1.5 shrink-0"
                            title="Cerrar">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>

                <!-- Pestañas Móvil/Tablet -->
                <div class="lg:hidden px-3 py-2 bg-white border-b border-gray-200 flex items-center justify-between gap-2 shrink-0">
                    <div class="grid grid-cols-2 gap-1.5 flex-1 bg-gray-100 p-1 rounded-xl">
                        <button type="button" @click="mobilePane = 'config'"
                                :class="mobilePane === 'config' ? 'bg-brandDark text-white shadow-sm' : 'text-gray-600'"
                                class="py-1.5 px-2.5 rounded-lg text-xs font-bold transition">
                            <i class="fa-solid fa-sliders mr-1"></i> Guiar ajuste
                        </button>
                        <button type="button" @click="mobilePane = 'salida'"
                                :class="mobilePane === 'salida' ? 'bg-brandDark text-white shadow-sm' : 'text-gray-600'"
                                class="py-1.5 px-2.5 rounded-lg text-xs font-bold transition">
                            <i class="fa-solid fa-code mr-1"></i> Prompt / Pegar
                        </button>
                    </div>
                </div>

                <!-- Cuerpo en 2 columnas -->
                <div class="mrp-body flex-1 min-h-0 flex flex-col overflow-hidden bg-gray-50/60">

                    <!-- COLUMNA IZQUIERDA -->
                    <div :class="mobilePane === 'config' ? 'flex' : 'hidden'"
                         class="mrp-left flex-1 flex-col min-h-0 overflow-hidden">

                        <!-- Barra de pestañas izquierda -->
                        <div class="px-3 sm:px-5 pt-3 pb-2 bg-white border-b border-gray-200/80 shrink-0 overflow-x-auto">
                            <div class="flex items-center gap-1.5 min-w-max">
                                <button type="button" @click="activeTab = 'instrucciones'"
                                        :class="activeTab === 'instrucciones' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                    <span>1. Ajuste</span>
                                </button>

                                <button type="button" @click="activeTab = 'medios'"
                                        :class="activeTab === 'medios' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-images"></i>
                                    <span>2. Imágenes & Videos</span>
                                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black"
                                          :class="activeTab === 'medios' ? 'bg-white/20 text-white' : 'bg-white text-brandDark'"
                                          x-text="detectedImages.length + newImages.length + detectedVideos.length + newVideos.length"></span>
                                </button>

                                <button type="button" @click="activeTab = 'extras'"
                                        :class="activeTab === 'extras' ? 'bg-brandDark text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-icons"></i>
                                    <span>3. Íconos & Enlaces</span>
                                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black"
                                          :class="activeTab === 'extras' ? 'bg-white/20 text-white' : 'bg-white text-brandDark'"
                                          x-text="detectedIcons.length + detectedLinks.length"></span>
                                </button>
                            </div>
                        </div>

                        <!-- Contenido desplazable -->
                        <div class="flex-1 overflow-y-auto p-3 sm:p-5 space-y-4 min-h-0">

                            <!-- Aviso si se abrió sin HTML (modo pegar sección manualmente) -->
                            <div x-show="manualInputMode" style="display: none;"
                                 class="bg-amber-50 border border-amber-200 rounded-2xl p-4 space-y-2.5">
                                <label class="block text-xs font-black uppercase tracking-wider text-amber-900">
                                    Pega aquí el código HTML de la sección que quieres ajustar
                                </label>
                                <textarea x-model="manualRawHtml" rows="5"
                                          placeholder="<section> ... </section>"
                                          class="w-full px-3 py-2 bg-white rounded-xl border border-amber-200 font-mono text-xs focus:outline-none focus:border-amber-400"></textarea>
                                <div class="flex justify-end">
                                    <button type="button" @click="analyzeManualHtml()"
                                            class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition">
                                        <i class="fa-solid fa-magnifying-glass mr-1"></i> Analizar imágenes, íconos y enlaces
                                    </button>
                                </div>
                            </div>

                            <!-- ==================== TAB 1: AJUSTES Y REGLAS ==================== -->
                            <div x-show="activeTab === 'instrucciones'" class="space-y-4">

                                <!-- Qué tipo de módulo es (opcional) -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">
                                            ¿Qué tipo de módulo es? (Opcional — ayuda a dar contexto a la IA)
                                        </label>
                                        <input type="text" x-model="moduleLabel"
                                               placeholder="Ej. Tabla de precios, Quiénes somos, Galería de fotos, Hero, Servicios..."
                                               class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brandLight">
                                        <div class="flex flex-wrap gap-1.5 mt-2">
                                            <template x-for="preset in ['Tabla de precios', 'Quiénes somos', 'Galería de fotos', 'Servicios', 'Hero', 'Testimonios', 'FAQ', 'Formulario de contacto']" :key="preset">
                                                <button type="button" @click="moduleLabel = preset"
                                                        :class="moduleLabel === preset ? 'bg-brandDark text-white border-brandDark' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-purple-50 hover:text-brandDark'"
                                                        class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition"
                                                        x-text="preset"></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <!-- Instrucción principal + chips rápidos -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label class="block text-xs font-black uppercase tracking-wider text-brandDark">
                                            ¿Qué ajuste quieres realizar?
                                        </label>
                                        <button type="button" x-show="instruction.trim()" @click="instruction = ''"
                                                class="text-[11px] text-gray-400 hover:text-red-500 font-semibold">
                                            Limpiar texto
                                        </button>
                                    </div>

                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" @click="appendChip('Cambia únicamente los textos/precios indicados manteniendo el resto igual: ')"
                                                class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-[11px] font-bold transition">+ Textos / Precios</button>
                                        <button type="button" @click="appendChip('Agrega un nuevo plan/tarjeta siguiendo exactamente el mismo diseño de las existentes: ')"
                                                class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-[11px] font-bold transition">+ Agregar tarjeta/plan</button>
                                        <button type="button" @click="appendChip('Elimina el elemento indicado y reajusta las columnas del grid (grid-cols) para que quede equilibrado: ')"
                                                class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-[11px] font-bold transition">- Quitar elemento</button>
                                        <button type="button" @click="appendChip('Mejora el contraste de textos, botones y etiquetas sobre el fondo actual: ')"
                                                class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold transition">+ Contraste</button>
                                        <button type="button" @click="appendChip('Haz la sección un poco más compacta (reduce paddings verticales y espacios) sin perder legibilidad en móvil.')"
                                                class="px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 border border-gray-200 text-[11px] font-bold transition">+ Más compacta</button>
                                        <button type="button" @click="appendChip('Reorganiza el contenido para que en dispositivos móviles se vea limpio y bien espaciado.')"
                                                class="px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 border border-gray-200 text-[11px] font-bold transition">+ Ajustar móvil</button>
                                    </div>

                                    <textarea x-model="instruction" rows="4"
                                              placeholder="Ej. Mantén el diseño de la tabla de precios; actualiza el Plan Pro de $4,900 a $5,400 MXN, añade 'Soporte prioritario' y cambia el badge de 'Popular' a 'Más vendido'."
                                              class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brandLight leading-relaxed"></textarea>
                                </div>

                                <!-- Reglas de preservación -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-2.5">
                                    <label class="block text-xs font-bold uppercase text-gray-500">
                                        Reglas de protección del diseño y del CMS
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                        <label class="flex items-start gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                            <input type="checkbox" x-model="preserve.keepDesign" class="mt-0.5 rounded text-brandDark">
                                            <span><strong>Mantener diseño exacto</strong><span class="block text-[10px] text-gray-500">No cambies layout, sombras ni colores no mencionados.</span></span>
                                        </label>
                                        <label class="flex items-start gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                            <input type="checkbox" x-model="preserve.includeBrandColors" class="mt-0.5 rounded text-brandDark">
                                            <span><strong>Incluir paleta y contraste CMS</strong><span class="block text-[10px] text-gray-500">Envía reglas YIQ, fuentes y tailwind.config como referencia.</span></span>
                                        </label>
                                        <label class="flex items-start gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                            <input type="checkbox" x-model="preserve.keepAlpine" class="mt-0.5 rounded text-brandDark">
                                            <span><strong>Conservar Alpine.js y plugins</strong><span class="block text-[10px] text-gray-500">Respeta x-data, x-collapse, x-trap, x-intersect, x-mask.</span></span>
                                        </label>
                                        <label class="flex items-start gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                            <input type="checkbox" x-model="preserve.keepForms" class="mt-0.5 rounded text-brandDark">
                                            <span><strong>Proteger formulario CRM/Turnstile</strong><span class="block text-[10px] text-gray-500">No borres sendWhatsAppMessage, honeypot ni cf-turnstile.</span></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== TAB 2: IMÁGENES Y VIDEOS ==================== -->
                            <div x-show="activeTab === 'medios'" style="display: none;" class="space-y-4">

                                <!-- Imágenes ACTUALES detectadas en el HTML -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h4 class="text-xs font-black uppercase tracking-wider text-brandDark">
                                                Imágenes actuales detectadas en este módulo (<span x-text="detectedImages.length"></span>)
                                            </h4>
                                            <p class="text-[11px] text-gray-400">
                                                Marca cada imagen como <strong>Mantener</strong>, <strong>Cambiar</strong> o <strong>Eliminar</strong> (ej. elimina las imágenes 4, 5 y 6).
                                            </p>
                                        </div>
                                        <button type="button" x-show="detectedImages.some(i => i.action !== 'keep') || detectedVideos.some(v => v.action !== 'keep')"
                                                @click="resetMediaActions()"
                                                class="text-[11px] font-bold text-gray-500 hover:text-brandDark">
                                            Restaurar todas
                                        </button>
                                    </div>

                                    <div x-show="detectedImages.length === 0"
                                         class="p-4 text-center text-xs text-gray-400 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                        No se encontraron etiquetas <code class="font-mono"><img></code> dentro de este módulo.
                                    </div>

                                    <div class="space-y-2.5" x-show="detectedImages.length > 0">
                                        <template x-for="(img, idx) in detectedImages" :key="img._uid">
                                            <div class="p-3 rounded-xl border transition space-y-2.5"
                                                 :class="img.action === 'delete' ? 'bg-rose-50/80 border-rose-300' : (img.action === 'replace' ? 'bg-amber-50/70 border-amber-300' : 'bg-gray-50 border-gray-200')">
                                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                                    <div class="flex items-center gap-3 min-w-0">
                                                        <div class="relative w-14 h-14 rounded-xl overflow-hidden bg-white border border-gray-200 shrink-0">
                                                            <img :src="img.src" alt="" class="w-full h-full object-cover"
                                                                 :class="img.action === 'delete' ? 'opacity-40 grayscale' : ''">
                                                            <span class="absolute bottom-0.5 left-0.5 px-1.5 py-0.5 rounded bg-brandDark/90 text-white text-[9px] font-black"
                                                                  x-text="'#' + img.pos"></span>
                                                        </div>
                                                        <div class="min-w-0">
                                                            <div class="flex items-center gap-1.5">
                                                                <span class="text-xs font-bold text-gray-800 truncate" x-text="img.alt ? img.alt : ('Imagen #' + img.pos)"></span>
                                                                <span x-show="img.action === 'delete'" class="px-1.5 py-0.5 rounded bg-rose-600 text-white text-[9px] font-black uppercase">Eliminar</span>
                                                                <span x-show="img.action === 'replace'" class="px-1.5 py-0.5 rounded bg-amber-600 text-white text-[9px] font-black uppercase">Reemplazar</span>
                                                            </div>
                                                            <p class="text-[10px] font-mono text-gray-500 truncate max-w-[260px] sm:max-w-[380px]" x-text="img.src" :title="img.src"></p>
                                                        </div>
                                                    </div>

                                                    <div class="inline-flex bg-white p-1 rounded-xl border border-gray-200 shrink-0 self-start sm:self-center">
                                                        <button type="button" @click="img.action = 'keep'"
                                                                :class="img.action === 'keep' ? 'bg-slate-800 text-white' : 'text-gray-500 hover:bg-gray-100'"
                                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition">Mantener</button>
                                                        <button type="button" @click="img.action = 'replace'"
                                                                :class="img.action === 'replace' ? 'bg-amber-500 text-slate-950' : 'text-gray-500 hover:bg-amber-50'"
                                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition">Cambiar</button>
                                                        <button type="button" @click="img.action = 'delete'"
                                                                :class="img.action === 'delete' ? 'bg-rose-600 text-white' : 'text-gray-500 hover:bg-rose-50'"
                                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition">Eliminar</button>
                                                    </div>
                                                </div>

                                                <div x-show="img.action === 'replace'" style="display: none;"
                                                     class="grid grid-cols-1 sm:grid-cols-12 gap-2 pt-1 border-t border-amber-200/70">
                                                    <div class="sm:col-span-7 flex gap-1.5">
                                                        <input type="url" x-model="img.newUrl"
                                                               placeholder="Nueva URL de imagen (https://...)"
                                                               class="flex-1 min-w-0 px-3 py-1.5 bg-white rounded-lg border border-amber-300 text-xs font-mono focus:outline-none">
                                                        <button type="button" @click="openMediaPickerFor({ type: 'replace-img', idx: idx })"
                                                                class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-xs font-bold shrink-0"
                                                                title="Elegir de Biblioteca">
                                                            <i class="fa-solid fa-images"></i>
                                                        </button>
                                                    </div>
                                                    <input type="text" x-model="img.note"
                                                           placeholder="Nota (ej. nuevo alt, encuadre, posición...)"
                                                           class="sm:col-span-5 px-3 py-1.5 bg-white rounded-lg border border-amber-300 text-xs focus:outline-none">
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Agregar NUEVAS imágenes al módulo -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h4 class="text-xs font-black uppercase tracking-wider text-brandDark">
                                                Agregar nuevas imágenes a este módulo (<span x-text="newImages.length"></span>)
                                            </h4>
                                            <p class="text-[11px] text-gray-400">
                                                Ideal para galerías: agrega varias URLs y explica dónde insertarlas.
                                            </p>
                                        </div>
                                        <button type="button" @click="openMediaPickerFor({ type: 'new-img', idx: -1 })"
                                                class="inline-flex items-center gap-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold px-3 py-1.5 rounded-lg transition shrink-0">
                                            <i class="fas fa-images"></i> Elegir de Biblioteca
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                                        <input type="url" x-model="newImageUrl" placeholder="Pega URL (https://...)"
                                               @keydown.enter.prevent="addNewImage()"
                                               class="sm:col-span-5 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        <input type="text" x-model="newImageNote" placeholder="Dónde ponerla (ej. Al final de la galería)"
                                               @keydown.enter.prevent="addNewImage()"
                                               class="sm:col-span-4 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                        <button type="button" @click="addNewImage()"
                                                class="sm:col-span-3 px-3 py-2 bg-brandDark hover:bg-brandLight hover:text-brandDark text-white rounded-xl text-xs font-bold transition">
                                            + Agregar
                                        </button>
                                    </div>

                                    <div class="space-y-2" x-show="newImages.length > 0" style="display: none;">
                                        <template x-for="(nimg, idx) in newImages" :key="nimg._uid">
                                            <div class="p-2.5 bg-emerald-50/70 rounded-xl border border-emerald-200 flex items-center gap-2.5">
                                                <img :src="nimg.url" alt="" class="w-10 h-10 rounded-lg object-cover border border-emerald-200 shrink-0 bg-white">
                                                <div class="flex-1 min-w-0 grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                                    <input type="url" x-model="nimg.url" class="px-2.5 py-1 bg-white rounded-lg border border-emerald-200 text-[11px] font-mono">
                                                    <input type="text" x-model="nimg.note" placeholder="Ubicación / alt (ej. Tarjeta nueva #4)" class="px-2.5 py-1 bg-white rounded-lg border border-emerald-200 text-[11px]">
                                                </div>
                                                <button type="button" @click="newImages.splice(idx, 1)" class="text-rose-500 hover:text-rose-700 p-1.5">
                                                    <i class="fa-solid fa-trash-alt text-xs"></i>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Videos detectados y nuevos -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <h4 class="text-xs font-black uppercase tracking-wider text-brandDark">
                                        Videos actuales (<span x-text="detectedVideos.length"></span>) y nuevos (<span x-text="newVideos.length"></span>)
                                    </h4>

                                    <template x-for="(vid, idx) in detectedVideos" :key="vid._uid">
                                        <div class="p-3 rounded-xl border space-y-2"
                                             :class="vid.action === 'delete' ? 'bg-rose-50/80 border-rose-300' : (vid.action === 'replace' ? 'bg-amber-50/70 border-amber-300' : 'bg-gray-50 border-gray-200')">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="min-w-0 flex items-center gap-2">
                                                    <span class="px-2 py-0.5 rounded bg-brandDark text-white text-[10px] font-bold" x-text="'Video #' + vid.pos"></span>
                                                    <span class="text-[11px] font-mono text-gray-600 truncate max-w-[260px]" x-text="vid.src"></span>
                                                </div>
                                                <div class="inline-flex bg-white p-1 rounded-xl border border-gray-200 shrink-0">
                                                    <button type="button" @click="vid.action = 'keep'" :class="vid.action === 'keep' ? 'bg-slate-800 text-white' : 'text-gray-500'" class="px-2 py-0.5 rounded text-[10px] font-bold">Mantener</button>
                                                    <button type="button" @click="vid.action = 'replace'" :class="vid.action === 'replace' ? 'bg-amber-500 text-slate-950' : 'text-gray-500'" class="px-2 py-0.5 rounded text-[10px] font-bold">Cambiar</button>
                                                    <button type="button" @click="vid.action = 'delete'" :class="vid.action === 'delete' ? 'bg-rose-600 text-white' : 'text-gray-500'" class="px-2 py-0.5 rounded text-[10px] font-bold">Eliminar</button>
                                                </div>
                                            </div>
                                            <div x-show="vid.action === 'replace'" style="display: none;" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                <input type="url" x-model="vid.newUrl" placeholder="Nuevo enlace YouTube o MP4..." class="px-3 py-1.5 bg-white rounded-lg border border-amber-300 text-xs font-mono">
                                                <input type="text" x-model="vid.note" placeholder="Título o nota opcional" class="px-3 py-1.5 bg-white rounded-lg border border-amber-300 text-xs">
                                            </div>
                                        </div>
                                    </template>

                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 pt-1">
                                        <input type="url" x-model="newVideoUrl" placeholder="Agregar video YouTube (https://...)"
                                               @keydown.enter.prevent="addNewVideo()"
                                               class="sm:col-span-5 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs">
                                        <input type="text" x-model="newVideoTitle" placeholder="Título o dónde colocarlo"
                                               @keydown.enter.prevent="addNewVideo()"
                                               class="sm:col-span-4 px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs">
                                        <button type="button" @click="addNewVideo()"
                                                class="sm:col-span-3 px-3 py-2 bg-gray-800 hover:bg-brandDark text-white rounded-xl text-xs font-bold">
                                            + Video
                                        </button>
                                    </div>

                                    <div class="space-y-1.5" x-show="newVideos.length > 0" style="display: none;">
                                        <template x-for="(nv, idx) in newVideos" :key="nv._uid">
                                            <div class="p-2 bg-emerald-50/70 border border-emerald-200 rounded-xl flex items-center justify-between gap-2 text-xs">
                                                <div class="truncate">
                                                    <i class="fab fa-youtube text-red-600 mr-1.5"></i>
                                                    <strong x-show="nv.title" x-text="nv.title + ' — '"></strong>
                                                    <span class="font-mono text-[11px] text-gray-600" x-text="nv.url"></span>
                                                </div>
                                                <button type="button" @click="newVideos.splice(idx, 1)" class="text-rose-500 p-1"><i class="fa-solid fa-times"></i></button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== TAB 3: ÍCONOS Y ENLACES ==================== -->
                            <div x-show="activeTab === 'extras'" style="display: none;" class="space-y-4">

                                <!-- Íconos FontAwesome detectados -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <h4 class="text-xs font-black uppercase tracking-wider text-brandDark">
                                        Íconos FontAwesome detectados (<span x-text="detectedIcons.length"></span>)
                                    </h4>
                                    <div x-show="detectedIcons.length === 0" class="text-xs text-gray-400 italic">
                                        No se detectaron íconos FontAwesome en este módulo.
                                    </div>
                                    <div class="space-y-2 max-h-64 overflow-y-auto pr-1" x-show="detectedIcons.length > 0">
                                        <template x-for="(ic, idx) in detectedIcons" :key="ic._uid">
                                            <div class="p-2.5 rounded-xl border bg-gray-50 border-gray-200 flex flex-col sm:flex-row sm:items-center gap-2">
                                                <div class="flex items-center gap-2.5 sm:w-52 shrink-0 min-w-0">
                                                    <div class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-brandDark shrink-0">
                                                        <i :class="ic.cls"></i>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <span class="block text-[10px] font-bold text-gray-500" x-text="'Ícono #' + ic.pos"></span>
                                                        <span class="block text-[10px] font-mono text-gray-600 truncate" x-text="ic.cls"></span>
                                                    </div>
                                                </div>
                                                <select x-model="ic.action" class="px-2 py-1.5 bg-white rounded-lg border border-gray-200 text-[11px] font-semibold sm:w-32">
                                                    <option value="keep">Mantener</option>
                                                    <option value="change">Otro ícono</option>
                                                    <option value="to-image">Cambiar a foto</option>
                                                </select>
                                                <div x-show="ic.action === 'change'" class="flex-1 min-w-0">
                                                    <input type="text" x-model="ic.replacement" placeholder="Ej. fa-solid fa-paw o describe el ícono"
                                                           class="w-full px-2.5 py-1.5 bg-white rounded-lg border border-amber-300 text-xs">
                                                </div>
                                                <div x-show="ic.action === 'to-image'" class="flex-1 min-w-0 flex gap-1.5">
                                                    <input type="url" x-model="ic.replacement" placeholder="URL de la foto..."
                                                           class="flex-1 min-w-0 px-2.5 py-1.5 bg-white rounded-lg border border-amber-300 text-xs font-mono">
                                                    <button type="button" @click="openMediaPickerFor({ type: 'icon-to-img', idx: idx })"
                                                            class="px-2 py-1.5 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg text-xs">
                                                        <i class="fa-solid fa-images"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Enlaces / Botones detectados -->
                                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm space-y-3">
                                    <h4 class="text-xs font-black uppercase tracking-wider text-brandDark">
                                        Botones y Enlaces detectados (<span x-text="detectedLinks.length"></span>)
                                    </h4>
                                    <div x-show="detectedLinks.length === 0" class="text-xs text-gray-400 italic">
                                        No se detectaron etiquetas <code class="font-mono"><a href></code> en este módulo.
                                    </div>
                                    <div class="space-y-2 max-h-64 overflow-y-auto pr-1" x-show="detectedLinks.length > 0">
                                        <template x-for="(ln, idx) in detectedLinks" :key="ln._uid">
                                            <div class="p-2.5 rounded-xl border bg-gray-50 border-gray-200 space-y-2">
                                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                                    <div class="min-w-0 truncate">
                                                        <span class="font-bold text-brandDark" x-text="'#' + ln.pos + ' ' + (ln.text || '(sin texto)')"></span>
                                                        <span class="font-mono text-gray-500 ml-1.5" x-text="'→ ' + ln.href"></span>
                                                    </div>
                                                    <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-gray-600 cursor-pointer">
                                                        <input type="checkbox" x-model="ln.changed" class="rounded text-brandDark">
                                                        Modificar
                                                    </label>
                                                </div>
                                                <div x-show="ln.changed" style="display: none;" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    <input type="text" x-model="ln.newText" placeholder="Nuevo texto del botón/enlace"
                                                           class="px-2.5 py-1.5 bg-white rounded-lg border border-amber-300 text-xs">
                                                    <input type="text" x-model="ln.newHref" placeholder="Nuevo href (tel:, wa.me, /ruta, #contacto)"
                                                           class="px-2.5 py-1.5 bg-white rounded-lg border border-amber-300 text-xs font-mono">
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- COLUMNA DERECHA: Prompt / Pegar HTML resultante -->
                    <div :class="mobilePane === 'salida' ? 'flex' : 'hidden'"
                         class="mrp-right flex-1 flex-col p-3 sm:p-5 lg:border-l border-gray-200/80 min-h-0 overflow-hidden">
                        <div class="mrp-dark-card bg-slate-950 text-slate-100 rounded-2xl p-4 sm:p-5 flex flex-col flex-1 min-h-0 border border-slate-800 shadow-lg space-y-3">

                            <!-- Selector Prompt / Pegar resultado -->
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-800 shrink-0">
                                <div class="inline-flex bg-slate-900 p-1 rounded-xl border border-slate-800 shrink-0">
                                    <button type="button" @click="rightTab = 'prompt'"
                                            :class="rightTab === 'prompt' ? 'bg-brandLight text-slate-950 font-black' : 'text-slate-400 hover:text-white font-semibold'"
                                            class="px-3 py-1.5 rounded-lg text-[11px] whitespace-nowrap transition">
                                        1. Prompt
                                    </button>
                                    <button type="button" @click="rightTab = 'pegar'"
                                            :class="rightTab === 'pegar' ? 'bg-emerald-500 text-slate-950 font-black' : 'text-slate-400 hover:text-white font-semibold'"
                                            class="px-3 py-1.5 rounded-lg text-[11px] whitespace-nowrap transition">
                                        2. Pegar HTML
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
                                          class="mrp-textarea w-full flex-1 bg-slate-900/90 text-slate-200 font-mono text-xs leading-relaxed p-3.5 rounded-xl border border-slate-800 focus:outline-none resize-none"></textarea>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400 shrink-0">
                                    <span class="whitespace-nowrap" x-text="promptStats"></span>
                                    <button type="button" @click="rightTab = 'pegar'" class="text-emerald-400 hover:text-emerald-300 font-bold whitespace-nowrap">
                                        ¿Ya tienes la respuesta? Pegar HTML →
                                    </button>
                                </div>
                            </div>

                            <!-- Vista 2: Pegar HTML y reemplazar solo este módulo -->
                            <div x-show="rightTab === 'pegar'" style="display: none;" class="flex-1 flex flex-col min-w-0 min-h-0 space-y-2.5">
                                <p class="text-[11px] text-slate-300 leading-relaxed shrink-0">
                                    Pega aquí el bloque HTML que te devolvió la IA externa. Se limpiarán marcas <code class="text-amber-300">```html</code> y se reemplazará <strong>únicamente este módulo</strong>.
                                </p>

                                <textarea x-model="pastedHtml"
                                          placeholder="<section> ... </section>"
                                          class="mrp-textarea w-full flex-1 bg-slate-900/90 text-emerald-100 font-mono text-xs leading-relaxed p-3.5 rounded-xl border border-slate-700 focus:outline-none focus:border-emerald-500 resize-none"></textarea>

                                <!-- Avisos automáticos de validación -->
                                <div x-show="pasteWarnings.length > 0" style="display: none;"
                                     class="p-2.5 rounded-xl bg-amber-500/15 border border-amber-400/40 text-amber-200 text-[11px] space-y-1 shrink-0">
                                    <div class="font-bold"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Revisa antes de aplicar:</div>
                                    <template x-for="(warn, wIdx) in pasteWarnings" :key="wIdx">
                                        <div x-text="'• ' + warn"></div>
                                    </template>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="applyPastedHtml()"
                                            :disabled="!pastedHtml.trim()"
                                            class="flex-1 py-2.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-40 text-slate-950 text-xs font-black uppercase tracking-wider transition flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-check"></i>
                                        <span x-text="canAutoReplace ? 'Reemplazar solo este módulo' : 'Copiar HTML limpio'"></span>
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </div>

            <!-- Sub-Modal: Biblioteca de Medios -->
            <div x-show="mediaPickerOpen" style="display: none;"
                 @click.self.stop="mediaPickerOpen = false"
                 class="mrp-submodal-backdrop fixed inset-0 flex items-center justify-center bg-black/75 p-2 sm:p-4">
                <div @click.stop
                     class="bg-white rounded-2xl sm:rounded-3xl shadow-2xl w-full max-w-4xl h-[85dvh] sm:h-[76dvh] flex flex-col overflow-hidden">
                    <div class="px-4 py-3 sm:px-6 sm:py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-2 bg-gray-50 shrink-0">
                        <div>
                            <h4 class="font-bold text-brandDark uppercase tracking-wider text-xs sm:text-sm">
                                <i class="fas fa-images mr-1.5"></i> Biblioteca de Medios
                            </h4>
                            <p class="text-[11px] text-gray-500"
                               x-text="mediaPickerTarget?.type === 'new-img' ? 'Marca una o varias imágenes para agregarlas.' : 'Haz clic en la imagen que quieres usar como reemplazo.'"></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="mediaSearch" placeholder="Buscar..."
                                   class="w-36 sm:w-48 px-3 py-1.5 bg-white border border-gray-200 rounded-xl text-xs focus:outline-none">
                            <button type="button" @click.stop="mediaPickerOpen = false"
                                    class="bg-brandDark text-white px-4 py-1.5 rounded-xl text-xs font-bold">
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
                                     :class="mediaPickerTarget?.type === 'new-img' && newImages.some(n => (n.url || '').trim() === item.url) ? 'ring-4 ring-brandLight border-brandDark' : 'border-gray-200'"
                                     class="cursor-pointer bg-white rounded-xl border overflow-hidden hover:shadow-md transition relative">
                                    <div class="aspect-square bg-gray-100 relative">
                                        <img :src="item.url" class="w-full h-full object-cover">
                                        <div x-show="mediaPickerTarget?.type === 'new-img' && newImages.some(n => (n.url || '').trim() === item.url)"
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

<script type="application/json" id="cms-module-refine-config"><?php echo json_encode($refineConfigPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?></script>

<?php if (! $__env->hasRenderedOnce('c419b379-2988-48a0-bc61-3c5365e8b3ec')): $__env->markAsRenderedOnce('c419b379-2988-48a0-bc61-3c5365e8b3ec'); ?>

<script>
function moduleRefinePromptModal() {
    return {
        isOpen: false,
        mobilePane: 'config',
        activeTab: 'instrucciones',
        rightTab: 'prompt',
        copied: false,

        cfg: {},
        targetIndex: null,
        sourceKey: null,
        moduleTitle: '',
        moduleLabel: '',
        wrapperStart: '',
        wrapperEnd: '',
        cleanHtml: '',

        manualInputMode: false,
        manualRawHtml: '',

        instruction: '',
        preserve: {
            keepDesign: true,
            includeBrandColors: true,
            keepAlpine: true,
            keepForms: true
        },

        detectedImages: [],
        newImages: [],
        newImageUrl: '',
        newImageNote: '',

        detectedVideos: [],
        newVideos: [],
        newVideoUrl: '',
        newVideoTitle: '',

        detectedIcons: [],
        detectedLinks: [],

        pastedHtml: '',

        mediaPickerOpen: false,
        mediaPickerTarget: null,
        loadingMedia: false,
        mediaList: [],
        mediaSearch: '',

        init() {
            try {
                this.cfg = JSON.parse(document.getElementById('cms-module-refine-config').textContent || '{}');
            } catch (e) {
                this.cfg = {};
            }
        },

        makeUid(prefix) {
            return prefix + '_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
        },

        openFromEvent(detail) {
            const d = detail || {};
            this.targetIndex = typeof d.index === 'number' ? d.index : null;
            this.sourceKey = d.sourceKey || null;
            this.moduleTitle = d.title || '';
            this.moduleLabel = d.label || '';
            this.instruction = '';
            this.pastedHtml = '';
            this.newImages = [];
            this.newImageUrl = '';
            this.newImageNote = '';
            this.newVideos = [];
            this.newVideoUrl = '';
            this.newVideoTitle = '';
            this.mediaSearch = '';
            this.activeTab = d.focusTab || 'instrucciones';
            this.rightTab = 'prompt';
            this.mobilePane = 'config';
            this.copied = false;

            const raw = (d.html || '').trim();
            if (!raw) {
                this.manualInputMode = true;
                this.manualRawHtml = '';
                this.wrapperStart = '';
                this.wrapperEnd = '';
                this.cleanHtml = '';
                this.clearDetected();
            } else {
                this.manualInputMode = false;
                this.extractAndInspect(raw);
            }

            this.isOpen = true;
        },

        close() {
            this.mediaPickerOpen = false;
            this.isOpen = false;
        },

        handleEscape() {
            if (!this.isOpen) return;
            if (this.mediaPickerOpen) {
                this.mediaPickerOpen = false;
            } else {
                this.close();
            }
        },

        analyzeManualHtml() {
            const raw = (this.manualRawHtml || '').trim();
            if (!raw) return;
            this.extractAndInspect(raw);
            this.manualInputMode = false;
        },

        extractAndInspect(rawHtml) {
            const wrapperRegex = /^\s*(<!--\s*\[MODULO:[\s\S]*?\]\s*-->)\s*([\s\S]*?)\s*(<!--\s*\[\/MODULO\]\s*-->)\s*$/i;
            const m = rawHtml.match(wrapperRegex);
            if (m) {
                this.wrapperStart = m[1];
                this.cleanHtml = m[2].trim();
                this.wrapperEnd = m[3];
            } else {
                this.wrapperStart = '';
                this.cleanHtml = rawHtml.trim();
                this.wrapperEnd = '';
            }
            this.inspectHtml(this.cleanHtml);
        },

        clearDetected() {
            this.detectedImages = [];
            this.detectedVideos = [];
            this.detectedIcons = [];
            this.detectedLinks = [];
        },

        inspectHtml(html) {
            this.clearDetected();
            if (!html) return;

            const doc = new DOMParser().parseFromString(html, 'text/html');

            // 1. Imágenes (orden posicional consecutivo #1, #2, ...)
            Array.from(doc.querySelectorAll('img')).forEach((el, idx) => {
                const src = (el.getAttribute('src') || '').trim();
                if (!src) return;
                this.detectedImages.push({
                    _uid: this.makeUid('dimg_' + idx),
                    pos: this.detectedImages.length + 1,
                    src,
                    alt: (el.getAttribute('alt') || '').trim(),
                    action: 'keep',
                    newUrl: '',
                    note: ''
                });
            });

            // 2. Videos (iframe / video)
            let vidPos = 1;
            Array.from(doc.querySelectorAll('iframe')).forEach((el) => {
                const src = (el.getAttribute('src') || '').trim();
                if (!src) return;
                if (/youtube\.com|youtu\.be|vimeo\.com|\.mp4|\.webm/i.test(src)) {
                    this.detectedVideos.push({
                        _uid: this.makeUid('dvid_' + vidPos),
                        pos: vidPos++,
                        kind: 'iframe',
                        src,
                        action: 'keep',
                        newUrl: '',
                        note: ''
                    });
                }
            });
            Array.from(doc.querySelectorAll('video')).forEach((el) => {
                const src = (el.getAttribute('src') || el.querySelector('source')?.getAttribute('src') || '').trim();
                if (!src) return;
                this.detectedVideos.push({
                    _uid: this.makeUid('dvid_' + vidPos),
                    pos: vidPos++,
                    kind: 'video',
                    src,
                    action: 'keep',
                    newUrl: '',
                    note: ''
                });
            });

            // 3. Íconos FontAwesome (filtrar antes de limitar a 40)
            Array.from(doc.querySelectorAll('i'))
                .filter((el) => /\bfa-/.test((el.getAttribute('class') || '').trim()))
                .slice(0, 40)
                .forEach((el, idx) => {
                    const cls = (el.getAttribute('class') || '').trim();
                    this.detectedIcons.push({
                        _uid: this.makeUid('dic_' + idx),
                        pos: this.detectedIcons.length + 1,
                        cls,
                        action: 'keep',
                        replacement: ''
                    });
                });

            // 4. Enlaces / Botones
            Array.from(doc.querySelectorAll('a[href]')).slice(0, 30).forEach((el, idx) => {
                const href = (el.getAttribute('href') || '').trim();
                const text = (el.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 60);
                this.detectedLinks.push({
                    _uid: this.makeUid('dln_' + idx),
                    pos: this.detectedLinks.length + 1,
                    text,
                    href,
                    changed: false,
                    newText: text,
                    newHref: href
                });
            });
        },

        resetMediaActions() {
            this.detectedImages.forEach(i => { i.action = 'keep'; i.newUrl = ''; i.note = ''; });
            this.detectedVideos.forEach(v => { v.action = 'keep'; v.newUrl = ''; v.note = ''; });
        },

        appendChip(snippet) {
            const current = (this.instruction || '').trim();
            this.instruction = current ? current + '\n- ' + snippet : '- ' + snippet;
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
                this.newImages.push({ _uid: this.makeUid('nimg'), url, note: (this.newImageNote || '').trim() });
            }
            this.newImageUrl = '';
            this.newImageNote = '';
        },

        addNewVideo() {
            const url = (this.newVideoUrl || '').trim();
            if (!url) return;
            this.newVideos.push({ _uid: this.makeUid('nvid'), url, title: (this.newVideoTitle || '').trim() });
            this.newVideoUrl = '';
            this.newVideoTitle = '';
        },

        get filteredMediaList() {
            const q = (this.mediaSearch || '').trim().toLowerCase();
            if (!q) return this.mediaList;
            return this.mediaList.filter(i => (i.name || '').toLowerCase().includes(q) || (i.url || '').toLowerCase().includes(q));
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
            } else if (t.type === 'icon-to-img' && this.detectedIcons[t.idx]) {
                this.detectedIcons[t.idx].replacement = url;
                this.detectedIcons[t.idx].action = 'to-image';
                this.mediaPickerOpen = false;
            } else if (t.type === 'new-img') {
                const exists = this.newImages.findIndex(i => (i.url || '').trim() === url);
                if (exists > -1) {
                    this.newImages.splice(exists, 1);
                } else {
                    this.newImages.push({ _uid: this.makeUid('nimg'), url, note: '' });
                }
            }
        },

        get canAutoReplace() {
            return this.targetIndex !== null && !this.manualInputMode;
        },

        get cleanedPastedHtml() {
            return (this.pastedHtml || '')
                .replace(/^\s*```(?:html)?\s*\n?/i, '')
                .replace(/\n?\s*```\s*$/i, '')
                .trim();
        },

        get pasteWarnings() {
            const out = [];
            const html = this.cleanedPastedHtml;
            if (!html) return out;
            const lc = html.toLowerCase();

            if (lc.includes('<!doctype') || lc.includes('<html') || lc.includes('<head') || lc.includes('<body')) {
                out.push('Contiene etiquetas de documento completo (<html>/<head>/<body>). Pega solo la <section>.');
            }
            if (lc.includes('<header') || lc.includes('<footer')) {
                out.push('Contiene <header> o <footer>; el CMS ya los inyecta globalmente.');
            }
            if (/<style\b|<link\b[^>]*fonts\.googleapis|<script\b[^>]*>[\s\S]*?tailwind\.config/i.test(html)) {
                out.push('Contiene <style>, <link> de fuentes o <script> tailwind.config; el layout global ya los inyecta.');
            }
            if (/@(if|foreach|php|include|extends)\b/.test(html) || /\{\{[\s\S]*?\}\}/.test(html)) {
                out.push('Contiene sintaxis Blade (@if / {{ }}); este editor requiere HTML puro.');
            }
            if (this.cleanHtml.includes('sendWhatsAppMessage') && !html.includes('sendWhatsAppMessage')) {
                out.push('El módulo original tenía sendWhatsAppMessage($event) y el nuevo HTML no lo incluye.');
            }
            if (this.cleanHtml.includes('cf-turnstile') && !html.includes('cf-turnstile')) {
                out.push('El módulo original tenía Cloudflare Turnstile y el nuevo HTML lo omitió.');
            }
            return out;
        },

        get assembledPrompt() {
            const siteName = this.cfg.site_name || 'el sitio web';
            const labelText = this.moduleLabel.trim()
                ? `el módulo de **${this.moduleLabel.trim()}**`
                : (this.moduleTitle ? `el módulo "${this.moduleTitle}"` : 'el siguiente módulo HTML');

            const changeLines = [];

            if (this.instruction.trim()) {
                changeLines.push(`INSTRUCCIONES DEL USUARIO:\n${this.instruction.trim()}`);
            }

            // Imágenes a reemplazar / eliminar
            const imgReplacements = this.detectedImages.filter(i => i.action === 'replace');
            if (imgReplacements.length > 0) {
                changeLines.push('REEMPLAZAR ESTAS IMÁGENES EXACTAS:');
                imgReplacements.forEach(i => {
                    const dest = i.newUrl.trim() || '[INDICA AQUÍ LA NUEVA URL]';
                    const note = i.note.trim() ? ` | Nota: ${i.note.trim()}` : '';
                    changeLines.push(`- Imagen #${i.pos}${i.alt ? ' ("' + i.alt + '")' : ''}: cambiar URL actual "${i.src}" por "${dest}"${note}`);
                });
            }

            const imgDeletes = this.detectedImages.filter(i => i.action === 'delete');
            if (imgDeletes.length > 0) {
                changeLines.push('ELIMINAR ESTAS IMÁGENES ACTUALES (y su contenedor/tarjeta correspondiente si aplica, reajustando el grid para evitar huecos vacíos):');
                imgDeletes.forEach(i => {
                    changeLines.push(`- ELIMINAR Imagen #${i.pos}${i.alt ? ' ("' + i.alt + '")' : ''} — URL actual: "${i.src}"`);
                });
            }

            // Nuevas imágenes
            const validNewImgs = this.newImages.filter(i => (i.url || '').trim());
            if (validNewImgs.length > 0) {
                changeLines.push('AGREGAR ESTAS NUEVAS IMÁGENES (con object-cover y alt descriptivo; respeta el diseño de las existentes):');
                validNewImgs.forEach((n, idx) => {
                    changeLines.push(`- Nueva #${idx + 1}: "${n.url.trim()}"${n.note.trim() ? ' (Ubicación / instrucción: ' + n.note.trim() + ')' : ''}`);
                });
            }

            // Videos
            const vidReplacements = this.detectedVideos.filter(v => v.action === 'replace');
            if (vidReplacements.length > 0) {
                changeLines.push('REEMPLAZAR ESTOS VIDEOS:');
                vidReplacements.forEach(v => {
                    const ytId = this.extractYouTubeId(v.newUrl);
                    const finalUrl = ytId ? `[https://www.youtube.com/embed/$](https://www.youtube.com/embed/$){ytId}` : (v.newUrl.trim() || '[NUEVA URL]');
                    changeLines.push(`- Video #${v.pos}: cambiar "${v.src}" por "${finalUrl}"${v.note.trim() ? ' (' + v.note.trim() + ')' : ''}`);
                });
            }
            const vidDeletes = this.detectedVideos.filter(v => v.action === 'delete');
            if (vidDeletes.length > 0) {
                changeLines.push('ELIMINAR ESTOS VIDEOS ACTUALES (y su contenedor):');
                vidDeletes.forEach(v => changeLines.push(`- ELIMINAR Video #${v.pos}: "${v.src}"`));
            }
            const validNewVids = this.newVideos.filter(v => (v.url || '').trim());
            if (validNewVids.length > 0) {
                changeLines.push('AGREGAR ESTOS NUEVOS VIDEOS (en contenedores aspect-video rounded-2xl overflow-hidden con loading="lazy" allowfullscreen):');
                validNewVids.forEach((v, idx) => {
                    const ytId = this.extractYouTubeId(v.url);
                    const embedUrl = ytId ? `[https://www.youtube.com/embed/$](https://www.youtube.com/embed/$){ytId}` : v.url.trim();
                    changeLines.push(`- Nuevo video #${idx + 1}: "${embedUrl}"${v.title.trim() ? ' (' + v.title.trim() + ')' : ''}`);
                });
            }

            // Íconos
            const iconChanges = this.detectedIcons.filter(ic => ic.action !== 'keep');
            if (iconChanges.length > 0) {
                changeLines.push('MODIFICAR ESTOS ÍCONOS:');
                iconChanges.forEach(ic => {
                    if (ic.action === 'change') {
                        changeLines.push(`- Ícono #${ic.pos} (actual: "${ic.cls}"): cambiar por "${ic.replacement.trim() || '[INDICA CLASE O DESCRIPCIÓN]'}" (usa clases válidas de FontAwesome 6).`);
                    } else {
                        changeLines.push(`- Ícono #${ic.pos} (actual: "${ic.cls}"): reemplazar contenedor del ícono por <img> con URL "${ic.replacement.trim() || '[URL DE LA FOTO]'}" (object-cover estilizado).`);
                    }
                });
            }

            // Enlaces
            const linkChanges = this.detectedLinks.filter(ln => ln.changed);
            if (linkChanges.length > 0) {
                changeLines.push('MODIFICAR ESTOS BOTONES / ENLACES:');
                linkChanges.forEach(ln => {
                    changeLines.push(`- Enlace #${ln.pos} (actual: "${ln.text}" -> "${ln.href}"): cambiar a texto "${ln.newText}" y href="${ln.newHref}".`);
                });
            }

            const changesBlock = changeLines.length > 0
                ? changeLines.join('\n')
                : '[Describe aquí o en la pestaña Imágenes/Íconos el ajuste exacto que deseas realizar]';

            // Reglas estrictas dinámicas
            const rules = [];
            if (this.preserve.keepDesign) {
                rules.push('Mantén intactos el diseño, estructura HTML, espaciados, bordes redondeados, sombras, colores y textos NO mencionados en los cambios solicitados.');
            }
            rules.push('Entrega ÚNICAMENTE el fragmento HTML actualizado de este módulo (<section>...</section>). PROHIBIDO incluir <!DOCTYPE>, <html>, <head>, <body>, <header>, <nav>, <footer>, <link>, <script> externos ni bloques <style>.');
            rules.push('NO uses sintaxis Blade (@if, @foreach, {{ }}) ni variables PHP. Todo debe ser HTML puro.');
            if (this.preserve.keepAlpine) {
                rules.push('Conserva toda la interactividad Alpine.js 3.x (x-data, x-show, @click, x-collapse, x-intersect.once, x-trap, x-mask) y `style="display: none;"` en elementos inicialmente ocultos.');
            }
            if (this.preserve.keepForms && (this.cleanHtml.includes('<form') || this.cleanHtml.includes('sendWhatsAppMessage'))) {
                let formRule = 'Si el módulo contiene <form>, conserva EXACTAMENTE su atributo id, `@submit.prevent="sendWhatsAppMessage($event)"`, el honeypot `<input type="text" name="website" ...>`, los atributos `name="..."` en minúsculas y `:disabled="isSubmitting"` en el botón submit.';
                if (this.cfg.turnstile_code) {
                    formRule += ` Mantén el widget Cloudflare Turnstile: ${this.cfg.turnstile_code}`;
                }
                rules.push(formRule);
            }
            rules.push('No inventes URLs de imágenes ni teléfonos que no hayan sido proporcionados aquí o que ya existan en el código base.');

            let brandBlock = '';
            if (this.preserve.includeBrandColors && (this.cfg.design_system || this.cfg.contrast_summary)) {
                const headingNote = this.cfg.theme_heading_font
                    ? `\n- Tipografías activas: encabezados H1–H6 / .font-heading usan "${this.cfg.theme_heading_font}" automáticamente; contenido usa "${this.cfg.theme_font || 'Sans'}" (agrega \`font-sans\` en algún h4–h6 pequeño si debe conservar la fuente de lectura).`
                    : '';
                brandBlock = `\n=== REFERENCIA DE PALETA, TIPOGRAFÍAS Y CONTRASTE DEL SITIO (NO copies las etiquetas <link>, <script> ni <style> en tu salida) ===\n${this.cfg.design_system ? this.cfg.design_system + '\n' : ''}${this.cfg.contrast_summary || ''}${headingNote}\n`;
            }

            const baseHtmlBlock = this.cleanHtml
                ? this.cleanHtml
                : '[Pega aquí el código HTML actual de la sección que deseas modificar]';

            return `Actúa como un Desarrollador Frontend Senior experto en Tailwind CSS, Alpine.js 3.x y FontAwesome 6.
En el sitio web de ${siteName}, ya tengo diseñado ${labelText} y ME GUSTA SU DISEÑO ACTUAL.
Tu tarea es aplicar ÚNICAMENTE los cambios solicitados abajo sobre el código HTML base, respetando todo lo demás.
${brandBlock}
=== CAMBIOS SOLICITADOS ===
${changesBlock}

=== REGLAS OBLIGATORIAS ===
${rules.map((r, i) => `${i + 1}. ${r}`).join('\n')}

=== CÓDIGO HTML ACTUAL DEL MÓDULO (BASE OBLIGATORIA) ===
${baseHtmlBlock}

Devuelve únicamente el código HTML actualizado de este módulo dentro de un solo bloque de código, sin explicaciones adicionales.`;
        },

        get promptStats() {
            const txt = this.assembledPrompt || '';
            const words = txt.trim() ? txt.trim().split(/\s+/).length : 0;
            return `${txt.length.toLocaleString('es-MX')} car. · ~${words.toLocaleString('es-MX')} palabras`;
        },

        async copyPrompt() {
            try {
                await navigator.clipboard.writeText(this.assembledPrompt);
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2500);
            } catch (e) {
                alert('No se pudo copiar automáticamente. Selecciona el texto y presiona Ctrl+C.');
            }
        },

        async applyPastedHtml() {
            const cleaned = this.cleanedPastedHtml;
            if (!cleaned) return;

            if (!this.canAutoReplace) {
                try {
                    await navigator.clipboard.writeText(cleaned);
                    alert('HTML limpio copiado al portapapeles. Pégalo en tu editor CodeMirror.');
                } catch (e) {
                    alert('Selecciona el texto y cópialo manualmente con Ctrl+C.');
                }
                return;
            }

            const finalHtml = this.wrapperStart
                ? `${this.wrapperStart}\n${cleaned}\n${this.wrapperEnd}`
                : cleaned;

            window.dispatchEvent(new CustomEvent('module-html-replaced', {
                detail: {
                    sourceKey: this.sourceKey,
                    index: this.targetIndex,
                    html: finalHtml,
                    cleanHtml: cleaned
                }
            }));

            this.close();
        }
    };
}
</script>

<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/partials/module-refine-prompt-modal.blade.php ENDPATH**/ ?>