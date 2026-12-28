@php
    $hasCatalogModule = $hasCatalogModule ?? (class_exists(\App\Services\ModuleManager::class)
        ? \App\Services\ModuleManager::isEnabled('catalog')
        : true);
    $hasBlogModule = $hasBlogModule ?? (class_exists(\App\Services\ModuleManager::class)
        ? \App\Services\ModuleManager::isEnabled('blog')
        : true);

    $availableLayoutsCount = 1 + ($hasCatalogModule ? 1 : 0) + ($hasBlogModule ? 1 : 0);
@endphp

<div class="space-y-6">
    <div class="border-b border-gray-200 pb-4">
        <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
            <i class="fa-solid fa-swatchbook text-indigo-600"></i> Ajuste de Paleta y Tipografía</button>
        </h3>
        <p class="text-xs text-gray-500 mt-1">
            Define los colores y fuentes de tu marca manualmente o deja que la IA cree una propuesta a partir de tu logotipo y giro de negocio.
        </p>
    </div>

    <!-- 1. TIPO DE SITIO / LAYOUT DE PORTADA (Solo visible si hay módulos de Tienda o Blog activos) -->
    @if($availableLayoutsCount > 1)
        <div class="p-4 sm:p-5 bg-gray-50 rounded-2xl border border-gray-200 space-y-4">
            <div>
                <h4 class="text-xs font-black uppercase text-indigo-950 flex items-center gap-2">
                    <i class="fa-solid fa-table-columns text-indigo-600"></i> Tipo de Sitio (Layout de Portada)
                </h4>
                <p class="text-[11px] text-gray-500 mt-0.5">
                    Define la estructura de la portada (<code class="font-mono">/</code>). Solo se muestran formatos compatibles con tus módulos activos.
                </p>
            </div>

            <input type="hidden" name="site_layout" :value="siteLayout">

            <div class="grid grid-cols-1 {{ $availableLayoutsCount === 3 ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }} gap-3">
                <button type="button" @click="siteLayout = 'general'"
                        :class="siteLayout === 'general' ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-gray-200 bg-white hover:border-gray-300'"
                        class="p-3.5 rounded-2xl border text-left transition">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-xs font-black text-gray-800 flex items-center gap-1.5">
                            <i class="fa-solid fa-globe text-indigo-600"></i> Sitio General
                        </span>
                        <i class="fa-solid fa-circle-check text-indigo-600 text-xs" x-show="siteLayout === 'general'"></i>
                    </div>
                    <p class="text-[11px] text-gray-500 leading-snug">Portada corporativa editable desde la página «inicio».</p>
                </button>

                @if($hasCatalogModule)
                    <button type="button" @click="siteLayout = 'store'"
                            :class="siteLayout === 'store' ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-gray-200 bg-white hover:border-gray-300'"
                            class="p-3.5 rounded-2xl border text-left transition">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-xs font-black text-gray-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-store text-emerald-600"></i> Tienda en Línea
                            </span>
                            <i class="fa-solid fa-circle-check text-indigo-600 text-xs" x-show="siteLayout === 'store'"></i>
                        </div>
                        <p class="text-[11px] text-gray-500 leading-snug">Escaparate con buscador, categorías, destacados y carrito.</p>
                    </button>
                @endif

                @if($hasBlogModule)
                    <button type="button" @click="siteLayout = 'blog'"
                            :class="siteLayout === 'blog' ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-gray-200 bg-white hover:border-gray-300'"
                            class="p-3.5 rounded-2xl border text-left transition">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-xs font-black text-gray-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-newspaper text-amber-600"></i> Blog / Revista
                            </span>
                            <i class="fa-solid fa-circle-check text-indigo-600 text-xs" x-show="siteLayout === 'blog'"></i>
                        </div>
                        <p class="text-[11px] text-gray-500 leading-snug">Portada editorial con artículo principal y sidebar de categorías.</p>
                    </button>
                @endif
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-gray-200">
                <label x-show="siteLayout !== 'general'" x-cloak class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 cursor-pointer">
                    <input type="hidden" name="home_show_custom_hero" value="0">
                    <input type="checkbox" name="home_show_custom_hero" value="1" x-model="homeShowCustomHero" class="rounded text-indigo-600">
                    <span>Mostrar contenido de la página «inicio» como banner superior</span>
                </label>

                <button type="button" @click="applyLayoutPreset()"
                        class="w-full sm:w-auto sm:ml-auto px-3.5 py-2 rounded-xl bg-white hover:bg-indigo-50 border border-indigo-200 text-indigo-700 text-[11px] font-bold transition shadow-xs">
                    <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Aplicar sugerencias en Header y Footer
                </button>
            </div>

            <p x-show="layoutPresetNotice" x-cloak x-transition
               class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2"
               x-text="layoutPresetNotice"></p>
        </div>
    @else
        {{-- Si solo está activo el sitio general, preservamos los campos ocultos sin saturar la interfaz --}}
        <input type="hidden" name="site_layout" value="general">
        <input type="hidden" name="home_show_custom_hero" value="0">
    @endif

    <!-- 2. GENERADOR DE PALETA Y TIPOGRAFÍA CON IA (CON ANÁLISIS DE LOGOTIPO) -->
    <div class="p-4 sm:p-5 bg-indigo-50/40 rounded-2xl border border-indigo-100 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <label class="block text-xs font-black uppercase text-indigo-950">
                <i class="fa-solid fa-wand-magic-sparkles text-indigo-600 mr-1"></i> Asistente IA de Paleta y Tipografía
            </label>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white border border-indigo-200 text-indigo-700">
                Colores + Fuentes
            </span>
        </div>

        <!-- Tarjeta de Referencia del Logotipo -->
        <div class="bg-white p-3.5 rounded-2xl border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-14 h-12 rounded-xl bg-gray-50 border border-gray-200 flex items-center justify-center p-1.5 shrink-0">
                    <template x-if="headerLogoPreview">
                        <img :src="headerLogoPreview" alt="Logo de referencia" class="max-h-9 max-w-full object-contain">
                    </template>
                    <template x-if="!headerLogoPreview">
                        <i class="fa-solid fa-image text-gray-300 text-lg"></i>
                    </template>
                </div>

                <div class="min-w-0">
                    <template x-if="headerLogoPreview">
                        <label class="flex items-start gap-2 cursor-pointer select-none">
                            <input type="checkbox" x-model="useLogoForAi"
                                   class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500">
                            <span>
                                <span class="block text-xs font-bold text-gray-800">
                                    ¿Tomar en cuenta paleta y tipografía del logotipo?
                                </span>
                                <span class="block text-[11px] text-gray-500">
                                    La IA analizará los colores y el estilo visual de tu logo para armonizar el sitio.
                                </span>
                            </span>
                        </label>
                    </template>

                    <template x-if="!headerLogoPreview">
                        <div>
                            <span class="block text-xs font-bold text-gray-700">Aún no has cargado un logotipo</span>
                            <span class="block text-[11px] text-gray-400">Súbelo en «Logotipos» si deseas que la IA extraiga tu paleta desde él.</span>
                        </div>
                    </template>
                </div>
            </div>

            <button type="button"
                    @click="switchTab('branding')"
                    class="w-full sm:w-auto px-3 py-2 rounded-xl bg-gray-50 hover:bg-indigo-50 border border-gray-200 hover:border-indigo-200 text-gray-700 hover:text-indigo-700 text-[11px] font-bold transition shrink-0">
                <i class="fa-solid fa-upload mr-1"></i>
                <span x-text="headerLogoPreview ? 'Cambiar logo' : 'Subir logo'"></span>
            </button>
        </div>

        <!-- Selector de Giro + Botón Generar -->
        <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
            <div class="flex-1">
                <select x-model="giro" class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 font-semibold text-xs transition-colors">
                    <option value="">-- Elige un Giro de Negocio (opcional si usas logo) --</option>
                    <option value="Comida / Restaurante / Dark Kitchen">🍔 Comida / Restaurante / Dark Kitchen</option>
                    <option value="Grupo Musical / Entretenimiento / Eventos">🎸 Grupo Musical / Entretenimiento / Eventos</option>
                    <option value="Despacho Contable / Corporativo / Finanzas">📊 Despacho Contable / Corporativo / Finanzas</option>
                    <option value="Clínica Médica / Dental / Bienestar">🩺 Clínica Médica / Dental / Bienestar</option>
                    <option value="Inmobiliaria / Arquitectura / Construcción">🏢 Inmobiliaria / Arquitectura / Construcción</option>
                    <option value="Firma Legal / Abogados / Notaría">⚖️ Firma Legal / Abogados / Notaría</option>
                    <option value="Agencia Digital / SaaS / Tecnología">🚀 Agencia Digital / SaaS / Tecnología</option>
                    <option value="Gimnasio / Crossfit / Centro Deportivo">🏋️ Gimnasio / Crossfit / Centro Deportivo</option>
                    <option value="otro">✨ Otro (Describir mi negocio)</option>
                </select>
            </div>

            <button type="button" @click.prevent="generarConfiguracionIA()" :disabled="isGenerating"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all shadow-md whitespace-nowrap disabled:opacity-60 disabled:cursor-not-allowed">
                <span x-show="!isGenerating" class="flex items-center gap-1.5">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Generar con IA
                </span>
                <span x-show="isGenerating" x-cloak class="flex items-center gap-1.5">
                    <i class="fa-solid fa-spinner fa-spin"></i> Analizando...
                </span>
            </button>
        </div>

        <!-- Campo Condicional de Texto Libre -->
        <div x-show="giro === 'otro'"
             x-cloak
             x-transition
             class="p-3.5 bg-white rounded-2xl border border-indigo-200">
            <label class="block text-[11px] font-bold uppercase text-indigo-950 mb-1.5">
                <i class="fa-solid fa-robot mr-1 text-indigo-600"></i> Describe tu negocio y estilo visual para la IA
            </label>
            <textarea x-model="giroPersonalizado"
                      rows="2"
                      placeholder="Ej. Restaurante de sushi con estilo minimalista, acentos en coral y tipografía elegante..."
                      class="w-full px-3 py-2 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 text-xs"></textarea>
        </div>
    </div>

    <!-- 3. SELECTORES MANUALES DE COLOR -->
    <div class="space-y-2.5">
        <h4 class="text-xs font-bold uppercase text-gray-600">Paleta de Colores</h4>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div class="bg-gray-50 p-3.5 rounded-2xl border border-gray-200">
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1.5">brandDark (Principal)</label>
                <div class="flex items-center gap-2">
                    <input type="color" x-model="theme.brandDark" @input="buildTailwindScript()" class="h-9 w-11 rounded-lg cursor-pointer border-0 p-0 bg-transparent shrink-0">
                    <input type="text" x-model="theme.brandDark" @input="buildTailwindScript()" class="w-full text-xs font-mono bg-white border-gray-200 rounded-lg py-2 px-2.5">
                </div>
            </div>

            <div class="bg-gray-50 p-3.5 rounded-2xl border border-gray-200">
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1.5">brandLight (Acento)</label>
                <div class="flex items-center gap-2">
                    <input type="color" x-model="theme.brandLight" @input="buildTailwindScript()" class="h-9 w-11 rounded-lg cursor-pointer border-0 p-0 bg-transparent shrink-0">
                    <input type="text" x-model="theme.brandLight" @input="buildTailwindScript()" class="w-full text-xs font-mono bg-white border-gray-200 rounded-lg py-2 px-2.5">
                </div>
            </div>

            <div class="bg-gray-50 p-3.5 rounded-2xl border border-gray-200">
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1.5">brandGray (Texto Sec.)</label>
                <div class="flex items-center gap-2">
                    <input type="color" x-model="theme.brandGray" @input="buildTailwindScript()" class="h-9 w-11 rounded-lg cursor-pointer border-0 p-0 bg-transparent shrink-0">
                    <input type="text" x-model="theme.brandGray" @input="buildTailwindScript()" class="w-full text-xs font-mono bg-white border-gray-200 rounded-lg py-2 px-2.5">
                </div>
            </div>

            <div class="bg-gray-50 p-3.5 rounded-2xl border border-gray-200">
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1.5">brandBg (Fondo Base)</label>
                <div class="flex items-center gap-2">
                    <input type="color" x-model="theme.brandBg" @input="buildTailwindScript()" class="h-9 w-11 rounded-lg cursor-pointer border-0 p-0 bg-transparent shrink-0">
                    <input type="text" x-model="theme.brandBg" @input="buildTailwindScript()" class="w-full text-xs font-mono bg-white border-gray-200 rounded-lg py-2 px-2.5">
                </div>
            </div>
        </div>
    </div>

    <!-- 4. TIPOGRAFÍAS (GOOGLE FONTS) -->
    <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200 space-y-3">
        <label class="block text-xs font-bold uppercase text-gray-600">Tipografías (Google Fonts)</label>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white p-3 rounded-2xl border border-gray-200">
                @include('admin.settings.partials.google-font-picker', [
                    'role'  => 'body',
                    'label' => 'Tipografía de Contenido / Párrafos',
                ])
            </div>

            <div class="bg-white p-3 rounded-2xl border border-gray-200">
                @include('admin.settings.partials.google-font-picker', [
                    'role'       => 'heading',
                    'label'      => 'Tipografía de Encabezados (H1–H6)',
                    'allowEmpty' => true,
                ])
            </div>
        </div>
    </div>

    <!-- 5. CÓDIGO TAILWIND CONFIG (AVANZADO - COLAPSABLE) -->
    <div x-data="{ showTailwindCode: false }" class="bg-gray-50 rounded-2xl border border-gray-200 overflow-hidden">
        <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2">
            <button type="button"
                    @click="showTailwindCode = !showTailwindCode"
                    class="flex items-center gap-2 text-xs font-bold uppercase text-gray-600 hover:text-indigo-700 transition">
                <i class="fa-solid fa-code text-indigo-500"></i>
                <span>Código avanzado <code class="normal-case font-mono">tailwind.config</code></span>
                <i class="fa-solid fa-chevron-down text-[10px] transition-transform"
                   :class="showTailwindCode ? 'rotate-180' : ''"></i>
            </button>

            <button type="button" @click="buildTailwindScript()" class="text-[11px] text-indigo-600 hover:underline font-bold">
                <i class="fa-solid fa-rotate mr-1"></i> Regenerar desde controles
            </button>
        </div>

        <div x-show="showTailwindCode" x-cloak class="px-4 pb-4">
            <textarea name="tailwind_config_script" x-model="tailwindScript" rows="9"
                      class="w-full font-mono text-xs bg-slate-950 text-emerald-400 p-4 rounded-xl border border-slate-800 focus:outline-none focus:border-indigo-500"></textarea>
        </div>

        <input type="hidden" name="tailwind_theme_json" :value="JSON.stringify(theme)">
    </div>
</div>