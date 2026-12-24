<?php
    $seoAllSettings = \App\Models\Setting::pluck('value', 'key')->toArray();

    $seoAiEnabled = ($seoAllSettings['ai_enabled'] ?? '0') === '1';
    $seoAiModels  = class_exists(\App\Services\GeminiService::class)
        ? \App\Services\GeminiService::availableModels()
        : [];
    $seoDefaultModel = $seoAllSettings['ai_default_model'] ?? 'gemini-3.8-flash';

    $seoTenant = null;
    if (class_exists(\App\Services\TenantContext::class)) {
        try {
            $seoTenant = \App\Services\TenantContext::current();
        } catch (\Throwable $e) {
            $seoTenant = null;
        }
    }

    $seoSiteName = trim((string) ($seoAllSettings['site_name'] ?? config('app.name')));
    $seoSiteDesc = trim((string) ($seoAllSettings['site_description'] ?? ''));

    $seoDomain = parse_url(url('/'), PHP_URL_HOST) ?: 'tusitio.com';
    if ($seoTenant && !empty($seoTenant->custom_domain)) {
        $seoDomain = preg_replace('#^https?://#i', '', trim((string) $seoTenant->custom_domain));
    }

    $seoGlobalFaviconUrl = !empty($seoAllSettings['favicon'])
        ? asset('storage/' . ltrim((string) $seoAllSettings['favicon'], '/'))
        : '';

    $seoThemeColors = [
        'brandDark'  => '#1A0B5E',
        'brandLight' => '#9484F7',
        'brandGray'  => '#606060',
        'brandBg'    => '#FBFBFE',
    ];
    if (!empty($seoAllSettings['tailwind_theme_json'])) {
        $decoded = json_decode($seoAllSettings['tailwind_theme_json'], true);
        if (is_array($decoded)) {
            $seoThemeColors = array_merge($seoThemeColors, array_intersect_key($decoded, $seoThemeColors));
        }
    } elseif (!empty($seoAllSettings['tailwind_config_script'])) {
        foreach (array_keys($seoThemeColors) as $k) {
            if (preg_match("/{$k}\s*:\s*['\"](#[0-9a-fA-F]{3,6})['\"]/i", $seoAllSettings['tailwind_config_script'], $m)) {
                $seoThemeColors[$k] = $m[1];
            }
        }
    }

    $seoIsEdit = isset($page) && !empty($page->id);

    $seoInit = [
        'is_edit'            => $seoIsEdit,
        'ai_enabled'         => $seoAiEnabled,
        'default_model'      => $seoDefaultModel,
        'generate_seo_url'   => route('admin.ai.generate-seo'),
        'csrf_token'         => csrf_token(),
        'site_name'          => $seoSiteName,
        'site_description'   => $seoSiteDesc,
        'domain'             => $seoDomain,
        'global_favicon_url' => $seoGlobalFaviconUrl,
        'theme_colors'       => $seoThemeColors,
        'meta_title'         => (string) old('meta_title', $page->meta_title ?? ''),
        'meta_keywords'      => (string) old('meta_keywords', $page->meta_keywords ?? ''),
        'meta_description'   => (string) old('meta_description', $page->meta_description ?? ''),
        'favicon_path'       => (string) old('favicon_path', $page->favicon_path ?? ''),
        'og_image_path'      => (string) old('og_image_path', $page->og_image_path ?? ''),
    ];
?>

<?php if (! $__env->hasRenderedOnce('b52b9910-8167-4e72-8c49-9a969fd512e3')): $__env->markAsRenderedOnce('b52b9910-8167-4e72-8c49-9a969fd512e3'); ?>
<style>
    .psp-backdrop {
        z-index: 112;
    }
    .psp-sub-backdrop {
        z-index: 122;
    }
    .psp-og-frame {
        aspect-ratio: 16 / 9;
        width: 100%;
        overflow: hidden;
        background: #f1f5f9;
    }
    .psp-fav-frame {
        width: 84px;
        height: 84px;
        overflow: hidden;
        background: #f1f5f9;
        flex-shrink: 0;
    }
    @media (min-width: 1024px) {
        .psp-ext-shell {
            width: 100% !important;
            max-width: 90rem !important;
            height: 92dvh !important;
        }
        .psp-ext-body {
            display: grid !important;
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr) !important;
            grid-template-rows: minmax(0, 1fr) !important;
        }
        .psp-ext-left,
        .psp-ext-right {
            display: flex !important;
            flex-direction: column !important;
            min-width: 0 !important;
            min-height: 0 !important;
            width: 100% !important;
            height: 100% !important;
            overflow: hidden !important;
        }
        .psp-dark-card {
            display: flex !important;
            flex-direction: column !important;
            flex: 1 1 0% !important;
            width: 100% !important;
            min-width: 0 !important;
            min-height: 0 !important;
            overflow: hidden !important;
        }
        .psp-textarea {
            width: 100% !important;
            flex: 1 1 0% !important;
            min-height: 240px !important;
        }
    }
    @media (max-width: 1023px) {
        .psp-ext-shell {
            height: 95dvh;
        }
        .psp-textarea {
            width: 100%;
            min-height: 280px;
        }
    }
</style>
<?php endif; ?>

<div x-data="pageSeoPanel()"
     x-init="init()"
     @keydown.escape.window="handleEscape()"
     class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-gray-100 space-y-6">

    <!-- ENCABEZADO + BOTONES IA INTERNA Y PROMPT EXTERNO -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3">
        <div>
            <h3 class="text-sm font-bold uppercase tracking-widest text-brandDark">
                Motores de Búsqueda (SEO) y Redes Sociales
            </h3>
            <p class="text-[11px] text-gray-500 mt-0.5">
                Optimiza cómo aparece esta página en Google, WhatsApp, Facebook y la pestaña del navegador.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="openExternalPromptModal()"
                    class="inline-flex items-center gap-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold px-3 py-2 rounded-xl transition shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-terminal text-amber-600"></i>
                <span>Prompt SEO (IA externa)</span>
            </button>

            <?php if($seoAiEnabled): ?>
                <button type="button" @click="openInternalAiModal()"
                        class="inline-flex items-center gap-1.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white text-xs font-black px-3.5 py-2 rounded-xl transition shadow-md whitespace-nowrap">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span>Generar SEO con IA</span>
                </button>
            <?php else: ?>
                <span class="inline-flex items-center gap-1.5 bg-gray-100 text-gray-500 border border-gray-200 text-[11px] font-semibold px-3 py-2 rounded-xl whitespace-nowrap"
                      title="La IA interna está desactivada en Configuración Global; usa Prompt SEO">
                    <i class="fa-solid fa-circle-info"></i> IA interna apagada
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Aviso de éxito al aplicar -->
    <div x-show="toastMsg" style="display: none;"
         class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
        <i class="fa-solid fa-circle-check"></i>
        <span x-text="toastMsg"></span>
    </div>

    <!-- GUÍA RÁPIDA EN CONTEXTO + VISTA PREVIA GOOGLE SERP -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        <!-- Mini vista previa Google -->
        <div class="lg:col-span-7 bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-1.5">
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-400">
                <span><i class="fa-brands fa-google mr-1"></i> Vista previa en Google</span>
                <span x-text="metaTitle.length + ' / 60 · ' + metaDescription.length + ' / 155'"></span>
            </div>
            <div class="text-[11px] text-slate-600 flex items-center gap-1.5 truncate">
                <img :src="effectiveFaviconPreview" x-show="effectiveFaviconPreview" class="w-4 h-4 rounded-sm object-cover shrink-0">
                <span class="font-medium text-slate-800" x-text="cfg.site_name"></span>
                <span class="text-slate-400">›</span>
                <span class="font-mono text-slate-500 truncate" x-text="previewUrlPath"></span>
            </div>
            <div class="text-base font-semibold text-blue-700 leading-snug line-clamp-1"
                 x-text="serpTitlePreview"></div>
            <p class="text-xs text-slate-600 leading-relaxed line-clamp-2"
               x-text="serpDescPreview"></p>
        </div>

        <!-- Sugerencia según tipo de página detectado -->
        <div class="lg:col-span-5 bg-indigo-50/60 border border-indigo-100 rounded-2xl p-4 space-y-1.5 text-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="font-black uppercase tracking-wider text-[10px] text-indigo-800">
                    <i class="fa-solid fa-lightbulb mr-1 text-amber-500"></i> Guía SEO: <span x-text="currentGuide.label"></span>
                </span>
                <button type="button" @click="refreshPageContext()" class="text-[10px] font-bold text-indigo-600 hover:underline">
                    Detectar tipo
                </button>
            </div>
            <p class="text-[11px] text-indigo-950/90 leading-relaxed" x-text="currentGuide.shortTip"></p>
        </div>
    </div>

    <!-- CAMPOS DE TEXTO SEO -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="block text-xs font-bold uppercase text-gray-500">Meta Título SEO</label>
                <span class="text-[10px] font-mono font-bold"
                      :class="metaTitle.length === 0 ? 'text-gray-400' : (metaTitle.length <= 60 ? 'text-emerald-600' : 'text-amber-600')"
                      x-text="metaTitle.length + ' / 60 car.'"></span>
            </div>
            <input type="text" name="meta_title" x-model="metaTitle"
                   placeholder="Ej. Diseño Web Profesional en México | Tu Marca"
                   class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-sm">
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="block text-xs font-bold uppercase text-gray-500">Palabras Clave (Keywords)</label>
                <span class="text-[10px] text-gray-400" x-text="keywordChips.length + ' etiqueta(s)'"></span>
            </div>
            <input type="text" name="meta_keywords" x-model="metaKeywords"
                   placeholder="diseño web, páginas web, agencia digital"
                   class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-sm">
            <div x-show="keywordChips.length > 0" style="display: none;" class="flex flex-wrap gap-1 mt-1.5">
                <template x-for="(kw, ki) in keywordChips" :key="ki">
                    <span class="px-2 py-0.5 rounded-md bg-purple-50 border border-brandLight/30 text-[10px] font-semibold text-brandDark" x-text="kw"></span>
                </template>
            </div>
        </div>
    </div>

    <div>
        <div class="flex items-center justify-between mb-1.5">
            <label class="block text-xs font-bold uppercase text-gray-500">Meta Descripción SEO</label>
            <span class="text-[10px] font-mono font-bold"
                  :class="metaDescription.length === 0 ? 'text-gray-400' : (metaDescription.length >= 120 && metaDescription.length <= 160 ? 'text-emerald-600' : 'text-amber-600')"
                  x-text="metaDescription.length + ' / 155 car.'"></span>
        </div>
        <textarea name="meta_description" x-model="metaDescription" rows="3"
                  placeholder="Resume en 1–2 frases qué ofrece esta página e invita al visitante a dar clic."
                  class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-sm"></textarea>
    </div>

    <!-- TARJETAS VISUALES: IMAGEN OG (REDES) Y FAVICON ESPECÍFICO -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- TARJETA VISUAL: IMAGEN REDES SOCIALES (OG IMAGE 16:9 / 1.91:1) -->
        <div class="lg:col-span-7 bg-gray-50 border border-gray-200 rounded-2xl p-4 sm:p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-brandDark">
                        <i class="fa-solid fa-share-nodes text-brandLight mr-1"></i> Imagen Redes Sociales (OG Image)
                    </label>
                    <p class="text-[11px] text-gray-500">Recomendada horizontal <strong>1200×630 px</strong> (16:9) para WhatsApp, Facebook y LinkedIn.</p>
                </div>
                <button type="button" x-show="ogImagePath.trim()" @click="setOgImage('')"
                        class="text-[11px] font-bold text-rose-600 hover:underline">
                    Quitar
                </button>
            </div>

            <!-- Vista previa tarjeta social (tipo WhatsApp/Facebook) -->
            <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm">
                <div class="psp-og-frame relative flex items-center justify-center">
                    <template x-if="ogImagePath.trim()">
                        <img :src="ogImagePath" alt="Vista previa OG Image" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!ogImagePath.trim()">
                        <div class="text-center p-6 text-slate-400 space-y-1.5">
                            <i class="fa-regular fa-image text-3xl text-slate-300"></i>
                            <p class="text-xs font-semibold text-slate-500">Sin imagen OG asignada</p>
                            <p class="text-[11px]">Elige una de tu Biblioteca, usa una del contenido o genérala con IA.</p>
                        </div>
                    </template>
                </div>
                <div class="px-3.5 py-2.5 bg-slate-50 border-t border-gray-200">
                    <div class="text-[10px] uppercase tracking-wider text-slate-500 truncate" x-text="cfg.domain"></div>
                    <div class="text-xs font-bold text-slate-900 truncate" x-text="serpTitlePreview"></div>
                    <div class="text-[11px] text-slate-600 truncate" x-text="serpDescPreview"></div>
                </div>
            </div>

            <!-- Input URL + acciones rápidas -->
            <div class="flex flex-wrap gap-2">
                <input type="text" id="og_image_path" name="og_image_path" x-model="ogImagePath"
                       placeholder="https://tusitio.com/storage/media/..."
                       class="flex-1 min-w-[200px] px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-xs font-mono">
                <button type="button" @click="openModal('og_image_path')"
                        class="bg-brandDark hover:bg-brandLight text-white px-3.5 py-2.5 rounded-xl flex items-center gap-1.5 text-xs font-bold transition shadow-sm whitespace-nowrap">
                    <i class="fas fa-images"></i> Biblioteca
                </button>
                <button type="button" @click="openContentImgPicker('og')"
                        class="bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 px-3 py-2.5 rounded-xl flex items-center gap-1.5 text-xs font-bold transition whitespace-nowrap"
                        title="Elegir entre las imágenes que ya existen dentro del HTML de esta página">
                    <i class="fa-solid fa-layer-group"></i> Del contenido
                </button>
            </div>
        </div>

        <!-- TARJETA VISUAL: FAVICON ESPECÍFICO (1:1) -->
        <div class="lg:col-span-5 bg-gray-50 border border-gray-200 rounded-2xl p-4 sm:p-5 space-y-3 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-brandDark">
                            <i class="fa-solid fa-icons text-brandLight mr-1"></i> Favicon Específico
                        </label>
                        <p class="text-[11px] text-gray-500">Cuadrado <strong>1:1</strong> (512×512 px). Opcional.</p>
                    </div>
                    <button type="button" x-show="faviconPath.trim()" @click="setFavicon('')"
                            class="text-[11px] font-bold text-rose-600 hover:underline">
                        Usar global
                    </button>
                </div>

                <!-- Simulador pestaña de navegador -->
                <div class="bg-slate-200/80 rounded-t-xl px-2.5 pt-2">
                    <div class="bg-white rounded-t-lg px-3 py-2 inline-flex items-center gap-2 max-w-full shadow-sm">
                        <template x-if="effectiveFaviconPreview">
                            <img :src="effectiveFaviconPreview" alt="Favicon" class="w-4 h-4 rounded-sm object-cover shrink-0">
                        </template>
                        <template x-if="!effectiveFaviconPreview">
                            <i class="fa-solid fa-globe text-xs text-slate-400 shrink-0"></i>
                        </template>
                        <span class="text-[11px] font-semibold text-slate-800 truncate max-w-[200px]" x-text="serpTitlePreview"></span>
                        <i class="fa-solid fa-xmark text-[10px] text-slate-400 shrink-0"></i>
                    </div>
                </div>

                <!-- Preview cuadrada + estado herencia -->
                <div class="bg-white border border-gray-200 rounded-2xl p-3.5 flex items-center gap-3.5">
                    <div class="psp-fav-frame rounded-2xl border border-gray-200 flex items-center justify-center">
                        <template x-if="effectiveFaviconPreview">
                            <img :src="effectiveFaviconPreview" alt="Vista previa Favicon" class="w-full h-full object-contain p-2">
                        </template>
                        <template x-if="!effectiveFaviconPreview">
                            <i class="fa-solid fa-globe text-2xl text-slate-300"></i>
                        </template>
                    </div>

                    <div class="min-w-0 space-y-1 text-xs">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold"
                              :class="faviconPath.trim() ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-600'"
                              x-text="faviconPath.trim() ? 'Favicon propio de esta página' : 'Heredando Favicon global'"></span>
                        <p class="text-[11px] text-slate-500 leading-snug">
                            Normalmente se mantiene vacío para usar el de Configuración Global. Úsalo solo si esta landing representa otra marca o campaña.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Input URL + botones -->
            <div class="flex flex-wrap gap-2 pt-1">
                <input type="text" id="favicon_path" name="favicon_path" x-model="faviconPath"
                       placeholder="Vacío = hereda el favicon global"
                       class="flex-1 min-w-[160px] px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-xs font-mono">
                <button type="button" @click="openModal('favicon_path')"
                        class="bg-brandDark hover:bg-brandLight text-white px-3.5 py-2.5 rounded-xl flex items-center gap-1.5 text-xs font-bold transition shadow-sm whitespace-nowrap">
                    <i class="fas fa-images"></i> Biblioteca
                </button>
                <button type="button" @click="openContentImgPicker('favicon')"
                        class="bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 px-3 py-2.5 rounded-xl flex items-center gap-1 text-xs font-bold transition"
                        title="Usar imagen ya incluida en el contenido">
                    <i class="fa-solid fa-layer-group"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Prompts visuales sugeridos (cuando se generan o pegan desde IA externa) -->
    <div x-show="lastOgPrompt || lastFaviconPrompt" style="display: none;"
         class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h4 class="text-xs font-black uppercase tracking-wider text-amber-900">
                <i class="fa-solid fa-palette mr-1"></i> Prompts visuales sugeridos (para usar en herramientas externas de imagen)
            </h4>
            <button type="button" @click="lastOgPrompt = ''; lastFaviconPrompt = ''" class="text-[11px] font-bold text-amber-800 hover:underline">Ocultar</button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div x-show="lastOgPrompt" class="bg-white p-3 rounded-xl border border-amber-200 space-y-1.5">
                <div class="flex items-center justify-between text-[11px] font-bold text-gray-800">
                    <span>Imagen OG (1200×630 / 16:9)</span>
                    <button type="button" @click="copyText(lastOgPrompt)" class="text-indigo-600 hover:underline">Copiar</button>
                </div>
                <p class="text-[11px] font-mono text-gray-600 leading-relaxed" x-text="lastOgPrompt"></p>
            </div>
            <div x-show="lastFaviconPrompt" class="bg-white p-3 rounded-xl border border-amber-200 space-y-1.5">
                <div class="flex items-center justify-between text-[11px] font-bold text-gray-800">
                    <span>Favicon (512×512 / 1:1)</span>
                    <button type="button" @click="copyText(lastFaviconPrompt)" class="text-indigo-600 hover:underline">Copiar</button>
                </div>
                <p class="text-[11px] font-mono text-gray-600 leading-relaxed" x-text="lastFaviconPrompt"></p>
            </div>
        </div>
    </div>

    <!-- =====================================================================
         SUB-MODAL: ELEGIR IMÁGENES YA PRESENTES EN EL CONTENIDO DE LA PÁGINA
         ===================================================================== -->
    <template x-teleport="body">
        <div x-show="contentImgPickerOpen" style="display: none;"
             @click.self="contentImgPickerOpen = false"
             class="psp-sub-backdrop fixed inset-0 flex items-center justify-center bg-slate-950/75 backdrop-blur-sm p-3">
            <div @click.stop class="bg-white rounded-2xl sm:rounded-3xl max-w-3xl w-full max-h-[82dvh] flex flex-col overflow-hidden shadow-2xl border border-gray-100">
                <div class="px-5 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-black uppercase text-brandDark">
                            Imágenes detectadas en el contenido de esta página
                        </h4>
                        <p class="text-[11px] text-gray-500">
                            Haz clic para usarla como <strong x-text="contentImgTarget === 'og' ? 'Imagen OG (Redes Sociales)' : 'Favicon Específico'"></strong>.
                        </p>
                    </div>
                    <button type="button" @click="contentImgPickerOpen = false" class="text-gray-400 hover:text-gray-800 text-xl">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 bg-gray-50/40">
                    <div x-show="detectedContentImages.length === 0" class="text-center py-10 text-xs text-gray-500">
                        <i class="fa-regular fa-images text-3xl text-gray-300 mb-2"></i>
                        <p>No se encontraron etiquetas <code class="font-mono"><img></code> dentro del contenido actual.</p>
                        <p class="mt-1">Usa <strong>Biblioteca</strong> para elegir una imagen subida o <strong>Generar SEO con IA</strong>.</p>
                    </div>
                    <div x-show="detectedContentImages.length > 0" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                        <template x-for="(imgUrl, i) in detectedContentImages" :key="imgUrl + '_' + i">
                            <button type="button" @click="pickContentImage(imgUrl)"
                                    class="bg-white rounded-xl border border-gray-200 hover:border-brandLight hover:shadow-md overflow-hidden transition text-left">
                                <div class="aspect-video bg-gray-100 overflow-hidden">
                                    <img :src="imgUrl" class="w-full h-full object-cover">
                                </div>
                                <p class="p-2 text-[10px] font-mono text-gray-600 truncate" x-text="imgUrl"></p>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- =====================================================================
         MODAL 1: GENERAR SEO Y REDES CON IA INTERNA (OPCIONAL: OG + FAVICON)
         ===================================================================== -->
    <?php if($seoAiEnabled): ?>
    <template x-teleport="body">
        <div x-show="internalModalOpen" style="display: none;"
             @click.self="if(!aiLoading) internalModalOpen = false"
             class="psp-backdrop fixed inset-0 flex items-center justify-center bg-brandDark/80 backdrop-blur-sm p-2 sm:p-4"
             x-transition>
            <div @click.stop class="bg-white rounded-2xl sm:rounded-3xl shadow-2xl w-full max-w-3xl max-h-[92dvh] flex flex-col overflow-hidden border border-gray-100">

                <div class="px-5 py-4 bg-brandDark text-white flex items-center justify-between gap-3 shrink-0">
                    <div class="min-w-0">
                        <h3 class="font-black text-base tracking-wide truncate">
                            <i class="fa-solid fa-wand-magic-sparkles text-brandLight mr-1.5"></i>
                            Generar SEO y Redes Sociales con IA
                        </h3>
                        <p class="text-[11px] text-purple-200/80 truncate">
                            Analiza automáticamente tu página y crea metadatos e imágenes opcionales.
                        </p>
                    </div>
                    <button type="button" @click="internalModalOpen = false" :disabled="aiLoading" class="text-purple-200 hover:text-white text-xl p-1">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4 bg-gray-50/50">

                    <!-- Detector automático de contenido -->
                    <div class="p-3.5 rounded-2xl border text-xs flex flex-wrap items-center justify-between gap-2"
                         :class="hasContentDetected ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900'">
                        <div class="flex items-center gap-2 min-w-0">
                            <i class="fa-solid" :class="hasContentDetected ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-amber-600'"></i>
                            <span x-show="hasContentDetected">
                                <strong>Contenido detectado:</strong> <span x-text="contentStats.words"></span> palabras · <span x-text="contentStats.headings"></span> encabezados · <span x-text="detectedContentImages.length"></span> img.
                            </span>
                            <span x-show="!hasContentDetected">
                                <strong>Aún no hay contenido en el editor.</strong> Escribe abajo de qué tratará esta página para guiar a la IA.
                            </span>
                        </div>
                        <button type="button" @click="refreshPageContext()" class="text-[11px] font-bold underline shrink-0">
                            Volver a leer
                        </button>
                    </div>

                    <!-- Tipo de página + guía detallada -->
                    <div class="bg-white p-4 rounded-2xl border border-gray-200 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Tipo de página</label>
                                <select x-model="pageType"
                                        class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs font-semibold text-brandDark">
                                    <option value="home">Página de Inicio (Home)</option>
                                    <option value="service">Página de Servicio</option>
                                    <option value="contact">Página de Contacto</option>
                                    <option value="about">Página Nosotros / Corporativa</option>
                                    <option value="pricing">Planes / Precios</option>
                                    <option value="catalog">Vitrina / Catálogo</option>
                                    <option value="landing">Landing Page de Campaña</option>
                                    <option value="guide">Guía / Informativa</option>
                                    <option value="legal">Legal (Privacidad / Términos)</option>
                                    <option value="custom">Personalizada / Otra</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Modelo IA</label>
                                <select x-model="aiModel"
                                        class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs font-semibold">
                                    <?php $__currentLoopData = $seoAiModels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $info): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($key); ?>"><?php echo e($info['label']); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-100 text-[11px] text-indigo-950 space-y-1">
                            <div class="font-bold"><i class="fa-solid fa-compass mr-1 text-indigo-600"></i> Recomendación para <span x-text="currentGuide.label"></span>:</div>
                            <div x-text="currentGuide.detail"></div>
                            <div class="text-indigo-800"><strong>OG Image:</strong> <span x-text="currentGuide.ogTip"></span></div>
                        </div>
                    </div>

                    <!-- Explicación libre (obligatoria si no hay contenido) -->
                    <div class="bg-white p-4 rounded-2xl border space-y-2"
                         :class="!hasContentDetected ? 'border-amber-300 ring-2 ring-amber-200/50' : 'border-gray-200'">
                        <label class="block text-xs font-bold uppercase"
                               :class="!hasContentDetected ? 'text-amber-900' : 'text-gray-600'">
                            <span x-text="hasContentDetected ? 'Contexto adicional (opcional — el sistema ya leyó tu contenido)' : 'Explicación libre de la página * (no hay contenido detectado todavía)'"></span>
                        </label>
                        <textarea x-model="freeDescription" rows="3"
                                  :placeholder="hasContentDetected ? 'Ej. Enfócate en clientes en CDMX, tono cercano y resalta entrega en 24 h.' : 'Ej. Página de inicio de clínica dental en Puebla enfocada en ortodoncia invisible y limpieza con cita por WhatsApp.'"
                                  class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight"></textarea>
                    </div>

                    <!-- Qué generar (Metadatos + 2 imágenes opcionales) -->
                    <div class="bg-white p-4 rounded-2xl border border-gray-200 space-y-3">
                        <label class="block text-xs font-black uppercase tracking-wider text-brandDark">¿Qué deseas generar?</label>

                        <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                               :class="optGenMeta ? 'bg-indigo-50/70 border-indigo-300' : 'bg-gray-50 border-gray-200'">
                            <input type="checkbox" x-model="optGenMeta" class="mt-0.5 rounded text-indigo-600">
                            <div class="text-xs">
                                <strong class="text-gray-900">Metadatos SEO</strong>
                                <span class="block text-[11px] text-gray-500">Meta Título, Meta Descripción, Palabras Clave y sugerencia de Slug.</span>
                            </div>
                        </label>

                        <label x-show="optGenMeta" class="flex items-center gap-2 px-3 text-[11px] text-gray-600 cursor-pointer">
                            <input type="checkbox" x-model="optApplySlug" class="rounded text-indigo-600">
                            <span>
                                Aplicar también el Slug sugerido
                                <template x-if="cfg.is_edit">
                                    <span class="text-amber-700 font-semibold"> (Precaución: cambiar la URL de una página ya publicada afecta enlaces existentes)</span>
                                </template>
                            </span>
                        </label>

                        <!-- Opción Imagen OG (16:9) -->
                        <div class="p-3 rounded-xl border space-y-2 transition"
                             :class="optGenOgImage ? 'bg-purple-50/70 border-purple-300' : 'bg-gray-50 border-gray-200'">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" x-model="optGenOgImage" class="mt-0.5 rounded text-purple-600">
                                <div class="text-xs">
                                    <strong class="text-gray-900">Generar Imagen para Redes Sociales (OG Image · 16:9)</strong>
                                    <span class="block text-[11px] text-gray-500">Se guarda como WebP en tu Biblioteca y se asigna automáticamente. Consume saldo adicional de imagen IA.</span>
                                </div>
                            </label>
                            <input type="text" x-show="optGenOgImage" style="display: none;"
                                   x-model="ogStyleNote"
                                   placeholder="Estilo visual opcional (ej. fotografía moderna minimalista con acentos azul marino, sin texto)"
                                   class="w-full px-3 py-2 bg-white rounded-lg border border-purple-200 text-xs focus:outline-none">
                        </div>

                        <!-- Opción Favicon Específico (1:1) -->
                        <div class="p-3 rounded-xl border space-y-2 transition"
                             :class="optGenFavicon ? 'bg-emerald-50/70 border-emerald-300' : 'bg-gray-50 border-gray-200'">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" x-model="optGenFavicon" class="mt-0.5 rounded text-emerald-600">
                                <div class="text-xs">
                                    <strong class="text-gray-900">Generar Favicon Específico (1:1 cuadrado)</strong>
                                    <span class="block text-[11px] text-gray-500">Opcional: déjalo desmarcado si esta página usa el Favicon global del sitio. Consume saldo adicional de imagen IA.</span>
                                </div>
                            </label>
                            <input type="text" x-show="optGenFavicon" style="display: none;"
                                   x-model="faviconStyleNote"
                                   placeholder="Idea de ícono opcional (ej. emblema geométrico minimalista de un escudo o diente, fondo sólido)"
                                   class="w-full px-3 py-2 bg-white rounded-lg border border-emerald-200 text-xs focus:outline-none">
                        </div>
                    </div>

                    <!-- Alertas de error o saldo agotado -->
                    <div x-show="aiError" style="display: none;"
                         class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-2">
                        <div class="font-semibold" x-text="aiError"></div>
                        <button type="button" @click="internalModalOpen = false; openExternalPromptModal()"
                                class="px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 font-bold text-[11px]">
                            <i class="fa-solid fa-terminal mr-1"></i> Cambiar a Prompt SEO (IA externa)
                        </button>
                    </div>

                    <div x-show="aiWarnings.length > 0" style="display: none;"
                         class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                        <template x-for="(w, wi) in aiWarnings" :key="wi">
                            <div><i class="fa-solid fa-triangle-exclamation mr-1"></i> <span x-text="w"></span></div>
                        </template>
                    </div>
                </div>

                <div class="px-5 py-3.5 bg-white border-t border-gray-100 flex flex-wrap justify-between items-center gap-2 shrink-0">
                    <button type="button" @click="internalModalOpen = false; openExternalPromptModal()"
                            class="text-xs font-bold text-amber-700 hover:underline">
                        Prefiero usar Prompt externo
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="internalModalOpen = false" :disabled="aiLoading"
                                class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition">
                            Cancelar
                        </button>
                        <button type="button" @click="runInternalSeoAi()" :disabled="aiLoading"
                                class="px-5 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 disabled:opacity-50 text-white rounded-xl text-xs font-black shadow-md transition flex items-center gap-2">
                            <i class="fa-solid fa-spinner fa-spin" x-show="aiLoading"></i>
                            <i class="fa-solid fa-wand-magic-sparkles" x-show="!aiLoading"></i>
                            <span x-text="aiLoading ? 'Generando configuración...' : 'Generar y Aplicar'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
    <?php endif; ?>

    <!-- =====================================================================
         MODAL 2: PROMPT SEO PARA IA EXTERNA + IMPORTADOR JSON
         ===================================================================== -->
    <template x-teleport="body">
        <div x-show="externalModalOpen" style="display: none;"
             @click.self="externalModalOpen = false"
             class="psp-backdrop fixed inset-0 flex items-center justify-center bg-brandDark/80 backdrop-blur-sm p-2 sm:p-4 lg:p-5"
             x-transition>
            <div @click.stop class="psp-ext-shell bg-white rounded-2xl sm:rounded-3xl shadow-2xl w-full max-w-7xl flex flex-col overflow-hidden border border-gray-100">

                <!-- Encabezado -->
                <div class="px-4 py-3 sm:px-6 sm:py-3.5 bg-brandDark text-white flex items-center justify-between gap-3 shrink-0">
                    <div class="min-w-0">
                        <h3 class="font-black text-sm sm:text-base lg:text-lg tracking-wide truncate">
                            <i class="fa-solid fa-terminal text-amber-300 mr-1.5"></i>
                            Prompt SEO y Redes Sociales (para IA externa)
                        </h3>
                        <p class="text-[11px] text-purple-200/80 truncate">
                            Genera un prompt guiado según el tipo de página, cópialo a tu IA externa y pega el JSON de vuelta para rellenar todo en un clic.
                        </p>
                    </div>
                    <button type="button" @click="externalModalOpen = false" class="text-purple-200 hover:text-white text-xl sm:text-2xl p-1.5 shrink-0">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>

                <!-- Pestañas móvil/tablet -->
                <div class="lg:hidden px-3 py-2 bg-white border-b border-gray-200 shrink-0">
                    <div class="grid grid-cols-2 gap-1.5 bg-gray-100 p-1 rounded-xl">
                        <button type="button" @click="extMobilePane = 'config'"
                                :class="extMobilePane === 'config' ? 'bg-brandDark text-white shadow-sm' : 'text-gray-600'"
                                class="py-1.5 rounded-lg text-xs font-bold transition">
                            1. Configurar
                        </button>
                        <button type="button" @click="extMobilePane = 'output'"
                                :class="extMobilePane === 'output' ? 'bg-brandDark text-white shadow-sm' : 'text-gray-600'"
                                class="py-1.5 rounded-lg text-xs font-bold transition">
                            2. Prompt / Pegar
                        </button>
                    </div>
                </div>

                <!-- Cuerpo 2 columnas (grid CSS 7fr / 5fr) -->
                <div class="psp-ext-body flex-1 min-h-0 flex flex-col overflow-hidden bg-gray-50/60">

                    <!-- COLUMNA IZQUIERDA -->
                    <div :class="extMobilePane === 'config' ? 'flex' : 'hidden'"
                         class="psp-ext-left flex-1 flex-col min-h-0 overflow-hidden">
                        <div class="flex-1 overflow-y-auto p-3 sm:p-5 space-y-4 min-h-0">

                            <!-- Detector de contenido -->
                            <div class="p-3.5 rounded-2xl border text-xs flex flex-wrap items-center justify-between gap-2"
                                 :class="hasContentDetected ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900'">
                                <div class="flex items-center gap-2 min-w-0">
                                    <i class="fa-solid" :class="hasContentDetected ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-amber-600'"></i>
                                    <span x-show="hasContentDetected">
                                        <strong>Contenido incluido:</strong> <span x-text="contentStats.words"></span> palabras · <span x-text="contentStats.headings"></span> encabezados.
                                    </span>
                                    <span x-show="!hasContentDetected">
                                        <strong>Sin contenido detectado aún.</strong> Escribe la explicación libre abajo.
                                    </span>
                                </div>
                                <button type="button" @click="refreshPageContext()" class="text-[11px] font-bold underline shrink-0">
                                    Re-leer
                                </button>
                            </div>

                            <!-- Tipo de página + Guía completa -->
                            <div class="bg-white p-4 rounded-2xl border border-gray-200 space-y-3">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1.5">Tipo de página</label>
                                    <select x-model="pageType"
                                            class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm font-semibold text-brandDark">
                                        <option value="home">Página de Inicio (Home)</option>
                                        <option value="service">Página de Servicio</option>
                                        <option value="contact">Página de Contacto</option>
                                        <option value="about">Página Nosotros / Corporativa</option>
                                        <option value="pricing">Planes / Precios</option>
                                        <option value="catalog">Vitrina / Catálogo</option>
                                        <option value="landing">Landing Page de Campaña</option>
                                        <option value="guide">Guía / Informativa</option>
                                        <option value="legal">Legal (Privacidad / Términos)</option>
                                        <option value="custom">Personalizada / Otra</option>
                                    </select>
                                </div>

                                <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-100 text-xs text-indigo-950 space-y-1.5">
                                    <div class="font-black uppercase tracking-wider text-[10px] text-indigo-800">
                                        <i class="fa-solid fa-book-open mr-1"></i> Buenas prácticas para <span x-text="currentGuide.label"></span>
                                    </div>
                                    <p class="text-[11px] leading-relaxed" x-text="currentGuide.detail"></p>
                                    <p class="text-[11px]"><strong>OG Image (1200×630):</strong> <span x-text="currentGuide.ogTip"></span></p>
                                    <p class="text-[11px]"><strong>Favicon (512×512):</strong> <span x-text="currentGuide.favTip"></span></p>
                                </div>
                            </div>

                            <!-- Explicación libre + Notas extra -->
                            <div class="bg-white p-4 rounded-2xl border border-gray-200 space-y-3">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">
                                        <span x-text="hasContentDetected ? 'Explicación / enfoque extra (opcional)' : 'Explicación libre de la página * (sin contenido aún)'"></span>
                                    </label>
                                    <textarea x-model="freeDescription" rows="3"
                                              placeholder="Describe qué servicios/productos ofrece esta página, público objetivo, ciudad o diferenciadores..."
                                              class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight"></textarea>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">
                                        Audiencia / Ubicación / Tono / CTA (opcional)
                                    </label>
                                    <input type="text" x-model="extraNotes"
                                           placeholder="Ej. Clientes en CDMX y Puebla; tono cercano; CTA a cotizar por WhatsApp"
                                           class="w-full px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                </div>
                            </div>

                            <!-- Campos a pedir en la respuesta -->
                            <div class="bg-white p-4 rounded-2xl border border-gray-200 space-y-2.5">
                                <label class="block text-xs font-bold uppercase text-gray-500">Qué incluir en el prompt</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                        <input type="checkbox" x-model="extIncludeContent" :disabled="!hasContentDetected" class="rounded text-brandDark">
                                        <span>Incluir texto extraído del editor</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                        <input type="checkbox" x-model="extIncludeSlug" class="rounded text-brandDark">
                                        <span>Sugerir Slug amigable</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                        <input type="checkbox" x-model="extIncludeOgPrompt" class="rounded text-brandDark">
                                        <span>Incluir prompt para Imagen OG</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                        <input type="checkbox" x-model="extIncludeFavPrompt" class="rounded text-brandDark">
                                        <span>Incluir prompt para Favicon</span>
                                    </label>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- COLUMNA DERECHA: Prompt + Pegar JSON -->
                    <div :class="extMobilePane === 'output' ? 'flex' : 'hidden'"
                         class="psp-ext-right flex-1 flex-col p-3 sm:p-5 lg:border-l border-gray-200/80 min-h-0 overflow-hidden">
                        <div class="psp-dark-card bg-slate-950 text-slate-100 rounded-2xl p-4 sm:p-5 flex flex-col flex-1 min-h-0 border border-slate-800 shadow-lg space-y-3">

                            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-800 shrink-0">
                                <div class="inline-flex bg-slate-900 p-1 rounded-xl border border-slate-800 shrink-0">
                                    <button type="button" @click="extRightTab = 'prompt'"
                                            :class="extRightTab === 'prompt' ? 'bg-brandLight text-slate-950 font-black' : 'text-slate-400 hover:text-white font-semibold'"
                                            class="px-3 py-1.5 rounded-lg text-[11px] whitespace-nowrap transition">
                                        1. Prompt
                                    </button>
                                    <button type="button" @click="extRightTab = 'paste'"
                                            :class="extRightTab === 'paste' ? 'bg-emerald-500 text-slate-950 font-black' : 'text-slate-400 hover:text-white font-semibold'"
                                            class="px-3 py-1.5 rounded-lg text-[11px] whitespace-nowrap transition">
                                        2. Pegar JSON
                                    </button>
                                </div>

                                <button type="button" x-show="extRightTab === 'prompt'" @click="copyExternalPrompt()"
                                        class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase tracking-wider whitespace-nowrap transition flex items-center gap-1.5 shadow shrink-0"
                                        :class="promptCopied ? 'bg-emerald-500 text-slate-950' : 'bg-brandLight hover:bg-white text-brandDark'">
                                    <i class="fas" :class="promptCopied ? 'fa-check' : 'fa-copy'"></i>
                                    <span x-text="promptCopied ? '¡Copiado!' : 'Copiar'"></span>
                                </button>
                            </div>

                            <!-- Vista 1: Prompt -->
                            <div x-show="extRightTab === 'prompt'" class="flex-1 flex flex-col min-w-0 min-h-0 space-y-2">
                                <textarea readonly :value="externalSeoPrompt"
                                          class="psp-textarea w-full flex-1 bg-slate-900/90 text-slate-200 font-mono text-xs leading-relaxed p-3.5 rounded-xl border border-slate-800 focus:outline-none resize-none"></textarea>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400 shrink-0">
                                    <span x-text="externalPromptStats"></span>
                                    <button type="button" @click="extRightTab = 'paste'" class="text-emerald-400 hover:text-emerald-300 font-bold whitespace-nowrap">
                                        ¿Ya tienes respuesta? Pegar JSON →
                                    </button>
                                </div>
                            </div>

                            <!-- Vista 2: Pegar JSON -->
                            <div x-show="extRightTab === 'paste'" style="display: none;" class="flex-1 flex flex-col min-w-0 min-h-0 space-y-2.5">
                                <p class="text-[11px] text-slate-300 leading-relaxed shrink-0">
                                    Pega aquí el bloque JSON que devolvió tu IA externa. Se limpiarán las marcas <code class="text-amber-300">```json</code> y se rellenarán los campos automáticamente.
                                </p>

                                <textarea x-model="pastedJson"
                                          placeholder='{"meta_title": "...", "meta_description": "...", "meta_keywords": "...", "slug": "..."}'
                                          class="psp-textarea w-full flex-1 bg-slate-900/90 text-emerald-100 font-mono text-xs leading-relaxed p-3.5 rounded-xl border border-slate-700 focus:outline-none focus:border-emerald-500 resize-none"></textarea>

                                <label class="inline-flex items-center gap-2 text-[11px] text-slate-300 cursor-pointer shrink-0">
                                    <input type="checkbox" x-model="optApplySlug" class="rounded text-emerald-500">
                                    <span>
                                        Sobrescribir el campo Slug si viene en el JSON
                                        <template x-if="cfg.is_edit"><span class="text-amber-300">(cuidado en URLs publicadas)</span></template>
                                    </span>
                                </label>

                                <div x-show="pasteError" style="display: none;"
                                     class="p-2.5 rounded-xl bg-rose-500/20 border border-rose-400/40 text-rose-200 text-[11px] font-semibold shrink-0"
                                     x-text="pasteError"></div>

                                <button type="button" @click="applyPastedJson()"
                                        :disabled="!pastedJson.trim()"
                                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-40 text-slate-950 text-xs font-black uppercase tracking-wider transition flex items-center justify-center gap-2 shrink-0">
                                    <i class="fa-solid fa-check"></i> Aplicar al formulario SEO
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </template>
</div>

<script type="application/json" id="cms-page-seo-config"><?php echo json_encode($seoInit, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?></script>

<?php if (! $__env->hasRenderedOnce('ccd3dea4-4e56-4ae3-bd6f-ab9cbc2626d3')): $__env->markAsRenderedOnce('ccd3dea4-4e56-4ae3-bd6f-ab9cbc2626d3'); ?>

<script>
function pageSeoPanel() {
    const GUIDES = {
        home: {
            label: 'Página de Inicio',
            shortTip: 'Enfoca el título en qué haces + diferenciador o zona + nombre de marca.',
            detail: 'Prioriza la propuesta de valor global, tu giro principal y el nombre de la marca. Evita títulos genéricos como "Inicio" o "Home".',
            ogTip: 'Visual representativo de la marca o servicio estrella en ambiente limpio (sin texto diminuto).',
            favTip: 'Usa el Favicon global de la marca salvo que esta portada pertenezca a una sub-marca.'
        },
        service: {
            label: 'Página de Servicio',
            shortTip: 'Incluye el nombre exacto del servicio + beneficio o ubicación + CTA.',
            detail: 'Usa la palabra clave principal del servicio al inicio del Meta Título. En la descripción indica qué problema resuelve e invita a cotizar.',
            ogTip: 'Escena realista o conceptual de ese servicio en acción con los colores de la marca.',
            favTip: 'Normalmente hereda el Favicon global.'
        },
        contact: {
            label: 'Página de Contacto',
            shortTip: 'Destaca atención rápida, WhatsApp, cobertura y facilidad para cotizar.',
            detail: 'Facilita búsquedas de intención local o comercial (ej. "Contacto | Atención por WhatsApp y cotizaciones"). Menciona horarios o ciudad si aplica.',
            ogTip: 'Imagen amable de atención, oficina/estudio o comunicación directa profesional.',
            favTip: 'Normalmente hereda el Favicon global.'
        },
        about: {
            label: 'Nosotros / Corporativa',
            shortTip: 'Refuerza autoridad, experiencia, misión y confianza de marca.',
            detail: 'Ideal para búsquedas con el nombre de tu empresa. Destaca años de trayectoria, certificaciones o propuesta diferencial.',
            ogTip: 'Fotografía editorial de equipo, espacio de trabajo o estética corporativa de confianza.',
            favTip: 'Normalmente hereda el Favicon global.'
        },
        pricing: {
            label: 'Planes / Precios',
            shortTip: 'Usa términos de intención comercial: precios, planes, paquetes o cotización.',
            detail: 'Responde directamente a quien compara opciones. Aclara si hay paquetes adaptados o cotización a medida (evita inventar montos).',
            ogTip: 'Gráfica limpia y moderna que transmita orden, claridad y valor profesional.',
            favTip: 'Normalmente hereda el Favicon global.'
        },
        catalog: {
            label: 'Vitrina / Catálogo',
            shortTip: 'Resalta variedad de líneas/productos y pedido o cotización rápida.',
            detail: 'Agrupa los términos más buscados del catálogo y comunica si permiten armar lista de pedido o cotizar por WhatsApp.',
            ogTip: 'Composición atractiva de productos clave sobre fondo limpio acorde al tema.',
            favTip: 'Normalmente hereda el Favicon global.'
        },
        landing: {
            label: 'Landing de Campaña',
            shortTip: 'Máxima coherencia con el anuncio: promesa clara y llamado a la acción.',
            detail: 'Alinea el Meta Título con el mensaje del anuncio de Ads o redes sociales. En la descripción refuerza el beneficio y la acción inmediata.',
            ogTip: 'Imagen de alto impacto que destaque en el feed de WhatsApp, Facebook o LinkedIn.',
            favTip: 'Cámbialo solo si la campaña tiene una identidad visual independiente.'
        },
        guide: {
            label: 'Guía / Informativa',
            shortTip: 'Responde la duda principal de búsqueda de forma directa y útil.',
            detail: 'Usa la palabra clave principal en el título y promete en la descripción una respuesta práctica, clara o paso a paso.',
            ogTip: 'Visual editorial acorde al tema tratado.',
            favTip: 'Normalmente hereda el Favicon global.'
        },
        legal: {
            label: 'Página Legal',
            shortTip: 'Título y descripción sobrios y claros con el nombre legal o marca.',
            detail: 'Mantén un lenguaje directo y formal ("Aviso de Privacidad | Marca"). No uses ganchos publicitarios.',
            ogTip: 'Usualmente no requiere imagen llamativa; una gráfica institucional discreta basta.',
            favTip: 'Mantén el Favicon global.'
        },
        custom: {
            label: 'Página Personalizada',
            shortTip: 'Alinea título, descripción y keywords con el objetivo principal.',
            detail: 'Resume con claridad el propósito real de la página sin rellenar con palabras clave repetidas.',
            ogTip: 'Visual horizontal 16:9 coherente con el contenido y paleta del sitio.',
            favTip: 'Mantén el Favicon global salvo que sea una iniciativa independiente.'
        }
    };

    return {
        cfg: {},
        metaTitle: '',
        metaKeywords: '',
        metaDescription: '',
        faviconPath: '',
        ogImagePath: '',

        pageType: 'custom',
        editorTitle: '',
        editorSlug: '',
        extractedText: '',
        contentStats: { words: 0, headings: 0 },
        detectedContentImages: [],

        freeDescription: '',
        extraNotes: '',
        ogStyleNote: '',
        faviconStyleNote: '',

        aiModel: 'gemini-3.8-flash',
        optGenMeta: true,
        optGenOgImage: false,
        optGenFavicon: false,
        optApplySlug: false,

        internalModalOpen: false,
        aiLoading: false,
        aiError: '',
        aiWarnings: [],

        externalModalOpen: false,
        extMobilePane: 'config',
        extRightTab: 'prompt',
        extIncludeContent: true,
        extIncludeSlug: true,
        extIncludeOgPrompt: true,
        extIncludeFavPrompt: false,
        pastedJson: '',
        pasteError: '',
        promptCopied: false,

        lastOgPrompt: '',
        lastFaviconPrompt: '',

        contentImgPickerOpen: false,
        contentImgTarget: 'og',

        toastMsg: '',

        init() {
            try {
                this.cfg = JSON.parse(document.getElementById('cms-page-seo-config').textContent || '{}');
            } catch (e) {
                this.cfg = {};
            }

            this.metaTitle       = this.cfg.meta_title || '';
            this.metaKeywords    = this.cfg.meta_keywords || '';
            this.metaDescription = this.cfg.meta_description || '';
            this.faviconPath     = this.cfg.favicon_path || '';
            this.ogImagePath     = this.cfg.og_image_path || '';
            this.aiModel         = this.cfg.default_model || 'gemini-3.8-flash';

            this.$nextTick(() => {
                this.refreshPageContext();
                // Escuchar cambios de título y slug para actualizar vistas previas en vivo
                const titleEl = document.querySelector('input[name="title"]');
                const slugEl  = document.querySelector('input[name="slug"]');
                if (titleEl) {
                    titleEl.addEventListener('input', () => { this.editorTitle = titleEl.value || ''; });
                }
                if (slugEl) {
                    slugEl.addEventListener('input', () => { this.editorSlug = slugEl.value || ''; });
                }
                // Pre-marcar aplicar slug solo si es creación y slug está vacío
                this.optApplySlug = !this.cfg.is_edit && !(this.editorSlug || '').trim();
            });
        },

        flashToast(msg) {
            this.toastMsg = msg;
            setTimeout(() => { this.toastMsg = ''; }, 5000);
        },

        handleEscape() {
            if (this.contentImgPickerOpen) {
                this.contentImgPickerOpen = false;
            } else if (this.externalModalOpen) {
                this.externalModalOpen = false;
            } else if (this.internalModalOpen && !this.aiLoading) {
                this.internalModalOpen = false;
            }
        },

        get currentGuide() {
            return GUIDES[this.pageType] || GUIDES.custom;
        },

        get hasContentDetected() {
            return this.extractedText.trim().length >= 20;
        },

        get keywordChips() {
            return (this.metaKeywords || '')
                .split(',')
                .map(s => s.trim())
                .filter(Boolean)
                .slice(0, 12);
        },

        get previewUrlPath() {
            const slug = (this.editorSlug || '').trim().replace(/^\/+/, '');
            const base = this.cfg.domain || 'tusitio.com';
            if (!slug || slug === 'inicio') return base + '/';
            return base + '/' + slug;
        },

        get serpTitlePreview() {
            return (this.metaTitle || '').trim()
                || (this.editorTitle || '').trim()
                || (this.cfg.site_name || 'Título de la página');
        },

        get serpDescPreview() {
            return (this.metaDescription || '').trim()
                || (this.cfg.site_description || 'Agrega una meta descripción atractiva para mejorar el porcentaje de clics en Google y redes.');
        },

        get effectiveFaviconPreview() {
            return (this.faviconPath || '').trim() || (this.cfg.global_favicon_url || '');
        },

        dispatchFieldEvent(idOrSelector, value) {
            const el = document.querySelector(idOrSelector);
            if (!el) return;
            el.value = value ?? '';
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        },

        setOgImage(url) {
            this.ogImagePath = url || '';
            this.$nextTick(() => this.dispatchFieldEvent('#og_image_path', this.ogImagePath));
        },

        setFavicon(url) {
            this.faviconPath = url || '';
            this.$nextTick(() => this.dispatchFieldEvent('#favicon_path', this.faviconPath));
        },

        readRawContentHtml() {
            const ta = document.getElementById('content') || document.querySelector('textarea[name="content"]');
            if (ta && ta.parentElement) {
                const cmWrap = ta.parentElement.querySelector('.CodeMirror');
                if (cmWrap && cmWrap.CodeMirror && typeof cmWrap.CodeMirror.getValue === 'function') {
                    return cmWrap.CodeMirror.getValue();
                }
            }
            if (window.editor && typeof window.editor.getValue === 'function') {
                return window.editor.getValue();
            }
            return ta ? (ta.value || '') : '';
        },

        detectPageType(title, slug) {
            const raw = `${slug || ''} ${title || ''}`.toLowerCase()
                .normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            if (/(^|\s|\/)(inicio|home|portada)(\s|$)/.test(raw)) return 'home';
            if (/(contacto|contact|ubicacion|agenda|cotiza)/.test(raw)) return 'contact';
            if (/(nosotros|quienes somos|acerca|historia|empresa|equipo)/.test(raw)) return 'about';
            if (/(precio|plan|paquete|tarifa|costo)/.test(raw)) return 'pricing';
            if (/(catalogo|tienda|producto|menu|carta)/.test(raw)) return 'catalog';
            if (/(landing|promo|oferta|campana|ads)/.test(raw)) return 'landing';
            if (/(privacidad|terminos|condiciones|legal|cookies|aviso)/.test(raw)) return 'legal';
            if (/(guia|como |que es|tutorial|tips)/.test(raw)) return 'guide';
            if (/(servicio|solucion|diseno|desarrollo|marketing|consultoria)/.test(raw)) return 'service';
            return 'custom';
        },

        refreshPageContext() {
            const titleEl = document.querySelector('input[name="title"]');
            const slugEl  = document.querySelector('input[name="slug"]');
            this.editorTitle = titleEl ? (titleEl.value || '').trim() : '';
            this.editorSlug  = slugEl ? (slugEl.value || '').trim() : '';

            this.pageType = this.detectPageType(this.editorTitle, this.editorSlug);

            const html = this.readRawContentHtml();
            if (!html || !html.trim()) {
                this.extractedText = '';
                this.contentStats = { words: 0, headings: 0 };
                this.detectedContentImages = [];
                return;
            }

            const cleanedHtml = html
                .replace(/<!--[\s\S]*?-->/g, ' ')
                .replace(/<script[\s\S]*?<\/script>/gi, ' ')
                .replace(/<style[\s\S]*?<\/style>/gi, ' ')
                .replace(/<svg[\s\S]*?<\/svg>/gi, ' ');

            const doc = new DOMParser().parseFromString(cleanedHtml, 'text/html');

            // Imágenes existentes en el contenido
            const imgs = [];
            Array.from(doc.querySelectorAll('img')).forEach((el) => {
                const src = (el.getAttribute('src') || '').trim();
                if (!src || src.startsWith('data:') || imgs.includes(src)) return;
                imgs.push(src);
            });
            this.detectedContentImages = imgs;

            // Encabezados + texto legible
            const headings = Array.from(doc.querySelectorAll('h1, h2, h3'))
                .map(h => (h.textContent || '').replace(/\s+/g, ' ').trim())
                .filter(Boolean);

            const bodyText = (doc.body ? doc.body.textContent : '')
                .replace(/\s+/g, ' ')
                .trim();

            const words = bodyText ? bodyText.split(/\s+/).length : 0;
            this.contentStats = { words, headings: headings.length };

            const parts = [];
            if (headings.length > 0) {
                parts.push('Encabezados: ' + headings.slice(0, 15).join(' | '));
            }
            if (bodyText) {
                parts.push(bodyText.slice(0, 6000));
            }
            this.extractedText = parts.join('\n').trim();
        },

        openContentImgPicker(target) {
            this.refreshPageContext();
            this.contentImgTarget = target;
            this.contentImgPickerOpen = true;
        },

        pickContentImage(url) {
            if (this.contentImgTarget === 'og') {
                this.setOgImage(url);
                this.flashToast('Imagen OG tomada del contenido de la página.');
            } else {
                this.setFavicon(url);
                this.flashToast('Favicon tomado del contenido de la página.');
            }
            this.contentImgPickerOpen = false;
        },

        openInternalAiModal() {
            this.refreshPageContext();
            this.aiError = '';
            this.aiWarnings = [];
            this.optApplySlug = !this.cfg.is_edit && !(this.editorSlug || '').trim();
            this.internalModalOpen = true;
        },

        openExternalPromptModal() {
            this.refreshPageContext();
            this.extIncludeContent = this.hasContentDetected;
            this.extRightTab = 'prompt';
            this.extMobilePane = 'config';
            this.pasteError = '';
            this.pastedJson = '';
            this.optApplySlug = !this.cfg.is_edit && !(this.editorSlug || '').trim();
            this.externalModalOpen = true;
        },

        applySeoObject(d) {
            let applied = 0;

            if (typeof d.meta_title === 'string' && d.meta_title.trim()) {
                this.metaTitle = d.meta_title.trim();
                this.dispatchFieldEvent('input[name="meta_title"]', this.metaTitle);
                applied++;
            }
            if (typeof d.meta_description === 'string' && d.meta_description.trim()) {
                this.metaDescription = d.meta_description.trim();
                this.dispatchFieldEvent('textarea[name="meta_description"]', this.metaDescription);
                applied++;
            }
            if (typeof d.meta_keywords === 'string' && d.meta_keywords.trim()) {
                this.metaKeywords = d.meta_keywords.trim();
                this.dispatchFieldEvent('input[name="meta_keywords"]', this.metaKeywords);
                applied++;
            } else if (Array.isArray(d.meta_keywords) && d.meta_keywords.length > 0) {
                this.metaKeywords = d.meta_keywords.map(k => String(k).trim()).filter(Boolean).join(', ');
                this.dispatchFieldEvent('input[name="meta_keywords"]', this.metaKeywords);
                applied++;
            }
            if (this.optApplySlug && typeof d.slug === 'string' && d.slug.trim()) {
                const cleanSlug = d.slug.trim().toLowerCase()
                    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                    .replace(/[^a-z0-9-]+/g, '-').replace(/^-+|-+$/g, '');
                if (cleanSlug) {
                    this.editorSlug = cleanSlug;
                    this.dispatchFieldEvent('input[name="slug"]', cleanSlug);
                    applied++;
                }
            }
            if (typeof d.og_image_url === 'string' && d.og_image_url.trim()) {
                this.setOgImage(d.og_image_url.trim());
                applied++;
            }
            if (typeof d.favicon_url === 'string' && d.favicon_url.trim()) {
                this.setFavicon(d.favicon_url.trim());
                applied++;
            }
            if (typeof d.og_image_prompt === 'string' && d.og_image_prompt.trim()) {
                this.lastOgPrompt = d.og_image_prompt.trim();
            }
            if (typeof d.favicon_prompt === 'string' && d.favicon_prompt.trim()) {
                this.lastFaviconPrompt = d.favicon_prompt.trim();
            }

            return applied;
        },

        async runInternalSeoAi() {
            if (!this.optGenMeta && !this.optGenOgImage && !this.optGenFavicon) {
                this.aiError = 'Marca al menos una opción para generar.';
                return;
            }
            if (!this.hasContentDetected && !this.freeDescription.trim() && !this.editorTitle.trim()) {
                this.aiError = 'No hay contenido en la página todavía: escribe una explicación libre para guiar a la IA.';
                return;
            }

            this.aiLoading = true;
            this.aiError = '';
            this.aiWarnings = [];

            try {
                const res = await fetch(this.cfg.generate_seo_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.cfg.csrf_token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        page_type: this.pageType,
                        page_title: this.editorTitle,
                        page_slug: this.editorSlug,
                        content_text: this.hasContentDetected ? this.extractedText : '',
                        free_description: this.freeDescription,
                        extra_notes: this.extraNotes,
                        og_style_note: this.ogStyleNote,
                        favicon_style_note: this.faviconStyleNote,
                        model: this.aiModel,
                        generate_meta: this.optGenMeta,
                        generate_og_image: this.optGenOgImage,
                        generate_favicon: this.optGenFavicon,
                        is_edit: Boolean(this.cfg.is_edit)
                    })
                });

                const json = await res.json().catch(() => ({}));
                if (!res.ok || json.status === 'error') {
                    this.aiError = json.message || 'No se pudo generar la configuración SEO.';
                    return;
                }

                const d = json.data || {};
                this.applySeoObject(d);

                if (d.og_image_warning) this.aiWarnings.push(d.og_image_warning);
                if (d.favicon_warning) this.aiWarnings.push(d.favicon_warning);

                if (this.aiWarnings.length === 0) {
                    this.internalModalOpen = false;
                    this.flashToast('Configuración SEO y redes aplicada. Recuerda guardar la página.');
                } else {
                    this.flashToast('Metadatos SEO aplicados (revisa el aviso en la ventana).');
                }
            } catch (e) {
                this.aiError = 'Error de conexión con el servidor al generar SEO.';
            } finally {
                this.aiLoading = false;
            }
        },

        get externalSeoPrompt() {
            const g = this.currentGuide;
            const colors = this.cfg.theme_colors || {};
            const lines = [];

            lines.push(`Actúa como un Especialista Senior en SEO Técnico y Director de Arte Digital para "${this.cfg.site_name || 'Mi Sitio Web'}".`);
            if (this.cfg.site_description) {
                lines.push(`Descripción general de la marca: ${this.cfg.site_description}`);
            }
            lines.push(`Paleta de marca (referencia visual): brandDark=${colors.brandDark || '#1A0B5E'}, brandLight=${colors.brandLight || '#9484F7'}, brandBg=${colors.brandBg || '#FBFBFE'}.`);
            lines.push('');
            lines.push(`TIPO DE PÁGINA: ${g.label}`);
            lines.push(`GUÍA SEO ESPECÍFICA: ${g.detail}`);

            if (this.editorTitle) lines.push(`TÍTULO ACTUAL EN EDITOR: ${this.editorTitle}`);
            if (this.editorSlug)  lines.push(`SLUG ACTUAL: ${this.editorSlug}`);
            if (this.freeDescription.trim()) {
                lines.push('');
                lines.push('=== EXPLICACIÓN LIBRE / CONTEXTO DE LA PÁGINA ===');
                lines.push(this.freeDescription.trim());
            }
            if (this.extraNotes.trim()) {
                lines.push(`AUDIENCIA / UBICACIÓN / TONO / CTA: ${this.extraNotes.trim()}`);
            }
            if (this.extIncludeContent && this.hasContentDetected) {
                lines.push('');
                lines.push('=== CONTENIDO REAL DE LA PÁGINA ===');
                lines.push(this.extractedText.slice(0, 4500));
            }

            const jsonKeys = [
                '  "meta_title": "50 a 60 caracteres, palabra clave al inicio + marca si cabe"',
                '  "meta_description": "135 a 155 caracteres con beneficio y llamado a la acción claro"',
                '  "meta_keywords": "5 a 8 frases clave separadas por comas, en minúsculas"'
            ];
            if (this.extIncludeSlug) {
                jsonKeys.push('  "slug": "url-amigable-en-minusculas-con-guiones"');
            }
            if (this.extIncludeOgPrompt) {
                jsonKeys.push(`  "og_image_prompt": "Prompt en INGLÉS para imagen horizontal 1200x630 (16:9), estilo: ${g.ogTip}, sin texto incrustado"`);
            }
            if (this.extIncludeFavPrompt) {
                jsonKeys.push('  "favicon_prompt": "Prompt en INGLÉS para ícono/emblema cuadrado 512x512 (1:1), minimalista, alto contraste, fondo sólido limpio, sin palabras"');
            }

            lines.push('');
            lines.push('=== FORMATO DE RESPUESTA OBLIGATORIO ===');
            lines.push('Devuelve ÚNICAMENTE un bloque JSON válido (sin texto antes ni después, sin inventar precios ni datos no incluidos arriba):');
            lines.push('```json');
            lines.push('{');
            lines.push(jsonKeys.join(',\n'));
            lines.push('}');
            lines.push('```');

            return lines.join('\n');
        },

        get externalPromptStats() {
            const t = this.externalSeoPrompt || '';
            const w = t.trim() ? t.trim().split(/\s+/).length : 0;
            return `${t.length.toLocaleString('es-MX')} car. · ~${w.toLocaleString('es-MX')} palabras`;
        },

        async copyExternalPrompt() {
            const ok = await this.copyText(this.externalSeoPrompt, false);
            if (ok) {
                this.promptCopied = true;
                setTimeout(() => { this.promptCopied = false; }, 2200);
            }
        },

        async copyText(text, notify = true) {
            try {
                await navigator.clipboard.writeText(text || '');
                if (notify) this.flashToast('Copiado al portapapeles.');
                return true;
            } catch (e) {
                alert('No se pudo copiar automáticamente. Selecciona el texto y presiona Ctrl+C.');
                return false;
            }
        },

        applyPastedJson() {
            this.pasteError = '';
            let raw = (this.pastedJson || '').trim();
            if (!raw) return;

            raw = raw
                .replace(/^\s*```(?:json)?\s*\n?/i, '')
                .replace(/\n?\s*```\s*$/i, '')
                .trim();

            const firstBrace = raw.indexOf('{');
            const lastBrace  = raw.lastIndexOf('}');
            if (firstBrace > -1 && lastBrace > firstBrace) {
                raw = raw.slice(firstBrace, lastBrace + 1);
            }

            let parsed = null;
            try {
                parsed = JSON.parse(raw);
            } catch (e) {
                this.pasteError = 'No se detectó un JSON válido. Copia el bloque completo entre { y }.';
                return;
            }

            const count = this.applySeoObject(parsed);
            if (count === 0 && !parsed.og_image_prompt && !parsed.favicon_prompt) {
                this.pasteError = 'El JSON no contiene meta_title, meta_description, meta_keywords ni prompts visuales.';
                return;
            }

            this.externalModalOpen = false;
            this.flashToast(`Se aplicaron ${count} campo(s) SEO desde la respuesta externa. Recuerda guardar la página.`);
        }
    };
}
</script>

<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/partials/page-seo-panel.blade.php ENDPATH**/ ?>