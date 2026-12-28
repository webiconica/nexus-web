<div class="bg-gray-50 p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-gray-200 space-y-4 xl:sticky xl:top-6">
    <!-- Cabecera del Previsualizador -->
    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-200">
        <div class="min-w-0">
            <h4 class="text-xs font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
                <i class="fa-solid fa-eye text-indigo-600"></i> Previsualizador en Tiempo Real
            </h4>
            <p class="text-[11px] text-emerald-600 font-semibold flex items-center gap-1.5 mt-0.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                <span class="truncate">Sincronizado con tu paleta, fuentes, logo y estructura</span>
            </p>
        </div>

        <!-- Selector Desktop / Móvil -->
        <div class="inline-flex bg-white p-1 rounded-xl border border-gray-200 shadow-sm shrink-0">
            <button type="button" @click="previewDevice = 'desktop'"
                    :class="previewDevice === 'desktop' ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                    class="px-2.5 py-1 rounded-lg text-xs font-bold transition" title="Vista Escritorio">
                <i class="fa-solid fa-desktop"></i>
            </button>
            <button type="button" @click="previewDevice = 'mobile'"
                    :class="previewDevice === 'mobile' ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                    class="px-2.5 py-1 rounded-lg text-xs font-bold transition" title="Vista Móvil">
                <i class="fa-solid fa-mobile-screen-button"></i>
            </button>
        </div>
    </div>

    <!-- Filtros rápidos de enfoque -->
    <div class="flex flex-wrap items-center gap-1.5">
        <button type="button" @click="previewSection = 'all'"
                :class="previewSection === 'all' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'"
                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition">
            Todo
        </button>
        <button type="button" @click="previewSection = 'header'"
                :class="previewSection === 'header' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'"
                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition">
            Encabezado
        </button>
        <button type="button" @click="previewSection = 'design'"
                :class="previewSection === 'design' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'"
                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition">
            Paleta / Portada
        </button>
        <button type="button" @click="previewSection = 'footer'"
                :class="previewSection === 'footer' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'"
                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition">
            Pie de Página
        </button>
    </div>

    <!-- Marco Simulador del Navegador -->
    <div class="mx-auto transition-all duration-300" :class="previewDevice === 'mobile' ? 'max-w-[330px]' : 'w-full'">
        <div class="rounded-2xl overflow-hidden border border-gray-300 shadow-lg bg-white"
             :style="`font-family: '${getFontDetails(theme.font).fontName}', ${getFontDetails(theme.font).cssFallback}; background-color: ${theme.brandBg};`">

            <!-- Barra superior falsa de navegador -->
            <div class="bg-slate-900 px-3 py-2 flex items-center justify-between gap-2 text-[10px] text-slate-400">
                <div class="flex items-center gap-1.5 shrink-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500/80"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400/80"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400/80"></span>
                </div>
                <div class="bg-slate-800 px-3 py-0.5 rounded-full text-[10px] text-slate-300 truncate max-w-[55%]"
                     x-text="(siteName || 'tusitio').toLowerCase().replace(/[^a-z0-9]+/g, '') + '.com'"></div>
                <span class="text-[9px] font-mono text-indigo-300 uppercase shrink-0"
                      x-text="(siteLayout === 'store' && hasCatalogModule) ? 'Tienda' : ((siteLayout === 'blog' && hasBlogModule) ? 'Blog' : 'General')"></span>
            </div>

            <!-- 1. PREVISUALIZACIÓN DE ENCABEZADO (HEADER) -->
            <div x-show="previewSection === 'all' || previewSection === 'header'"
                 class="relative z-20 transition-all duration-200 border-b"
                 :style="`border-color: ${headerStyles().border};`">

                <!-- Top Bar opcional -->
                <div x-show="header.topbar_enabled" x-cloak
                     class="px-3 py-1.5 text-[10px] font-semibold flex items-center justify-between gap-2"
                     :style="`background-color: ${theme.brandDark}; color: #FFFFFF;`">
                    <span class="truncate" x-text="header.topbar_text || 'Atención personalizada · Cotiza hoy mismo'"></span>
                    <span x-show="previewDevice === 'desktop' && whatsappNumber" class="shrink-0 opacity-85 flex items-center gap-1">
                        <i class="fa-brands fa-whatsapp"></i>
                        <span x-text="whatsappNumber"></span>
                    </span>
                </div>

                <!-- Cuerpo del Header -->
                <div class="px-4 relative z-20 transition-all duration-200"
                     :class="{
                        'py-3': header.variant === 'default',
                        'py-5': header.variant === 'tall',
                        'py-4': header.variant === 'centered'
                     }"
                     :style="`background-color: ${headerStyles().bg}; color: ${headerStyles().text};`">

                    <!-- VARIANTE CENTRADA -->
                    <template x-if="header.variant === 'centered'">
                        <div class="flex flex-col items-center gap-3">
                            <div class="flex items-center w-full relative" :class="previewDevice === 'desktop' ? 'justify-center' : 'justify-between'">
                                <div class="flex items-center justify-center gap-2.5">
                                    <template x-if="headerLogoPreview">
                                        <span :style="logoWrapperStyle('header')">
                                            <img :src="headerLogoPreview" alt="Logo" :style="logoImgStyle('header')">
                                        </span>
                                    </template>
                                    <template x-if="headerLogoPreview && header.show_brand_text">
                                        <span class="flex flex-col leading-tight text-left">
                                            <span class="font-black tracking-tight text-sm"
                                                  :style="`color: ${headerStyles().heading}; ${headingFontStyle()}`"
                                                  x-text="(header.brand_title && header.brand_title.trim()) ? header.brand_title : (siteName || 'Mi Marca')"></span>
                                            <span x-show="header.brand_subtitle && header.brand_subtitle.trim() !== ''"
                                                  class="text-[8px] font-bold uppercase tracking-[0.14em] opacity-75"
                                                  :style="`color: ${headerStyles().text};`"
                                                  x-text="header.brand_subtitle"></span>
                                        </span>
                                    </template>
                                    <template x-if="!headerLogoPreview">
                                        <span class="font-black tracking-tight text-base"
                                              :style="`color: ${headerStyles().heading}; ${headingFontStyle()}`"
                                              x-text="siteName || 'Mi Marca'"></span>
                                    </template>
                                </div>

                                <div class="flex items-center gap-1.5" :class="previewDevice === 'desktop' ? 'absolute right-0' : ''">
                                    <span x-show="(header.search_mode === 'products' && hasCatalogModule) || (header.search_mode === 'blog' && hasBlogModule)"
                                          class="w-6 h-6 rounded-lg border flex items-center justify-center text-[10px]"
                                          :style="`border-color: ${headerStyles().border}; color: ${headerStyles().heading};`">
                                        <i class="fa-solid fa-magnifying-glass"></i>
                                    </span>
                                    <span x-show="header.show_cart && hasCatalogModule"
                                          class="relative w-6 h-6 rounded-lg border flex items-center justify-center text-[10px]"
                                          :style="`border-color: ${headerStyles().border}; color: ${headerStyles().heading};`">
                                        <i class="fa-solid fa-cart-shopping"></i>
                                        <span class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-emerald-600 text-white text-[8px] font-black flex items-center justify-center">2</span>
                                    </span>
                                    <span x-show="previewDevice === 'mobile'" class="text-sm pl-1" :style="`color: ${headerStyles().heading};`">
                                        <i class="fa-solid fa-bars"></i>
                                    </span>
                                </div>
                            </div>

                            <div x-show="previewDevice === 'desktop'" class="flex flex-wrap items-center justify-center gap-4 text-[11px] font-semibold pt-2 border-t w-full"
                                 :style="`border-color: ${headerStyles().border};`">
                                <template x-for="(m, idx) in previewMenuItems.slice(0, 5)" :key="idx">
                                    <span class="cursor-default transition" :style="`color: ${headerStyles().text};`" x-text="m.title"></span>
                                </template>
                                <span x-show="header.show_cta"
                                      class="px-3 py-1 rounded-full text-[10px] font-bold shadow-sm inline-flex items-center gap-1"
                                      :style="ctaButtonStyle()">
                                    <i class="fa-brands fa-whatsapp" x-show="header.cta_style === 'whatsapp' || !header.cta_url"></i>
                                    <span x-text="header.cta_text || 'Cotizar por WhatsApp'"></span>
                                </span>
                            </div>
                        </div>
                    </template>

                    <!-- VARIANTE ESTÁNDAR Y BARRA ALTA -->
                    <template x-if="header.variant !== 'centered'">
                        <div class="flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 shrink-0">
                                <template x-if="headerLogoPreview">
                                    <span :style="logoWrapperStyle('header')">
                                        <img :src="headerLogoPreview" alt="Logo" :style="logoImgStyle('header')">
                                    </span>
                                </template>
                                <template x-if="headerLogoPreview && header.show_brand_text">
                                    <span class="flex flex-col leading-tight text-left">
                                        <span class="font-black tracking-tight text-sm"
                                              :style="`color: ${headerStyles().heading}; ${headingFontStyle()}`"
                                              x-text="(header.brand_title && header.brand_title.trim()) ? header.brand_title : (siteName || 'Mi Marca')"></span>
                                        <span x-show="header.brand_subtitle && header.brand_subtitle.trim() !== ''"
                                              class="text-[8px] font-bold uppercase tracking-[0.14em] opacity-75"
                                              :style="`color: ${headerStyles().text};`"
                                              x-text="header.brand_subtitle"></span>
                                    </span>
                                </template>
                                <template x-if="!headerLogoPreview">
                                    <span class="font-black tracking-tight text-base"
                                          :style="`color: ${headerStyles().heading}; ${headingFontStyle()}`"
                                          x-text="siteName || 'Mi Marca'"></span>
                                </template>
                            </div>

                            <div x-show="previewDevice === 'desktop'" class="flex items-center gap-3 text-[11px] font-semibold">
                                <template x-for="(m, idx) in previewMenuItems.slice(0, 4)" :key="idx">
                                    <span class="cursor-default" :style="`color: ${headerStyles().text};`" x-text="m.title"></span>
                                </template>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span x-show="(header.search_mode === 'products' && hasCatalogModule) || (header.search_mode === 'blog' && hasBlogModule)"
                                      class="w-6 h-6 rounded-lg border flex items-center justify-center text-[10px]"
                                      :style="`border-color: ${headerStyles().border}; color: ${headerStyles().heading};`">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </span>
                                <span x-show="header.show_cart && hasCatalogModule"
                                      class="relative w-6 h-6 rounded-lg border flex items-center justify-center text-[10px]"
                                      :style="`border-color: ${headerStyles().border}; color: ${headerStyles().heading};`">
                                    <i class="fa-solid fa-cart-shopping"></i>
                                    <span class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-emerald-600 text-white text-[8px] font-black flex items-center justify-center">2</span>
                                </span>
                                <span x-show="header.show_cta && previewDevice === 'desktop'"
                                      class="px-2.5 py-1.5 rounded-full text-[10px] font-bold shadow-sm inline-flex items-center gap-1"
                                      :style="ctaButtonStyle()">
                                    <i class="fa-brands fa-whatsapp" x-show="header.cta_style === 'whatsapp' || !header.cta_url"></i>
                                    <span x-text="header.cta_text || 'Cotizar'"></span>
                                </span>
                                <span x-show="previewDevice === 'mobile'" class="text-base px-1" :style="`color: ${headerStyles().heading};`">
                                    <i class="fa-solid fa-bars"></i>
                                </span>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Sub-barra de categorías en vivo (solo si el módulo está activo) -->
                <div x-show="(header.subbar_mode === 'products' && hasCatalogModule) || (header.subbar_mode === 'blog' && hasBlogModule)"
                     x-cloak
                     class="px-4 py-1.5 text-[10px] font-semibold flex items-center gap-2 overflow-hidden border-t"
                     :style="`background-color: ${headerStyles().bg}; border-color: ${headerStyles().border}; color: ${headerStyles().text};`">
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold text-white shrink-0"
                          :style="`background-color: ${theme.brandDark};`"
                          x-text="header.subbar_mode === 'blog' ? 'Todo el Blog' : 'Catálogo'"></span>
                    <span class="opacity-80 truncate"
                          x-text="header.subbar_mode === 'blog' ? 'Guías · Noticias · Casos de Éxito' : 'Destacados · Novedades · Ofertas'"></span>
                </div>

                <!-- Simulación visual de Hero breve cuando solo se inspecciona Header con Sello Sobresaliente -->
                <div x-show="previewSection === 'header' && header.logo_overflow && header.variant !== 'centered'"
                     x-cloak
                     class="h-7 w-full"
                     :style="`background-color: ${theme.brandDark}; opacity: 0.92;`"></div>

                <!-- Badge informativo de estado -->
                <div class="px-3 py-1.5 bg-gray-100/90 text-[10px] text-gray-500 flex flex-wrap items-center justify-between gap-2 relative z-10">
                    <span>
                        Variante: <strong class="text-gray-700" x-text="header.variant"></strong>
                        <span x-show="header.logo_overflow && header.variant !== 'centered'" class="ml-1.5 px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 font-bold">Overflow</span>
                    </span>
                    <span x-text="header.sticky ? '📌 Fijo al hacer scroll' : 'Estático'"></span>
                </div>
            </div>

            <!-- 2. PREVISUALIZACIÓN DE DISEÑO, TIPOGRAFÍA Y PORTADA -->
            <div x-show="previewSection === 'all' || previewSection === 'design'"
                 class="p-4 sm:p-5 space-y-4 transition-all duration-200 relative z-10"
                 :style="`background-color: ${theme.brandBg};`">

                <div class="bg-white/95 rounded-2xl p-4 sm:p-5 shadow-sm border border-black/5 space-y-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider max-w-full"
                          :style="`background-color: ${theme.brandLight}22; color: ${theme.brandDark};`">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0" :style="`background-color: ${theme.brandLight};`"></span>
                        <span class="truncate" x-text="((siteLayout === 'store' && hasCatalogModule) ? 'Tienda' : ((siteLayout === 'blog' && hasBlogModule) ? 'Revista / Blog' : 'Hero')) + ' · ' + fontBadgeLabel()"></span>
                    </span>

                    <h3 class="font-black leading-tight"
                        :class="previewDevice === 'mobile' ? 'text-lg' : 'text-xl'"
                        :style="`color: ${theme.brandDark}; ${headingFontStyle()}`">
                        Potencia tu negocio con <span x-text="siteName || 'tu marca'"></span>
                    </h3>

                    <p class="text-xs leading-relaxed"
                       :style="`color: ${theme.brandGray};`"
                       x-text="siteDescription || 'Así se verá la jerarquía tipográfica, el contraste de párrafos y el color de fondo base de tu sitio web.'"></p>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="px-4 py-2 rounded-xl text-[11px] font-bold text-white shadow-sm cursor-default"
                              :style="`background-color: ${theme.brandDark};`">
                            Botón Principal
                        </span>
                        <span class="px-4 py-2 rounded-xl text-[11px] font-bold shadow-sm cursor-default"
                              :style="`background-color: ${theme.brandLight}; color: #FFFFFF;`">
                            Acento / CTA
                        </span>
                        <span class="px-3 py-2 rounded-xl text-[11px] font-bold border cursor-default"
                              :style="`border-color: ${theme.brandDark}33; color: ${theme.brandDark};`">
                            Secundario
                        </span>
                    </div>
                </div>

                <!-- Vista previa contextual del Layout elegido -->
                <div x-show="siteLayout === 'store' && hasCatalogModule" x-cloak class="grid grid-cols-3 gap-2">
                    <template x-for="n in 3" :key="n">
                        <div class="bg-white rounded-xl p-2 border border-black/5 space-y-1.5">
                            <div class="h-12 rounded-lg bg-gray-100 flex items-center justify-center text-gray-300 text-xs">
                                <i class="fa-solid fa-box-open"></i>
                            </div>
                            <div class="h-2 w-4/5 rounded bg-gray-200"></div>
                            <div class="flex items-center justify-between">
                                <span class="text-[9px] font-black" :style="`color: ${theme.brandDark};`">$499</span>
                                <span class="w-4 h-4 rounded bg-emerald-600 text-white text-[8px] font-bold flex items-center justify-center">+</span>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="siteLayout === 'blog' && hasBlogModule" x-cloak class="grid grid-cols-12 gap-2">
                    <div class="col-span-8 bg-white rounded-xl p-2.5 border border-black/5 space-y-1.5">
                        <span class="text-[8px] font-bold uppercase px-1.5 py-0.5 rounded text-white" :style="`background-color: ${theme.brandDark};`">Destacado</span>
                        <div class="h-2.5 w-11/12 rounded bg-gray-300"></div>
                        <div class="h-2 w-4/5 rounded bg-gray-200"></div>
                    </div>
                    <div class="col-span-4 bg-white rounded-xl p-2.5 border border-black/5 space-y-1">
                        <span class="text-[8px] font-bold uppercase text-gray-400">Categorías</span>
                        <div class="h-1.5 w-full rounded bg-gray-200"></div>
                        <div class="h-1.5 w-3/4 rounded bg-gray-200"></div>
                    </div>
                </div>

                <!-- Mini muestras de paleta -->
                <div class="grid grid-cols-4 gap-2">
                    <div class="bg-white rounded-xl p-2 border border-black/5 text-center">
                        <div class="h-5 rounded-lg mb-1" :style="`background-color: ${theme.brandDark};`"></div>
                        <span class="text-[9px] font-mono text-gray-500 block truncate" x-text="theme.brandDark"></span>
                    </div>
                    <div class="bg-white rounded-xl p-2 border border-black/5 text-center">
                        <div class="h-5 rounded-lg mb-1" :style="`background-color: ${theme.brandLight};`"></div>
                        <span class="text-[9px] font-mono text-gray-500 block truncate" x-text="theme.brandLight"></span>
                    </div>
                    <div class="bg-white rounded-xl p-2 border border-black/5 text-center">
                        <div class="h-5 rounded-lg mb-1" :style="`background-color: ${theme.brandGray};`"></div>
                        <span class="text-[9px] font-mono text-gray-500 block truncate" x-text="theme.brandGray"></span>
                    </div>
                    <div class="bg-white rounded-xl p-2 border border-black/5 text-center">
                        <div class="h-5 rounded-lg mb-1 border border-gray-200" :style="`background-color: ${theme.brandBg};`"></div>
                        <span class="text-[9px] font-mono text-gray-500 block truncate" x-text="theme.brandBg"></span>
                    </div>
                </div>

                <!-- Resumen de tipografías activas -->
                <div class="bg-white rounded-xl px-3 py-2 border border-black/5 flex flex-wrap items-center justify-between gap-2 text-[10px] text-gray-600">
                    <span class="truncate">
                        <strong class="text-gray-800">Encabezados:</strong>
                        <span :style="headingFontStyle()" x-text="headingFontName()"></span>
                    </span>
                    <span class="truncate">
                        <strong class="text-gray-800">Contenido:</strong>
                        <span :style="`font-family: '${getFontDetails(theme.font).fontName}', ${getFontDetails(theme.font).cssFallback};`"
                              x-text="getFontDetails(theme.font).fontName"></span>
                    </span>
                </div>
            </div>

            <!-- 3. PREVISUALIZACIÓN DE PIE DE PÁGINA (FOOTER) -->
            <div x-show="previewSection === 'all' || previewSection === 'footer'"
                 class="transition-all duration-200 border-t"
                 :style="`background-color: ${footerStyles().bg}; color: ${footerStyles().text}; border-color: ${footerStyles().border};`">

                <div class="p-4 sm:p-5">
                    <!-- VARIANTE COMPACTA -->
                    <template x-if="footer.variant === 'compact'">
                        <div class="flex flex-col gap-4 pb-4 border-b"
                             :class="previewDevice === 'desktop' ? 'sm:flex-row sm:items-center sm:justify-between' : 'items-center text-center'"
                             :style="`border-color: ${footerStyles().border};`">
                            <div class="inline-flex items-center gap-2.5 shrink-0">
                                <template x-if="footerLogoPreview || headerLogoPreview">
                                    <span :style="logoWrapperStyle('footer')">
                                        <img :src="footerLogoPreview || headerLogoPreview" alt="Logo Footer" :style="logoImgStyle('footer')">
                                    </span>
                                </template>
                                <template x-if="(footerLogoPreview || headerLogoPreview) && footer.show_brand_text">
                                    <span class="flex flex-col leading-tight text-left">
                                        <span class="font-black text-xs tracking-tight"
                                              :style="`color: ${footerStyles().heading}; ${headingFontStyle()}`"
                                              x-text="(footer.brand_title && footer.brand_title.trim()) ? footer.brand_title : (siteName || 'Mi Marca')"></span>
                                        <span x-show="footer.brand_subtitle && footer.brand_subtitle.trim() !== ''"
                                              class="text-[8px] font-bold uppercase tracking-[0.14em] opacity-75"
                                              x-text="footer.brand_subtitle"></span>
                                    </span>
                                </template>
                                <template x-if="!(footerLogoPreview || headerLogoPreview)">
                                    <span class="font-black text-sm"
                                          :style="`color: ${footerStyles().heading}; ${headingFontStyle()}`"
                                          x-text="siteName || 'Mi Marca'"></span>
                                </template>
                            </div>

                            <div class="flex flex-wrap justify-center gap-3 text-[10px] font-medium">
                                <template x-for="(m, idx) in previewMenuItems.slice(0, 4)" :key="idx">
                                    <span x-text="m.title"></span>
                                </template>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <span x-show="footer.show_cart_link && hasCatalogModule"
                                      class="px-2 py-1 rounded-lg text-[9px] font-bold inline-flex items-center gap-1"
                                      :style="`background-color: ${footerStyles().chipBg}; color: ${footerStyles().chipText};`">
                                    <i class="fa-solid fa-cart-shopping"></i> Carrito
                                </span>
                                <template x-if="footer.show_socials">
                                    <div class="flex items-center gap-1.5">
                                        <template x-for="(soc, idx) in activeSocials().slice(0, 4)" :key="idx">
                                            <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[10px]"
                                                  :style="`background-color: ${footerStyles().chipBg}; color: ${footerStyles().chipText};`">
                                                <i :class="socialIcon(soc.network)"></i>
                                            </span>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- VARIANTE CENTRADA -->
                    <template x-if="footer.variant === 'centered'">
                        <div class="flex flex-col items-center text-center space-y-3 pb-4 border-b"
                             :style="`border-color: ${footerStyles().border};`">
                            <div class="inline-flex items-center justify-center gap-2.5">
                                <template x-if="footerLogoPreview || headerLogoPreview">
                                    <span :style="logoWrapperStyle('footer')">
                                        <img :src="footerLogoPreview || headerLogoPreview" alt="Logo Footer" :style="logoImgStyle('footer')">
                                    </span>
                                </template>
                                <template x-if="(footerLogoPreview || headerLogoPreview) && footer.show_brand_text">
                                    <span class="flex flex-col leading-tight text-left">
                                        <span class="font-black text-sm tracking-tight"
                                              :style="`color: ${footerStyles().heading}; ${headingFontStyle()}`"
                                              x-text="(footer.brand_title && footer.brand_title.trim()) ? footer.brand_title : (siteName || 'Mi Marca')"></span>
                                        <span x-show="footer.brand_subtitle && footer.brand_subtitle.trim() !== ''"
                                              class="text-[8px] font-bold uppercase tracking-[0.14em] opacity-75"
                                              x-text="footer.brand_subtitle"></span>
                                    </span>
                                </template>
                                <template x-if="!(footerLogoPreview || headerLogoPreview)">
                                    <span class="font-black text-base"
                                          :style="`color: ${footerStyles().heading}; ${headingFontStyle()}`"
                                          x-text="siteName || 'Mi Marca'"></span>
                                </template>
                            </div>

                            <p class="text-[11px] max-w-xs leading-relaxed opacity-85"
                               x-text="footer.description || siteDescription || 'Descripción corta de tu empresa en el pie de página.'"></p>

                            <div class="flex flex-wrap justify-center gap-3 text-[10px] font-semibold">
                                <template x-for="(m, idx) in previewMenuItems.slice(0, 5)" :key="idx">
                                    <span x-text="m.title"></span>
                                </template>
                            </div>

                            <span x-show="footer.show_cart_link && hasCatalogModule"
                                  class="px-2.5 py-1 rounded-lg text-[10px] font-bold inline-flex items-center gap-1.5"
                                  :style="`background-color: ${footerStyles().chipBg}; color: ${footerStyles().chipText};`">
                                <i class="fa-solid fa-cart-shopping"></i> Ver mi Pedido / Carrito
                            </span>

                            <div x-show="footer.show_socials" class="flex items-center justify-center gap-2 pt-1">
                                <template x-for="(soc, idx) in activeSocials().slice(0, 5)" :key="idx">
                                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs"
                                          :style="`background-color: ${footerStyles().chipBg}; color: ${footerStyles().chipText};`">
                                        <i :class="socialIcon(soc.network)"></i>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- VARIANTE CLÁSICA (4 COLUMNAS) -->
                    <template x-if="footer.variant === 'default'">
                        <div class="grid gap-5 pb-4 border-b"
                             :class="previewDevice === 'desktop' ? 'grid-cols-12' : 'grid-cols-1'"
                             :style="`border-color: ${footerStyles().border};`">
                            <div :class="previewDevice === 'desktop' ? 'col-span-5' : 'col-span-1'" class="space-y-2.5">
                                <div class="inline-flex items-center gap-2.5">
                                    <template x-if="footerLogoPreview || headerLogoPreview">
                                        <span :style="logoWrapperStyle('footer')">
                                            <img :src="footerLogoPreview || headerLogoPreview" alt="Logo Footer" :style="logoImgStyle('footer')">
                                        </span>
                                    </template>
                                    <template x-if="(footerLogoPreview || headerLogoPreview) && footer.show_brand_text">
                                        <span class="flex flex-col leading-tight text-left">
                                            <span class="font-black text-sm tracking-tight"
                                                  :style="`color: ${footerStyles().heading}; ${headingFontStyle()}`"
                                                  x-text="(footer.brand_title && footer.brand_title.trim()) ? footer.brand_title : (siteName || 'Mi Marca')"></span>
                                            <span x-show="footer.brand_subtitle && footer.brand_subtitle.trim() !== ''"
                                                  class="text-[8px] font-bold uppercase tracking-[0.14em] opacity-75"
                                                  x-text="footer.brand_subtitle"></span>
                                        </span>
                                    </template>
                                    <template x-if="!(footerLogoPreview || headerLogoPreview)">
                                        <span class="font-black text-sm block"
                                              :style="`color: ${footerStyles().heading}; ${headingFontStyle()}`"
                                              x-text="siteName || 'Mi Marca'"></span>
                                    </template>
                                </div>
                                <p class="text-[10px] leading-relaxed opacity-80"
                                   x-text="footer.description || siteDescription || 'Descripción principal del negocio.'"></p>
                                <span x-show="footer.show_cart_link && hasCatalogModule"
                                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[9px] font-bold"
                                      :style="`background-color: ${footerStyles().chipBg}; color: ${footerStyles().chipText};`">
                                    <i class="fa-solid fa-cart-shopping"></i> Ver mi Pedido
                                </span>
                            </div>

                            <div :class="previewDevice === 'desktop' ? 'col-span-3' : 'col-span-1'">
                                <h5 class="text-[10px] font-bold uppercase tracking-wider mb-2"
                                    :style="`color: ${footerStyles().heading}; ${headingFontStyle()}`">Navegación</h5>
                                <ul class="space-y-1 text-[10px]">
                                    <template x-for="(m, idx) in previewMenuItems.slice(0, 4)" :key="idx">
                                        <li x-text="m.title"></li>
                                    </template>
                                </ul>
                            </div>

                            <div :class="previewDevice === 'desktop' ? 'col-span-4' : 'col-span-1'" class="space-y-2">
                                <h5 class="text-[10px] font-bold uppercase tracking-wider"
                                    :style="`color: ${footerStyles().heading}; ${headingFontStyle()}`">Contacto & Redes</h5>
                                <div x-show="footer.show_contact" class="space-y-1 text-[10px] opacity-85">
                                    <p x-show="whatsappNumber" class="flex items-center gap-1.5">
                                        <i class="fa-brands fa-whatsapp"></i>
                                        <span x-text="whatsappNumber"></span>
                                    </p>
                                    <p x-show="contactEmail" class="flex items-center gap-1.5 truncate">
                                        <i class="fa-solid fa-envelope"></i>
                                        <span x-text="contactEmail" class="truncate"></span>
                                    </p>
                                </div>
                                <div x-show="footer.show_socials" class="flex flex-wrap gap-1.5 pt-1">
                                    <template x-for="(soc, idx) in activeSocials().slice(0, 5)" :key="idx">
                                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px]"
                                              :style="`background-color: ${footerStyles().chipBg}; color: ${footerStyles().chipText};`">
                                            <i :class="socialIcon(soc.network)"></i>
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Bloques dinámicos opcionales en Footer (respetando módulos activos) -->
                    <div x-show="(footer.show_product_categories && hasCatalogModule) || (footer.show_recent_posts && hasBlogModule)"
                         x-cloak
                         class="py-3 border-b grid gap-3"
                         :class="(footer.show_product_categories && hasCatalogModule && footer.show_recent_posts && hasBlogModule && previewDevice === 'desktop') ? 'grid-cols-2' : 'grid-cols-1'"
                         :style="`border-color: ${footerStyles().border};`">
                        <div x-show="footer.show_product_categories && hasCatalogModule" class="space-y-1.5">
                            <span class="text-[9px] font-bold uppercase tracking-wider block"
                                  :style="`color: ${footerStyles().heading}; ${headingFontStyle()}`">Catálogo</span>
                            <div class="flex flex-wrap gap-1">
                                <span class="px-2 py-0.5 rounded text-[9px] font-semibold" :style="`background-color: ${footerStyles().chipBg}; color: ${footerStyles().chipText};`">Destacados</span>
                                <span class="px-2 py-0.5 rounded text-[9px] font-semibold" :style="`background-color: ${footerStyles().chipBg}; color: ${footerStyles().chipText};`">Novedades</span>
                                <span class="px-2 py-0.5 rounded text-[9px] font-semibold" :style="`background-color: ${footerStyles().chipBg}; color: ${footerStyles().chipText};`">Ver todo →</span>
                            </div>
                        </div>

                        <div x-show="footer.show_recent_posts && hasBlogModule" class="space-y-1">
                            <span class="text-[9px] font-bold uppercase tracking-wider block"
                                  :style="`color: ${footerStyles().heading}; ${headingFontStyle()}`">Últimas Entradas del Blog</span>
                            <p class="text-[9px] opacity-80 truncate">• Guía práctica para tu negocio</p>
                            <p class="text-[9px] opacity-80 truncate">• Tendencias y consejos recientes</p>
                        </div>
                    </div>

                    <!-- Copyright -->
                    <div class="pt-3 flex flex-col sm:flex-row justify-between items-center gap-1 text-[10px] opacity-70">
                        <span x-text="footer.copyright || ('© ' + new Date().getFullYear() + ' ' + (siteName || 'Mi Marca') + '. Todos los derechos reservados.')"></span>
                        <span x-text="siteName || 'webiconica.com'"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>