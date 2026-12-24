<?php
    $seoAllSettings = \App\Models\Setting::pluck('value', 'key')->toArray();

    $seoAiEnabled = ($seoAllSettings['ai_enabled'] ?? '0') === '1';
    if (class_exists(\App\Services\GeminiService::class)) {
        try {
            $seoAiEnabled = app(\App\Services\GeminiService::class)->isEnabled();
        } catch (\Throwable $e) {
            // Mantiene el respaldo basado en settings si el servicio no puede resolverse
        }
    }

    $seoAiModels  = class_exists(\App\Services\GeminiService::class)
        ? \App\Services\GeminiService::availableModels()
        : [];

    $seoLegacyModels = [
        'gemini-2.5-flash'      => 'gemini-3.8-flash',
        'gemini-2.5-flash-lite' => 'gemini-3.5-flash-lite',
        'gemini-2.5-pro'        => 'gemini-3.1-pro-preview',
    ];
    $seoDefaultModel = trim((string) ($seoAllSettings['ai_default_model'] ?? 'gemini-3.8-flash'));
    if ($seoDefaultModel === '') {
        $seoDefaultModel = 'gemini-3.8-flash';
    }
    if (isset($seoLegacyModels[$seoDefaultModel])) {
        $seoDefaultModel = $seoLegacyModels[$seoDefaultModel];
    }
    if (!empty($seoAiModels) && !array_key_exists($seoDefaultModel, $seoAiModels)) {
        $seoDefaultModel = (string) array_key_first($seoAiModels);
    }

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
        $seoDomain = rtrim(preg_replace('#^https?://#i', '', trim((string) $seoTenant->custom_domain)), '/');
    }

    $seoRawFavicon = trim((string) ($seoAllSettings['favicon'] ?? ''));
    $seoGlobalFaviconUrl = $seoRawFavicon !== ''
        ? (preg_match('#^https?://#i', $seoRawFavicon) ? $seoRawFavicon : asset('storage/' . ltrim($seoRawFavicon, '/')))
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

    $seoIsEdit = isset($post) && !empty($post->id);

    $postSeoInit = [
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
        'meta_title'         => (string) old('meta_title', $post->meta_title ?? ''),
        'meta_keywords'      => (string) old('meta_keywords', $post->meta_keywords ?? ''),
        'meta_description'   => (string) old('meta_description', $post->meta_description ?? ''),
        'og_image_path'      => (string) old('og_image_path', $post->og_image_path ?? ''),
        'featured_image'     => (string) old('featured_image', $post->featured_image ?? ''),
    ];
?>

<?php if (! $__env->hasRenderedOnce('23234cc8-8732-4a37-9751-47c215932d61')): $__env->markAsRenderedOnce('23234cc8-8732-4a37-9751-47c215932d61'); ?>
<style>
    .bsp-backdrop {
        z-index: 114;
    }
    .bsp-sub-backdrop {
        z-index: 126;
    }
    .bsp-og-frame {
        aspect-ratio: 16 / 9;
        width: 100%;
        overflow: hidden;
        background: #f1f5f9;
    }
    .bsp-top-grid,
    .bsp-og-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem;
    }
    @media (min-width: 1024px) {
        .bsp-top-grid {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            align-items: start;
        }
        .bsp-og-grid {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            align-items: start;
            gap: 1.25rem;
        }
        .bsp-ext-shell {
            width: 100% !important;
            max-width: 90rem !important;
            height: 92dvh !important;
        }
        .bsp-ext-body {
            display: grid !important;
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr) !important;
            grid-template-rows: minmax(0, 1fr) !important;
        }
        .bsp-ext-left,
        .bsp-ext-right {
            display: flex !important;
            flex-direction: column !important;
            min-width: 0 !important;
            min-height: 0 !important;
            width: 100% !important;
            height: 100% !important;
            overflow: hidden !important;
        }
        .bsp-dark-card {
            display: flex !important;
            flex-direction: column !important;
            flex: 1 1 0% !important;
            width: 100% !important;
            min-width: 0 !important;
            min-height: 0 !important;
            overflow: hidden !important;
        }
        .bsp-textarea {
            width: 100% !important;
            flex: 1 1 0% !important;
            min-height: 240px !important;
        }
    }
    @media (max-width: 1023px) {
        .bsp-ext-shell {
            height: 95dvh;
        }
        .bsp-textarea {
            width: 100%;
            min-height: 280px;
        }
    }
</style>
<?php endif; ?>

<div x-data="postSeoPanel()"
     x-init="init()"
     @blog-seo-applied.window="handleExternalSeoApplied($event.detail)"
     @keydown.escape.window="handleEscape()"
     class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-gray-100 space-y-6">

    <!-- ENCABEZADO + BOTONES IA INTERNA Y PROMPT EXTERNO -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3">
        <div>
            <h3 class="text-sm font-bold uppercase tracking-widest text-brandDark">
                Motores de Búsqueda (SEO) y Redes Sociales
            </h3>
            <p class="text-[11px] text-gray-500 mt-0.5">
                Optimiza cómo aparece este artículo en Google, WhatsApp, Facebook y LinkedIn. Si dejas la imagen OG vacía, hereda automáticamente la <strong>Imagen de Portada</strong>.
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
                      title="La IA interna está desactivada o falta configurar la API Key en Configuración Global; usa Prompt SEO">
                    <i class="fa-solid fa-circle-info"></i> IA interna apagada
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Notificación temporal -->
    <div x-show="toastMsg" style="display: none;"
         class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
        <i class="fa-solid fa-circle-check"></i>
        <span x-text="toastMsg"></span>
    </div>

    <!-- VISTA PREVIA GOOGLE SERP + GUÍA SEO SEGÚN FORMATO DEL ARTÍCULO -->
    <div class="bsp-top-grid">
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-1.5">
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-400">
                <span><i class="fa-brands fa-google mr-1"></i> Vista previa en Google</span>
                <span x-text="metaTitle.length + ' / 60 · ' + metaDescription.length + ' / 155'"></span>
            </div>
            <div class="text-[11px] text-slate-600 flex items-center gap-1.5 truncate">
                <img :src="cfg.global_favicon_url" x-show="cfg.global_favicon_url" style="display: none;" class="w-4 h-4 rounded-sm object-cover shrink-0">
                <span class="font-medium text-slate-800" x-text="cfg.site_name"></span>
                <span class="text-slate-400">›</span>
                <span class="font-mono text-slate-500 truncate" x-text="previewUrlPath"></span>
            </div>
            <div class="text-base font-semibold text-blue-700 leading-snug line-clamp-1"
                 x-text="serpTitlePreview"></div>
            <p class="text-xs text-slate-600 leading-relaxed line-clamp-2"
               x-text="serpDescPreview"></p>
        </div>

        <div class="bg-indigo-50/60 border border-indigo-100 rounded-2xl p-4 space-y-1.5 text-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="font-black uppercase tracking-wider text-[10px] text-indigo-800">
                    <i class="fa-solid fa-lightbulb mr-1 text-amber-500"></i> Guía SEO: <span x-text="currentGuide.label"></span>
                </span>
                <button type="button" @click="refreshPostContext()" class="text-[10px] font-bold text-indigo-600 hover:underline">
                    Detectar formato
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
                   placeholder="Vacío = usa el título principal del artículo"
                   class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-sm">
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="block text-xs font-bold uppercase text-gray-500">Palabras Clave (Keywords)</label>
                <span class="text-[10px] text-gray-400" x-text="keywordChips.length + ' etiqueta(s)'"></span>
            </div>
            <input type="text" name="meta_keywords" x-model="metaKeywords"
                   placeholder="guía crm, whatsapp ventas, automatización pyme"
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
                  placeholder="Vacío = hereda el Resumen (Excerpt) del artículo o la descripción global del sitio."
                  class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-sm"></textarea>
    </div>

    <!-- TARJETA VISUAL: IMAGEN REDES SOCIALES (OG IMAGE) CON HERENCIA DE PORTADA -->
    <div class="bg-gray-50 border border-gray-200 rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-brandDark">
                    <i class="fa-solid fa-share-nodes text-brandLight mr-1"></i> Imagen para Redes Sociales (OG Image)
                </label>
                <p class="text-[11px] text-gray-500">
                    Recomendada horizontal <strong>1200×630 px</strong> (16:9). Si queda vacía, WhatsApp, Facebook y LinkedIn usarán la <strong>Imagen de Portada</strong> del artículo.
                </p>
            </div>

            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold"
                  :class="ogImagePath.trim() ? 'bg-indigo-100 text-indigo-800' : (isUsingFeaturedFallback ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600')"
                  x-text="ogImagePath.trim() ? 'OG propia asignada' : (isUsingFeaturedFallback ? 'Heredando Imagen de Portada' : 'Sin imagen social')"></span>
        </div>

        <div class="bsp-og-grid">
            <!-- Simulador tarjeta social -->
            <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm">
                <div class="bsp-og-frame relative flex items-center justify-center">
                    <template x-if="effectiveOgPreview">
                        <img :src="effectiveOgPreview" alt="Vista previa OG del artículo" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!effectiveOgPreview">
                        <div class="text-center p-6 text-slate-400 space-y-1.5">
                            <i class="fa-regular fa-image text-3xl text-slate-300"></i>
                            <p class="text-xs font-semibold text-slate-500">Sin imagen OG ni portada asignada</p>
                            <p class="text-[11px]">Asigna una portada arriba, elige de la Biblioteca o genérala con IA.</p>
                        </div>
                    </template>
                </div>
                <div class="px-3.5 py-2.5 bg-slate-50 border-t border-gray-200">
                    <div class="text-[10px] uppercase tracking-wider text-slate-500 truncate" x-text="cfg.domain"></div>
                    <div class="text-xs font-bold text-slate-900 truncate" x-text="serpTitlePreview"></div>
                    <div class="text-[11px] text-slate-600 truncate" x-text="serpDescPreview"></div>
                </div>
            </div>

            <!-- Controles URL y acciones rápidas -->
            <div class="space-y-3">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">URL de Imagen OG (opcional)</label>
                    <input type="text" id="og_image_path" name="og_image_path" x-model="ogImagePath"
                           placeholder="Vacío = hereda la Imagen de Portada"
                           class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-xs font-mono">
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="openModal('og_image_path')"
                            class="bg-brandDark hover:bg-brandLight text-white px-3.5 py-2 rounded-xl flex items-center gap-1.5 text-xs font-bold transition shadow-sm whitespace-nowrap">
                        <i class="fas fa-images"></i> Biblioteca
                    </button>

                    <button type="button" @click="openContentImgPicker()"
                            class="bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 px-3 py-2 rounded-xl flex items-center gap-1.5 text-xs font-bold transition whitespace-nowrap"
                            title="Elegir una de las imágenes insertadas en el cuerpo del artículo">
                        <i class="fa-solid fa-layer-group"></i> Del contenido
                    </button>

                    <button type="button" x-show="editorFeaturedImage.trim() && ogImagePath.trim() !== editorFeaturedImage.trim()" style="display: none;"
                            @click="copyFeaturedToOg()"
                            class="bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 px-3 py-2 rounded-xl flex items-center gap-1.5 text-xs font-bold transition whitespace-nowrap">
                        <i class="fa-solid fa-copy"></i> Usar Portada
                    </button>

                    <button type="button" x-show="ogImagePath.trim()" style="display: none;"
                            @click="copyOgToFeatured()"
                            class="bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 px-3 py-2 rounded-xl flex items-center gap-1.5 text-xs font-bold transition whitespace-nowrap"
                            title="Copiar esta imagen también al campo Imagen de Portada">
                        <i class="fa-solid fa-arrow-up-from-bracket"></i> Usar como Portada
                    </button>

                    <button type="button" x-show="ogImagePath.trim()" style="display: none;" @click="setOgImage('')"
                            class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-3 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap">
                        Limpiar
                    </button>
                </div>

                <p class="text-[11px] text-slate-500 leading-relaxed">
                    Si tu portada de blog ya es horizontal (16:9), puedes dejar este campo vacío y el CMS la compartirá automáticamente en redes sociales. Usa una imagen OG distinta solo si deseas un diseño especial para WhatsApp o Facebook.
                </p>
            </div>
        </div>
    </div>

    <!-- Prompt visual sugerido para portada OG (cuando viene de IA interna o externa) -->
    <div x-show="lastOgPrompt" style="display: none;"
         class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4 space-y-2">
        <div class="flex items-center justify-between gap-2">
            <h4 class="text-xs font-black uppercase tracking-wider text-amber-900">
                <i class="fa-solid fa-palette mr-1"></i> Prompt sugerido para portada / Imagen OG (1200×630 · 16:9)
            </h4>
            <div class="flex items-center gap-3">
                <button type="button" @click="copyText(lastOgPrompt)" class="text-xs font-bold text-indigo-700 hover:underline">Copiar</button>
                <button type="button" @click="lastOgPrompt = ''" class="text-xs font-bold text-amber-800 hover:underline">Ocultar</button>
            </div>
        </div>
        <p class="text-[11px] font-mono text-gray-700 bg-white p-3 rounded-xl border border-amber-200 leading-relaxed" x-text="lastOgPrompt"></p>
    </div>

    <!-- =====================================================================
         SUB-MODAL: ELEGIR IMAGEN DESDE EL CONTENIDO DEL ARTÍCULO
         ===================================================================== -->
    <template x-teleport="body">
        <div x-show="contentImgPickerOpen" style="display: none;"
             @click.self="contentImgPickerOpen = false"
             class="bsp-sub-backdrop fixed inset-0 flex items-center justify-center bg-slate-950/75 backdrop-blur-sm p-3">
            <div @click.stop class="bg-white rounded-2xl sm:rounded-3xl max-w-3xl w-full max-h-[82dvh] flex flex-col overflow-hidden shadow-2xl border border-gray-100">
                <div class="px-5 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-black uppercase text-brandDark">
                            Imágenes detectadas en este artículo
                        </h4>
                        <p class="text-[11px] text-gray-500">Haz clic para asignarla como <strong>Imagen OG (Redes Sociales)</strong>.</p>
                    </div>
                    <button type="button" @click="contentImgPickerOpen = false" class="text-gray-400 hover:text-gray-800 text-xl">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 bg-gray-50/40">
                    <div x-show="detectedContentImages.length === 0" class="text-center py-10 text-xs text-gray-500">
                        <i class="fa-regular fa-images text-3xl text-gray-300 mb-2"></i>
                        <p>No se encontraron etiquetas <code class="font-mono">&lt;img&gt;</code> dentro del cuerpo del artículo.</p>
                        <p class="mt-1">Usa <strong>Biblioteca</strong>, <strong>Usar Portada</strong> o <strong>Generar SEO con IA</strong>.</p>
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
         MODAL 1: GENERAR SEO DE BLOG CON IA INTERNA (+ EXCERPT + OG OPCIONAL)
         ===================================================================== -->
    <?php if($seoAiEnabled): ?>
    <template x-teleport="body">
        <div x-show="internalModalOpen" style="display: none;"
             @click.self="if(!aiLoading) internalModalOpen = false"
             class="bsp-backdrop fixed inset-0 flex items-center justify-center bg-brandDark/80 backdrop-blur-sm p-2 sm:p-4"
             x-transition>
            <div @click.stop class="bg-white rounded-2xl sm:rounded-3xl shadow-2xl w-full max-w-3xl max-h-[92dvh] flex flex-col overflow-hidden border border-gray-100">

                <div class="px-5 py-4 bg-brandDark text-white flex items-center justify-between gap-3 shrink-0">
                    <div class="min-w-0">
                        <h3 class="font-black text-base tracking-wide truncate">
                            <i class="fa-solid fa-wand-magic-sparkles text-brandLight mr-1.5"></i>
                            Generar SEO del Artículo con IA
                        </h3>
                        <p class="text-[11px] text-purple-200/80 truncate">
                            Lee el contenido real del editor para crear metadatos, excerpt e imagen OG opcional.
                        </p>
                    </div>
                    <button type="button" @click="internalModalOpen = false" :disabled="aiLoading" class="text-purple-200 hover:text-white text-xl p-1">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4 bg-gray-50/50">

                    <!-- Detector de contenido -->
                    <div class="p-3.5 rounded-2xl border text-xs flex flex-wrap items-center justify-between gap-2"
                         :class="hasContentDetected ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900'">
                        <div class="flex items-center gap-2 min-w-0">
                            <i class="fa-solid" :class="hasContentDetected ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-amber-600'"></i>
                            <span x-show="hasContentDetected" style="display: none;">
                                <strong>Contenido detectado:</strong> <span x-text="contentStats.words"></span> palabras · <span x-text="contentStats.headings"></span> H2/H3 · <span x-text="detectedContentImages.length"></span> img.
                            </span>
                            <span x-show="!hasContentDetected">
                                <strong>Sin contenido en el editor aún.</strong> Describe abajo de qué tratará el artículo para guiar a la IA.
                            </span>
                        </div>
                        <button type="button" @click="refreshPostContext()" class="text-[11px] font-bold underline shrink-0">
                            Volver a leer
                        </button>
                    </div>

                    <!-- Tipo editorial + Modelo IA -->
                    <div class="bg-white p-4 rounded-2xl border border-gray-200 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Formato del artículo</label>
                                <select x-model="articleType"
                                        class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs font-semibold text-brandDark">
                                    <option value="blog_post">Artículo General de Blog</option>
                                    <option value="blog_guide">Guía Práctica / Tutorial</option>
                                    <option value="blog_comparativa">Comparativa / Versus</option>
                                    <option value="blog_caso_exito">Caso de Éxito / Estudio</option>
                                    <option value="blog_noticias">Tendencias / Noticias</option>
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
                            <div class="text-indigo-800"><strong>Imagen OG:</strong> <span x-text="currentGuide.ogTip"></span></div>
                        </div>
                    </div>

                    <!-- Explicación libre / Notas -->
                    <div class="bg-white p-4 rounded-2xl border space-y-2"
                         :class="!hasContentDetected ? 'border-amber-300 ring-2 ring-amber-200/50' : 'border-gray-200'">
                        <label class="block text-xs font-bold uppercase"
                               :class="!hasContentDetected ? 'text-amber-900' : 'text-gray-600'">
                            <span x-text="hasContentDetected ? 'Palabra clave / enfoque adicional (opcional)' : 'Explicación libre del artículo * (editor vacío)'"></span>
                        </label>
                        <textarea x-model="freeDescription" rows="3"
                                  :placeholder="freeDescriptionPlaceholder"
                                  class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight"></textarea>
                    </div>

                    <!-- Qué generar -->
                    <div class="bg-white p-4 rounded-2xl border border-gray-200 space-y-3">
                        <label class="block text-xs font-black uppercase tracking-wider text-brandDark">¿Qué deseas generar?</label>

                        <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                               :class="optGenMeta ? 'bg-indigo-50/70 border-indigo-300' : 'bg-gray-50 border-gray-200'">
                            <input type="checkbox" x-model="optGenMeta" class="mt-0.5 rounded text-indigo-600">
                            <div class="text-xs">
                                <strong class="text-gray-900">Metadatos SEO</strong>
                                <span class="block text-[11px] text-gray-500">Meta Título (50–60 car.), Meta Descripción (135–155 car.), Keywords y Slug.</span>
                            </div>
                        </label>

                        <label x-show="optGenMeta" class="flex items-center gap-2 px-3 text-[11px] text-gray-600 cursor-pointer">
                            <input type="checkbox" x-model="optApplySlug" class="rounded text-indigo-600">
                            <span>
                                Aplicar también el Slug sugerido
                                <template x-if="cfg.is_edit">
                                    <span class="text-amber-700 font-semibold"> (Cuidado: cambiar la URL de un artículo publicado puede romper enlaces)</span>
                                </template>
                            </span>
                        </label>

                        <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                               :class="optGenExcerpt ? 'bg-emerald-50/70 border-emerald-300' : 'bg-gray-50 border-gray-200'">
                            <input type="checkbox" x-model="optGenExcerpt" class="mt-0.5 rounded text-emerald-600">
                            <div class="text-xs">
                                <strong class="text-gray-900">Generar Resumen (Excerpt)</strong>
                                <span class="block text-[11px] text-gray-500">Rellena el campo Resumen (2 líneas atractivas) para las tarjetas del listado del blog.</span>
                            </div>
                        </label>

                        <div class="p-3 rounded-xl border space-y-2.5 transition"
                             :class="optGenOgImage ? 'bg-purple-50/70 border-purple-300' : 'bg-gray-50 border-gray-200'">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" x-model="optGenOgImage" class="mt-0.5 rounded text-purple-600">
                                <div class="text-xs">
                                    <strong class="text-gray-900">Generar Imagen para Redes / Portada (16:9 WebP)</strong>
                                    <span class="block text-[11px] text-gray-500">Se guarda en tu Biblioteca y se asigna automáticamente. Consume saldo adicional de imagen IA.</span>
                                </div>
                            </label>
                            <div x-show="optGenOgImage" style="display: none;" class="space-y-2 pl-6">
                                <input type="text" x-model="ogStyleNote"
                                       placeholder="Estilo visual opcional (ej. fotografía editorial minimalista, iluminación natural, sin texto)"
                                       class="w-full px-3 py-2 bg-white rounded-lg border border-purple-200 text-xs focus:outline-none">
                                <label class="inline-flex items-center gap-2 text-[11px] font-semibold text-purple-900 cursor-pointer">
                                    <input type="checkbox" x-model="optAlsoSetFeatured" class="rounded text-purple-600">
                                    Usar también como Imagen de Portada si el campo está vacío
                                </label>
                            </div>
                        </div>
                    </div>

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
                            <i class="fa-solid fa-spinner fa-spin" x-show="aiLoading" style="display: none;"></i>
                            <i class="fa-solid fa-wand-magic-sparkles" x-show="!aiLoading"></i>
                            <span x-text="aiLoading ? 'Generando SEO...' : 'Generar y Aplicar'"></span>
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
             class="bsp-backdrop fixed inset-0 flex items-center justify-center bg-brandDark/80 backdrop-blur-sm p-2 sm:p-4 lg:p-5"
             x-transition>
            <div @click.stop class="bsp-ext-shell bg-white rounded-2xl sm:rounded-3xl shadow-2xl w-full max-w-7xl flex flex-col overflow-hidden border border-gray-100">

                <div class="px-4 py-3 sm:px-6 sm:py-3.5 bg-brandDark text-white flex items-center justify-between gap-3 shrink-0">
                    <div class="min-w-0">
                        <h3 class="font-black text-sm sm:text-base lg:text-lg tracking-wide truncate">
                            <i class="fa-solid fa-terminal text-amber-300 mr-1.5"></i>
                            Prompt SEO para Artículo de Blog (IA externa)
                        </h3>
                        <p class="text-[11px] text-purple-200/80 truncate">
                            Genera metadatos, excerpt y prompt de portada OG en JSON, listo para copiar y pegar de vuelta.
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
                <div class="bsp-ext-body flex-1 min-h-0 flex flex-col overflow-hidden bg-gray-50/60">

                    <!-- COLUMNA IZQUIERDA -->
                    <div :class="extMobilePane === 'config' ? 'flex' : 'hidden'"
                         class="bsp-ext-left flex-1 flex-col min-h-0 overflow-hidden">
                        <div class="flex-1 overflow-y-auto p-3 sm:p-5 space-y-4 min-h-0">

                            <div class="p-3.5 rounded-2xl border text-xs flex flex-wrap items-center justify-between gap-2"
                                 :class="hasContentDetected ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900'">
                                <div class="flex items-center gap-2 min-w-0">
                                    <i class="fa-solid" :class="hasContentDetected ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-amber-600'"></i>
                                    <span x-show="hasContentDetected" style="display: none;">
                                        <strong>Contenido detectado:</strong> <span x-text="contentStats.words"></span> palabras · <span x-text="contentStats.headings"></span> H2/H3.
                                    </span>
                                    <span x-show="!hasContentDetected">
                                        <strong>Sin contenido detectado aún.</strong> Escribe la explicación libre abajo.
                                    </span>
                                </div>
                                <button type="button" @click="refreshPostContext()" class="text-[11px] font-bold underline shrink-0">Re-leer</button>
                            </div>

                            <div class="bg-white p-4 rounded-2xl border border-gray-200 space-y-3">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1.5">Formato del artículo</label>
                                    <select x-model="articleType"
                                            class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-sm font-semibold text-brandDark">
                                        <option value="blog_post">Artículo General de Blog</option>
                                        <option value="blog_guide">Guía Práctica / Tutorial</option>
                                        <option value="blog_comparativa">Comparativa / Versus</option>
                                        <option value="blog_caso_exito">Caso de Éxito / Estudio</option>
                                        <option value="blog_noticias">Tendencias / Noticias</option>
                                    </select>
                                </div>

                                <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-100 text-xs text-indigo-950 space-y-1">
                                    <div class="font-black uppercase tracking-wider text-[10px] text-indigo-800">
                                        <i class="fa-solid fa-book-open mr-1"></i> Buenas prácticas: <span x-text="currentGuide.label"></span>
                                    </div>
                                    <p class="text-[11px] leading-relaxed" x-text="currentGuide.detail"></p>
                                    <p class="text-[11px]"><strong>Imagen OG:</strong> <span x-text="currentGuide.ogTip"></span></p>
                                </div>
                            </div>

                            <div class="bg-white p-4 rounded-2xl border border-gray-200 space-y-3">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">
                                        <span x-text="hasContentDetected ? 'Contexto / keyword principal (opcional)' : 'Explicación libre del artículo *'"></span>
                                    </label>
                                    <textarea x-model="freeDescription" rows="3"
                                              placeholder="Describe el tema principal, enfoque y qué duda resuelve el artículo..."
                                              class="w-full px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight"></textarea>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">
                                        Audiencia / Ciudad / Tono (opcional)
                                    </label>
                                    <input type="text" x-model="extraNotes"
                                           placeholder="Ej. PyMEs en México; tono didáctico y claro"
                                           class="w-full px-3.5 py-2 bg-gray-50 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">
                                </div>
                            </div>

                            <div class="bg-white p-4 rounded-2xl border border-gray-200 space-y-2.5">
                                <label class="block text-xs font-bold uppercase text-gray-500">Qué incluir en el prompt</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                        <input type="checkbox" x-model="extIncludeContent" :disabled="!hasContentDetected" class="rounded text-brandDark">
                                        <span>Incluir texto extraído</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                        <input type="checkbox" x-model="extIncludeExcerpt" class="rounded text-brandDark">
                                        <span>Sugerir Resumen (Excerpt)</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                        <input type="checkbox" x-model="extIncludeSlug" class="rounded text-brandDark">
                                        <span>Sugerir Slug amigable</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                                        <input type="checkbox" x-model="extIncludeOgPrompt" class="rounded text-brandDark">
                                        <span>Prompt visual para Imagen OG</span>
                                    </label>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- COLUMNA DERECHA -->
                    <div :class="extMobilePane === 'output' ? 'flex' : 'hidden'"
                         class="bsp-ext-right flex-1 flex-col p-3 sm:p-5 lg:border-l border-gray-200/80 min-h-0 overflow-hidden">
                        <div class="bsp-dark-card bg-slate-950 text-slate-100 rounded-2xl p-4 sm:p-5 flex flex-col flex-1 min-h-0 border border-slate-800 shadow-lg space-y-3">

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

                            <div x-show="extRightTab === 'prompt'" class="flex-1 flex flex-col min-w-0 min-h-0 space-y-2">
                                <textarea readonly :value="externalSeoPrompt"
                                          class="bsp-textarea w-full flex-1 bg-slate-900/90 text-slate-200 font-mono text-xs leading-relaxed p-3.5 rounded-xl border border-slate-800 focus:outline-none resize-none"></textarea>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400 shrink-0">
                                    <span x-text="externalPromptStats"></span>
                                    <button type="button" @click="extRightTab = 'paste'" class="text-emerald-400 hover:text-emerald-300 font-bold whitespace-nowrap">
                                        ¿Ya tienes respuesta? Pegar JSON →
                                    </button>
                                </div>
                            </div>

                            <div x-show="extRightTab === 'paste'" style="display: none;" class="flex-1 flex flex-col min-w-0 min-h-0 space-y-2.5">
                                <p class="text-[11px] text-slate-300 leading-relaxed shrink-0">
                                    Pega aquí el bloque JSON que devolvió tu IA externa. Se rellenarán automáticamente Meta Título, Descripción, Keywords, Excerpt y Slug.
                                </p>

                                <textarea x-model="pastedJson"
                                          placeholder='{"meta_title": "...", "meta_description": "...", "meta_keywords": "...", "excerpt": "..."}'
                                          class="bsp-textarea w-full flex-1 bg-slate-900/90 text-emerald-100 font-mono text-xs leading-relaxed p-3.5 rounded-xl border border-slate-700 focus:outline-none focus:border-emerald-500 resize-none"></textarea>

                                <label class="inline-flex items-center gap-2 text-[11px] text-slate-300 cursor-pointer shrink-0">
                                    <input type="checkbox" x-model="optApplySlug" class="rounded text-emerald-500">
                                    <span>
                                        Sobrescribir el Slug si viene en el JSON
                                        <template x-if="cfg.is_edit"><span class="text-amber-300">(cuidado en artículos publicados)</span></template>
                                    </span>
                                </label>

                                <div x-show="pasteError" style="display: none;"
                                     class="p-2.5 rounded-xl bg-rose-500/20 border border-rose-400/40 text-rose-200 text-[11px] font-semibold shrink-0"
                                     x-text="pasteError"></div>

                                <button type="button" @click="applyPastedJson()"
                                        :disabled="!pastedJson.trim()"
                                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-40 text-slate-950 text-xs font-black uppercase tracking-wider transition flex items-center justify-center gap-2 shrink-0">
                                    <i class="fa-solid fa-check"></i> Aplicar SEO al Artículo
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </template>
</div>

<script type="application/json" id="cms-post-seo-config"><?php echo json_encode($postSeoInit, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>

<?php if (! $__env->hasRenderedOnce('fcb3fbda-c254-4e82-ae06-a10e08d47e92')): $__env->markAsRenderedOnce('fcb3fbda-c254-4e82-ae06-a10e08d47e92'); ?>

<script>
function postSeoPanel() {
    const GUIDES = {
        blog_post: {
            label: 'Artículo General',
            shortTip: 'Coloca la palabra clave principal al inicio del Meta Título y usa una descripción clara con gancho.',
            detail: 'Responde la intención de búsqueda principal desde el título. En la meta descripción resume qué aprenderá el lector e invita a leer el artículo.',
            ogTip: 'Imagen editorial horizontal 16:9 representativa del tema, limpia y sin texto pequeño.'
        },
        blog_guide: {
            label: 'Guía / Tutorial',
            shortTip: 'Promete una solución práctica paso a paso en el título y descripción.',
            detail: 'Funciona muy bien usar formatos tipo "Cómo...", "Guía paso a paso..." o "Checklist de..." con el beneficio concreto que obtendrá el lector.',
            ogTip: 'Escena o ilustración conceptual limpia que sugiera aprendizaje o proceso.'
        },
        blog_comparativa: {
            label: 'Comparativa',
            shortTip: 'Usa términos de decisión: vs., diferencias, pros y contras, cuál elegir.',
            detail: 'Ideal para búsquedas de evaluación comercial. Aclara en la descripción qué opciones comparas y a quién le conviene cada una.',
            ogTip: 'Visual balanceado de contraste editorial con los colores de marca.'
        },
        blog_caso_exito: {
            label: 'Caso de Éxito',
            shortTip: 'Resalta el problema resuelto y la transformación lograda (sin inventar cifras).',
            detail: 'Enfoca el título en el resultado tangible o industria abordada, y usa la descripción para adelantar el enfoque aplicado.',
            ogTip: 'Fotografía profesional de entorno real, equipo o resultados en estilo limpio.'
        },
        blog_noticias: {
            label: 'Tendencias / Noticias',
            shortTip: 'Enfatiza relevancia actual, contexto e impacto práctico para tu audiencia.',
            detail: 'Resume qué cambió y por qué importa ahora. Evita títulos sensacionalistas sin sustento en el texto.',
            ogTip: 'Composición editorial moderna que transmita actualidad y claridad.'
        }
    };

    return {
        cfg: {},
        metaTitle: '',
        metaKeywords: '',
        metaDescription: '',
        ogImagePath: '',
        editorFeaturedImage: '',

        articleType: 'blog_post',
        editorTitle: '',
        editorSlug: '',
        editorExcerpt: '',
        extractedText: '',
        contentStats: { words: 0, headings: 0 },
        detectedContentImages: [],

        freeDescription: '',
        extraNotes: '',
        ogStyleNote: '',

        aiModel: 'gemini-3.8-flash',
        optGenMeta: true,
        optGenExcerpt: false,
        optGenOgImage: false,
        optAlsoSetFeatured: true,
        optApplySlug: false,

        internalModalOpen: false,
        aiLoading: false,
        aiError: '',
        aiWarnings: [],

        externalModalOpen: false,
        extMobilePane: 'config',
        extRightTab: 'prompt',
        extIncludeContent: true,
        extIncludeExcerpt: true,
        extIncludeSlug: true,
        extIncludeOgPrompt: true,
        pastedJson: '',
        pasteError: '',
        promptCopied: false,

        lastOgPrompt: '',
        contentImgPickerOpen: false,
        toastMsg: '',
        _toastTimer: null,

        init() {
            try {
                this.cfg = JSON.parse(document.getElementById('cms-post-seo-config').textContent || '{}');
            } catch (e) {
                this.cfg = {};
            }

            this.metaTitle           = this.cfg.meta_title || '';
            this.metaKeywords        = this.cfg.meta_keywords || '';
            this.metaDescription     = this.cfg.meta_description || '';
            this.ogImagePath         = this.cfg.og_image_path || '';
            this.editorFeaturedImage = this.cfg.featured_image || '';
            this.aiModel             = this.cfg.default_model || 'gemini-3.8-flash';

            this.$nextTick(() => {
                this.refreshPostContext();
                const titleEl   = document.querySelector('input[name="title"]');
                const slugEl    = document.querySelector('input[name="slug"]');
                const excerptEl = document.querySelector('textarea[name="excerpt"]');
                const featEl    = document.querySelector('#featured_image, input[name="featured_image"]');

                if (titleEl)   titleEl.addEventListener('input', () => { this.editorTitle = titleEl.value || ''; });
                if (slugEl)    slugEl.addEventListener('input', () => { this.editorSlug = slugEl.value || ''; });
                if (excerptEl) excerptEl.addEventListener('input', () => { this.editorExcerpt = excerptEl.value || ''; });
                if (featEl) {
                    const syncFeat = () => { this.editorFeaturedImage = featEl.value || ''; };
                    featEl.addEventListener('input', syncFeat);
                    featEl.addEventListener('change', syncFeat);
                }

                this.optApplySlug   = !this.cfg.is_edit && !(this.editorSlug || '').trim();
                this.extIncludeSlug = !this.cfg.is_edit;
                this.optGenExcerpt  = !(this.editorExcerpt || '').trim();
            });
        },

        flashToast(msg) {
            this.toastMsg = msg;
            clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(() => { this.toastMsg = ''; }, 5000);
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
            return GUIDES[this.articleType] || GUIDES.blog_post;
        },

        get hasContentDetected() {
            return this.extractedText.trim().length >= 25;
        },

        get freeDescriptionPlaceholder() {
            return this.hasContentDetected
                ? 'Ej. Prioriza la keyword "chatbot whatsapp pyme" y enfoca para lectores en México.'
                : 'Ej. Guía paso a paso sobre cómo automatizar citas por WhatsApp en clínicas dentales usando IA.';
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
            return slug ? `${base}/blog/${slug}` : `${base}/blog/tu-articulo`;
        },

        get serpTitlePreview() {
            return (this.metaTitle || '').trim()
                || (this.editorTitle || '').trim()
                || (this.cfg.site_name || 'Título del artículo');
        },

        get serpDescPreview() {
            return (this.metaDescription || '').trim()
                || (this.editorExcerpt || '').trim()
                || (this.cfg.site_description || 'Agrega una meta descripción atractiva para mejorar el porcentaje de clics en Google y redes.');
        },

        get effectiveOgPreview() {
            return (this.ogImagePath || '').trim() || (this.editorFeaturedImage || '').trim();
        },

        get isUsingFeaturedFallback() {
            return !(this.ogImagePath || '').trim() && Boolean((this.editorFeaturedImage || '').trim());
        },

        dispatchFieldEvent(selector, value) {
            const el = document.querySelector(selector);
            if (!el) return;
            el.value = value ?? '';
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        },

        setOgImage(url) {
            this.ogImagePath = url || '';
            this.$nextTick(() => this.dispatchFieldEvent('#og_image_path', this.ogImagePath));
        },

        copyFeaturedToOg() {
            const feat = (this.editorFeaturedImage || '').trim();
            if (!feat) return;
            this.setOgImage(feat);
            this.flashToast('Imagen de Portada copiada como Imagen OG.');
        },

        copyOgToFeatured() {
            const og = (this.ogImagePath || '').trim();
            if (!og) return;
            this.editorFeaturedImage = og;
            this.dispatchFieldEvent('#featured_image, input[name="featured_image"]', og);
            this.flashToast('Imagen OG aplicada también como Imagen de Portada.');
        },

        readRawContentHtml() {
            const ta = document.querySelector('textarea[name="content"]');
            if (ta && ta._cmInstance && typeof ta._cmInstance.getValue === 'function') {
                return ta._cmInstance.getValue();
            }
            if (window.editor && typeof window.editor.getValue === 'function') {
                return window.editor.getValue();
            }
            return ta ? (ta.value || '') : '';
        },

        detectArticleType(title, slug) {
            const raw = `${slug || ''} ${title || ''}`.toLowerCase()
                .normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            if (/(comparativa|\bvs\.?\b|versus|diferencia|cual elegir)/.test(raw)) return 'blog_comparativa';
            if (/(caso de exito|caso de estudio|historia de exito)/.test(raw)) return 'blog_caso_exito';
            if (/(noticia|tendencia|novedad|actualizacion)/.test(raw)) return 'blog_noticias';
            if (/(guia|como |tutorial|paso a paso|tips|manual|checklist)/.test(raw)) return 'blog_guide';
            return 'blog_post';
        },

        refreshPostContext() {
            const titleEl   = document.querySelector('input[name="title"]');
            const slugEl    = document.querySelector('input[name="slug"]');
            const excerptEl = document.querySelector('textarea[name="excerpt"]');
            const featEl    = document.querySelector('#featured_image, input[name="featured_image"]');

            this.editorTitle         = titleEl ? (titleEl.value || '').trim() : '';
            this.editorSlug          = slugEl ? (slugEl.value || '').trim() : '';
            this.editorExcerpt       = excerptEl ? (excerptEl.value || '').trim() : '';
            this.editorFeaturedImage = featEl ? (featEl.value || '').trim() : this.editorFeaturedImage;

            this.articleType = this.detectArticleType(this.editorTitle, this.editorSlug);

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

            const imgs = [];
            Array.from(doc.querySelectorAll('img')).forEach((el) => {
                const src = (el.getAttribute('src') || '').trim();
                if (!src || src.startsWith('data:') || imgs.includes(src)) return;
                imgs.push(src);
            });
            this.detectedContentImages = imgs;

            const headings = Array.from(doc.querySelectorAll('h1, h2, h3'))
                .map(h => (h.textContent || '').replace(/\s+/g, ' ').trim())
                .filter(Boolean);

            const bodyText = (doc.body ? doc.body.textContent : '')
                .replace(/\s+/g, ' ')
                .trim();

            this.contentStats = {
                words: bodyText ? bodyText.split(/\s+/).length : 0,
                headings: headings.length
            };

            const parts = [];
            if (headings.length > 0) parts.push('Encabezados: ' + headings.slice(0, 18).join(' | '));
            if (this.editorExcerpt)  parts.push('Excerpt actual: ' + this.editorExcerpt);
            if (bodyText)            parts.push(bodyText.slice(0, 9000));
            this.extractedText = parts.join('\n').trim();
        },

        openContentImgPicker() {
            this.refreshPostContext();
            this.contentImgPickerOpen = true;
        },

        pickContentImage(url) {
            this.setOgImage(url);
            this.contentImgPickerOpen = false;
            this.flashToast('Imagen OG tomada del contenido del artículo.');
        },

        openInternalAiModal() {
            this.refreshPostContext();
            this.aiError = '';
            this.aiWarnings = [];
            this.optApplySlug  = !this.cfg.is_edit && !(this.editorSlug || '').trim();
            this.optGenExcerpt = !(this.editorExcerpt || '').trim();
            this.internalModalOpen = true;
        },

        openExternalPromptModal() {
            this.refreshPostContext();
            this.extIncludeContent = this.hasContentDetected;
            this.extRightTab = 'prompt';
            this.extMobilePane = 'config';
            this.pasteError = '';
            this.pastedJson = '';
            this.optApplySlug   = !this.cfg.is_edit && !(this.editorSlug || '').trim();
            this.extIncludeSlug = !this.cfg.is_edit;
            this.externalModalOpen = true;
        },

        handleExternalSeoApplied(detail) {
            const d = detail || {};
            const count = this.applySeoObject(d, Boolean(d.apply_slug));
            if (count > 0 || d.og_image_prompt) {
                this.flashToast('Campos SEO actualizados desde el Generador de Prompt del Blog. Recuerda guardar el artículo.');
            }
        },

        applySeoObject(d, allowSlugOverwrite = null) {
            let applied = 0;
            const shouldApplySlug = allowSlugOverwrite === null ? this.optApplySlug : Boolean(allowSlugOverwrite);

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
            if (typeof d.excerpt === 'string' && d.excerpt.trim()) {
                this.editorExcerpt = d.excerpt.trim();
                this.dispatchFieldEvent('textarea[name="excerpt"]', this.editorExcerpt);
                applied++;
            }
            if (shouldApplySlug && typeof d.slug === 'string' && d.slug.trim()) {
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
                const ogUrl = d.og_image_url.trim();
                this.setOgImage(ogUrl);
                if (this.optAlsoSetFeatured && !(this.editorFeaturedImage || '').trim()) {
                    this.editorFeaturedImage = ogUrl;
                    this.dispatchFieldEvent('#featured_image, input[name="featured_image"]', ogUrl);
                }
                applied++;
            }
            if (typeof d.og_image_prompt === 'string' && d.og_image_prompt.trim()) {
                this.lastOgPrompt = d.og_image_prompt.trim();
            }

            return applied;
        },

        async runInternalSeoAi() {
            if (!this.optGenMeta && !this.optGenExcerpt && !this.optGenOgImage) {
                this.aiError = 'Marca al menos una opción para generar.';
                return;
            }
            if (!this.hasContentDetected && !this.freeDescription.trim() && !this.editorTitle.trim()) {
                this.aiError = 'Escribe el título o una explicación libre del artículo para guiar a la IA.';
                return;
            }

            this.aiLoading = true;
            this.aiError = '';
            this.aiWarnings = [];

            const csrf = this.cfg.csrf_token || document.querySelector('meta[name="csrf-token"]')?.content || '';

            try {
                const res = await fetch(this.cfg.generate_seo_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        page_type: this.articleType,
                        page_title: this.editorTitle,
                        page_slug: this.editorSlug,
                        content_text: this.hasContentDetected ? this.extractedText.slice(0, 15000) : '',
                        free_description: this.freeDescription.slice(0, 2000),
                        extra_notes: this.extraNotes.slice(0, 1000),
                        og_style_note: this.ogStyleNote.slice(0, 500),
                        model: this.aiModel,
                        generate_meta: this.optGenMeta,
                        generate_excerpt: this.optGenExcerpt,
                        generate_og_image: this.optGenOgImage,
                        generate_favicon: false,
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

                if (this.aiWarnings.length === 0) {
                    this.internalModalOpen = false;
                    this.flashToast('Configuración SEO del artículo aplicada. Recuerda guardar los cambios.');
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

            lines.push(`Actúa como un Especialista Senior en SEO Editorial y Director de Arte Digital para "${this.cfg.site_name || 'Mi Sitio Web'}".`);
            if (this.cfg.site_description) {
                lines.push(`Descripción general de la marca: ${this.cfg.site_description}`);
            }
            lines.push(`Paleta de marca (referencia visual): brandDark=${colors.brandDark || '#1A0B5E'}, brandLight=${colors.brandLight || '#9484F7'}, brandBg=${colors.brandBg || '#FBFBFE'}.`);
            lines.push('');
            lines.push(`FORMATO DE BLOG: ${g.label}`);
            lines.push(`GUÍA SEO ESPECÍFICA: ${g.detail}`);

            if (this.editorTitle) lines.push(`TÍTULO ACTUAL EN EDITOR: ${this.editorTitle}`);
            if (this.editorSlug)  lines.push(`SLUG ACTUAL: ${this.editorSlug}`);
            if (this.freeDescription.trim()) {
                lines.push('');
                lines.push('=== EXPLICACIÓN LIBRE / ENFOQUE DEL ARTÍCULO ===');
                lines.push(this.freeDescription.trim());
            }
            if (this.extraNotes.trim()) {
                lines.push(`AUDIENCIA / CIUDAD / TONO: ${this.extraNotes.trim()}`);
            }
            if (this.extIncludeContent && this.hasContentDetected) {
                lines.push('');
                lines.push('=== CONTENIDO REAL DEL ARTÍCULO ===');
                lines.push(this.extractedText.slice(0, 6000));
            }

            const jsonKeys = [
                '  "meta_title": "50 a 60 caracteres, palabra clave al inicio"',
                '  "meta_description": "135 a 155 caracteres persuasivos con beneficio y llamado a leer"',
                '  "meta_keywords": "5 a 8 frases clave separadas por comas, en minúsculas"'
            ];
            if (this.extIncludeExcerpt) {
                jsonKeys.push('  "excerpt": "Resumen editorial de 2 líneas (140 a 190 car.) para tarjetas del blog"');
            }
            if (this.extIncludeSlug) {
                jsonKeys.push('  "slug": "url-amigable-en-minusculas-con-guiones"');
            }
            if (this.extIncludeOgPrompt) {
                jsonKeys.push(`  "og_image_prompt": "Prompt en INGLÉS para imagen horizontal 1200x630 (16:9), estilo: ${g.ogTip}, sin texto incrustado"`);
            }

            lines.push('');
            lines.push('=== FORMATO DE RESPUESTA OBLIGATORIO ===');
            lines.push('Devuelve ÚNICAMENTE un bloque JSON válido (sin texto antes ni después, sin inventar cifras ni datos no incluidos arriba):');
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

            const jsonBlockMatch = raw.match(/```json\s*\n?([\s\S]*?)```/i);
            if (jsonBlockMatch) {
                raw = jsonBlockMatch[1].trim();
            } else {
                raw = raw
                    .replace(/^\s*```(?:json)?\s*\n?/i, '')
                    .replace(/\n?\s*```\s*$/i, '')
                    .trim();

                const firstBrace = raw.indexOf('{');
                const lastBrace  = raw.lastIndexOf('}');
                if (firstBrace > -1 && lastBrace > firstBrace) {
                    raw = raw.slice(firstBrace, lastBrace + 1);
                }
            }

            let parsed = null;
            try {
                parsed = JSON.parse(raw);
            } catch (e) {
                this.pasteError = 'No se detectó un JSON válido. Copia el bloque completo entre { y }.';
                return;
            }

            if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                this.pasteError = 'El JSON debe ser un objeto con llaves { ... }.';
                return;
            }

            const count = this.applySeoObject(parsed);
            if (count === 0 && !parsed.og_image_prompt) {
                this.pasteError = 'El JSON no contiene meta_title, meta_description, meta_keywords, excerpt ni og_image_prompt.';
                return;
            }

            this.externalModalOpen = false;
            this.flashToast(`Se aplicaron ${count} campo(s) SEO desde la respuesta externa. Recuerda guardar el artículo.`);
        }
    };
}
</script>

<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/posts/partials/post-seo-panel.blade.php ENDPATH**/ ?>