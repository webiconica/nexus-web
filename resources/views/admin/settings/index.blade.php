<x-app-layout>
    @php
        $hasCatalogModule = class_exists(\App\Services\ModuleManager::class)
            ? \App\Services\ModuleManager::isEnabled('catalog')
            : true;
        $hasBlogModule = class_exists(\App\Services\ModuleManager::class)
            ? \App\Services\ModuleManager::isEnabled('blog')
            : true;
        $hasChatbotModule = class_exists(\App\Services\ModuleManager::class)
            ? \App\Services\ModuleManager::isEnabled('chatbot')
            : true;

        $isSuperAdmin = auth()->check() && auth()->user()->hasRole('Super Admin');
        $keySource    = $aiSummary['key_source'] ?? 'platform';
        $isUnlimited  = (bool) ($aiSummary['is_unlimited'] ?? false);
        $allowByok    = (bool) ($aiSummary['allow_byok'] ?? true);
        $canEditKey   = $isSuperAdmin || $allowByok;
        $canResetAi   = $isSuperAdmin || $keySource === 'byok';
        $isExhausted  = !$isUnlimited && $keySource === 'platform' && ($aiSummary['remaining_mxn'] ?? 0) <= 0;

        $blogAutoCategories = ($hasBlogModule && class_exists(\App\Models\PostCategory::class))
            ? \App\Models\PostCategory::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['name', 'slug'])
            : collect();

        $rawAutoTopics = (string) ($settings['blog_auto_topics'] ?? '');
        $pendingTopicsCount = count(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawAutoTopics))));

        $initialTab = session('active_tab', 'branding');
        if ($initialTab === 'prompts') {
            $initialTab = 'branding';
        }
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-bold text-xl text-gray-900 leading-tight">
                    Configuración Global del Sitio
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Personaliza diseño, marca, contacto, seguridad y motor de IA de tu sitio activo.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-2 sm:py-6">
        <div class="max-w-[1440px] mx-auto" x-data="settingsWorkspace()" x-init="init()">

            @if(session('success'))
                <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 sm:px-6 py-3.5 rounded-2xl flex items-center gap-3 shadow-sm text-sm">
                    <i class="fa-solid fa-circle-check text-lg shrink-0"></i>
                    <span class="font-semibold">{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 bg-rose-50 border border-rose-200 text-rose-800 px-4 sm:px-6 py-3.5 rounded-2xl flex items-center gap-3 shadow-sm text-sm">
                    <i class="fa-solid fa-circle-exclamation text-lg shrink-0"></i>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
            @endif

            <form id="reset-ai-form" action="{{ route('admin.settings.reset-ai-usage') }}" method="POST" class="hidden">
                @csrf
            </form>

            <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_active_tab" :value="activeTab">

                <!-- NAVEGACIÓN ESCALABLE (Móvil: selector limpio | Escritorio: grupos + sub-pestañas) -->
                <div class="bg-white rounded-2xl sm:rounded-3xl border border-gray-200/90 shadow-sm mb-6 overflow-hidden">

                    <!-- SELECTOR MÓVIL (< md) -->
                    <div class="md:hidden p-3.5 bg-gray-50/70"
                         x-data="{ mobileNavOpen: false }"
                         @click.outside="mobileNavOpen = false">
                        <button type="button"
                                @click="mobileNavOpen = !mobileNavOpen"
                                class="w-full flex items-center justify-between gap-3 px-4 py-3 bg-white rounded-xl border border-gray-200 shadow-xs text-left">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                                    <i :class="currentTabMeta().icon"></i>
                                </span>
                                <div class="min-w-0">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400"
                                          x-text="currentGroupMeta().label"></span>
                                    <span class="block text-sm font-bold text-gray-900 truncate"
                                          x-text="currentTabMeta().label"></span>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-down text-xs text-gray-400 transition-transform"
                               :class="mobileNavOpen ? 'rotate-180 text-indigo-600' : ''"></i>
                        </button>

                        <div x-show="mobileNavOpen"
                             x-cloak
                             x-transition
                             class="mt-2.5 bg-white rounded-2xl border border-gray-200 shadow-lg p-2 space-y-3">
                            <template x-for="group in navGroups" :key="group.id">
                                <div>
                                    <div class="px-3 py-1 text-[10px] font-black uppercase tracking-wider text-gray-400 flex items-center gap-1.5">
                                        <i :class="group.icon" class="text-indigo-500"></i>
                                        <span x-text="group.label"></span>
                                    </div>
                                    <div class="grid grid-cols-1 gap-1 mt-1">
                                        <template x-for="tab in group.tabs" :key="tab.id">
                                            <button type="button"
                                                    @click="switchTab(tab.id); mobileNavOpen = false"
                                                    :class="activeTab === tab.id ? 'bg-indigo-600 text-white shadow-xs' : 'text-gray-700 hover:bg-gray-50'"
                                                    class="w-full px-3 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition text-left">
                                                <span class="flex items-center gap-2.5 min-w-0">
                                                    <i :class="tab.icon" class="w-4 text-center shrink-0"></i>
                                                    <span class="truncate" x-text="tab.label"></span>
                                                </span>
                                                <i x-show="activeTab === tab.id" class="fa-solid fa-check text-[10px]"></i>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- NAVEGACIÓN ESCRITORIO (>= md) -->
                    <div class="hidden md:block">
                        <!-- Fila 1: Categorías Principales -->
                        <div class="flex items-center justify-between gap-4 px-5 pt-3 border-b border-gray-100 bg-gray-50/70">
                            <div class="flex items-center gap-1">
                                <template x-for="group in navGroups" :key="group.id">
                                    <button type="button"
                                            @click="switchGroup(group.id)"
                                            :class="activeGroup === group.id
                                                ? 'bg-white text-indigo-700 border-gray-200 border-b-white -mb-px shadow-xs'
                                                : 'text-gray-500 hover:text-gray-800 border-transparent hover:bg-white/60'"
                                            class="px-4 py-2.5 rounded-t-xl border text-xs font-extrabold uppercase tracking-wider flex items-center gap-2 transition">
                                        <i :class="group.icon"></i>
                                        <span x-text="group.label"></span>
                                    </button>
                                </template>
                            </div>

                            <span class="text-[11px] text-gray-400 font-medium hidden lg:inline pb-2">
                                <i class="fa-solid fa-circle-info text-indigo-400 mr-1"></i>
                                Los cambios se guardan con el botón inferior
                            </span>
                        </div>

                        <!-- Fila 2: Sub-pestañas del grupo activo -->
                        <div class="px-5 py-3 flex flex-wrap items-center gap-2 bg-white">
                            <template x-for="tab in currentGroupMeta().tabs" :key="tab.id">
                                <button type="button"
                                        @click="switchTab(tab.id)"
                                        :class="activeTab === tab.id
                                            ? 'bg-indigo-600 text-white shadow-sm ring-2 ring-indigo-600/15'
                                            : 'bg-gray-50 text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-gray-200/80'"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-2 transition">
                                    <i :class="tab.icon" class="text-[11px]"></i>
                                    <span x-text="tab.label"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- CONTENEDOR DE CONTENIDO -->
                <div class="bg-white p-4 sm:p-6 lg:p-8 rounded-2xl sm:rounded-3xl shadow-sm border border-gray-100 space-y-6">

                    <!-- ========================================================= -->
                    <!-- GRUPO 1: DISEÑO (1° Logotipos, 2° Paleta y Tipografía, 3° Encabezado, 4° Pie de Página) -->
                    <!-- ========================================================= -->

                    <!-- 1. LOGOTIPOS (PRIMER LUGAR) -->
                    <div x-show="activeTab === 'branding'" x-cloak class="space-y-6">
                        <div class="border-b border-gray-200 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
                                    <i class="fa-solid fa-image text-indigo-600"></i> Logotipos e Ícono del Navegador
                                </h3>
                                <p class="text-xs text-gray-500 mt-1">
                                    Sube tu logotipo primero para previsualizarlo en Encabezado y Pie de Página, o usarlo como referencia en el generador de paleta y tipografía con IA.
                                </p>
                            </div>
                            <button type="button"
                                    @click="switchTab('diseno')"
                                    class="inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition shrink-0">
                                <i class="fa-solid fa-palette"></i> Ir a Paleta y Tipografía
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <!-- Logo del Header -->
                            <div class="bg-gray-50 p-5 rounded-2xl border border-gray-200 flex flex-col justify-between space-y-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Logo Principal (Header)</label>
                                    <p class="text-[11px] text-gray-400 mb-3">Recomendado PNG o WebP con fondo transparente.</p>
                                    <div class="h-24 bg-white rounded-xl border border-gray-200 flex items-center justify-center p-3 shadow-inner">
                                        <template x-if="headerLogoPreview">
                                            <img :src="headerLogoPreview" alt="Logo Header" class="max-h-16 max-w-full object-contain">
                                        </template>
                                        <template x-if="!headerLogoPreview">
                                            <span class="text-xs text-gray-400">Sin logo cargado</span>
                                        </template>
                                    </div>
                                </div>
                                <input type="file" name="header_logo" accept="image/*" @change="previewImage($event, 'headerLogoPreview', true)"
                                       class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brandDark file:text-white hover:file:bg-brandLight transition">
                            </div>

                            <!-- Logo del Footer (Opcional) -->
                            <div class="bg-gray-50 p-5 rounded-2xl border border-gray-200 flex flex-col justify-between space-y-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Logo del Footer (Opcional)</label>
                                    <p class="text-[11px] text-gray-400 mb-3">Útil en versión blanca para footers oscuros. Si se omite usa el principal.</p>
                                    <div class="h-24 bg-slate-900 rounded-xl border border-slate-700 flex items-center justify-center p-3 shadow-inner">
                                        <template x-if="footerLogoPreview">
                                            <img :src="footerLogoPreview" alt="Logo Footer" class="max-h-16 max-w-full object-contain">
                                        </template>
                                        <template x-if="!footerLogoPreview">
                                            <span class="text-xs text-slate-400">Usará el logo principal</span>
                                        </template>
                                    </div>
                                </div>
                                <input type="file" name="footer_logo" accept="image/*" @change="previewImage($event, 'footerLogoPreview', false)"
                                       class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brandDark file:text-white hover:file:bg-brandLight transition">
                            </div>

                            <!-- Favicon -->
                            <div class="bg-gray-50 p-5 rounded-2xl border border-gray-200 flex flex-col justify-between space-y-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Favicon (.ico / .png)</label>
                                    <p class="text-[11px] text-gray-400 mb-3">Ícono cuadrado (64×64 o 128×128) visible en la pestaña del navegador.</p>
                                    <div class="h-24 bg-white rounded-xl border border-gray-200 flex items-center justify-center p-3 shadow-inner">
                                        <template x-if="faviconPreview">
                                            <img :src="faviconPreview" alt="Favicon" class="h-12 w-12 object-contain">
                                        </template>
                                        <template x-if="!faviconPreview">
                                            <span class="text-xs text-gray-400">Sin favicon</span>
                                        </template>
                                    </div>
                                </div>
                                <input type="file" name="favicon" accept=".ico,.png,image/png,image/x-icon" @change="previewImage($event, 'faviconPreview', false)"
                                       class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brandDark file:text-white hover:file:bg-brandLight transition">
                            </div>
                        </div>
                    </div>

                    <!-- 2, 3 y 4: BLOQUE SPLIT CON PREVISUALIZADOR EN VIVO (PALETA Y TIPOGRAFÍA, ENCABEZADO, PIE DE PÁGINA) -->
                    <div x-show="['diseno', 'encabezado', 'pie_pagina'].includes(activeTab)" x-cloak>
                        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 lg:gap-8 items-start">
                            <!-- Columna Izquierda: Controles -->
                            <div class="xl:col-span-7 min-w-0">
                                <div x-show="activeTab === 'diseno'" x-cloak>
                                    @include('admin.settings.partials.tab-design', [
                                        'hasCatalogModule' => $hasCatalogModule,
                                        'hasBlogModule'    => $hasBlogModule,
                                    ])
                                </div>

                                <div x-show="activeTab === 'encabezado'" x-cloak>
                                    @include('admin.settings.partials.tab-header', [
                                        'hasCatalogModule' => $hasCatalogModule,
                                        'hasBlogModule'    => $hasBlogModule,
                                    ])
                                </div>

                                <div x-show="activeTab === 'pie_pagina'" x-cloak>
                                    @include('admin.settings.partials.tab-footer', [
                                        'hasCatalogModule' => $hasCatalogModule,
                                        'hasBlogModule'    => $hasBlogModule,
                                    ])
                                </div>
                            </div>

                            <!-- Columna Derecha: Previsualizador en Tiempo Real -->
                            <div class="xl:col-span-5 min-w-0">
                                @include('admin.settings.partials.live-preview')
                            </div>
                        </div>
                    </div>

                    <!-- ========================================================= -->
                    <!-- GRUPO 2: NEGOCIO & SEGURIDAD (Identidad, Contacto, Turnstile) -->
                    <!-- ========================================================= -->

                    <!-- IDENTIDAD PRINCIPAL -->
                    <div x-show="activeTab === 'generales'" x-cloak class="space-y-6">
                        <div class="border-b border-gray-200 pb-4">
                            <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
                                <i class="fa-solid fa-building text-indigo-600"></i> Identidad Principal
                            </h3>
                            <p class="text-xs text-gray-500 mt-1">Nombre oficial y descripción SEO utilizada en buscadores, tarjetas y pie de página.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-6">
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-600 mb-2">Nombre del Sitio *</label>
                                <input type="text" name="site_name" x-model="siteName" required
                                       class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 focus:bg-white transition text-sm">
                            </div>

                            <div class="space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="block text-xs font-bold uppercase text-gray-600">
                                        Descripción principal del sitio web *
                                    </label>

                                    <div class="flex items-center gap-2">
                                        <button type="button"
                                                x-show="previousDescription !== null"
                                                x-cloak
                                                @click="undoDescription()"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition">
                                            <i class="fa-solid fa-rotate-left"></i> Deshacer
                                        </button>

                                        <button type="button"
                                                @click="aiDescOpen = !aiDescOpen"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition">
                                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                                            <span x-text="aiDescOpen ? 'Ocultar Asistente IA' : 'Ajustar con IA'"></span>
                                        </button>
                                    </div>
                                </div>

                                <div x-show="aiDescOpen"
                                     x-cloak
                                     x-transition
                                     class="p-4 bg-indigo-50/70 rounded-2xl border border-indigo-200 space-y-3">

                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                        <div class="md:col-span-4">
                                            <label class="block text-[11px] font-bold uppercase text-indigo-950 mb-1">Enfoque / Tono</label>
                                            <select x-model="aiDescTone" class="w-full px-3 py-2 bg-white rounded-xl border border-indigo-200 text-xs font-semibold focus:outline-none focus:border-indigo-500">
                                                <option value="seo">Optimizada para SEO (Google)</option>
                                                <option value="persuasivo">Comercial y Persuasiva</option>
                                                <option value="corporativo">Profesional / Corporativa</option>
                                                <option value="cercano">Cercana y Moderna</option>
                                            </select>
                                        </div>

                                        <div class="md:col-span-5">
                                            <label class="block text-[11px] font-bold uppercase text-indigo-950 mb-1">Indicación extra (Opcional)</label>
                                            <input type="text" x-model="aiDescInstruction"
                                                   @keydown.enter.prevent="generarDescripcionIA()"
                                                   placeholder="Ej. Menciona que somos agencia en CDMX y hacemos tiendas en línea"
                                                   class="w-full px-3 py-2 bg-white rounded-xl border border-indigo-200 text-xs focus:outline-none focus:border-indigo-500">
                                        </div>

                                        <div class="md:col-span-3">
                                            <button type="button"
                                                    @click.prevent="generarDescripcionIA()"
                                                    :disabled="isGeneratingDesc"
                                                    class="w-full px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center justify-center gap-1.5 disabled:opacity-60 disabled:cursor-not-allowed">
                                                <span x-show="!isGeneratingDesc" class="flex items-center gap-1.5">
                                                    <i class="fa-solid fa-sparkles"></i> Aplicar con IA
                                                </span>
                                                <span x-show="isGeneratingDesc" x-cloak class="flex items-center gap-1.5">
                                                    <i class="fa-solid fa-spinner fa-spin"></i> Redactando...
                                                </span>
                                            </button>
                                        </div>
                                    </div>

                                    <template x-if="aiDescError">
                                        <p class="text-xs font-semibold text-rose-600" x-text="aiDescError"></p>
                                    </template>
                                </div>

                                <textarea name="site_description" x-model="siteDescription" rows="3" required
                                          class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 focus:bg-white transition text-sm"></textarea>

                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-400">
                                    <span>Se usa en el SEO del sitio (meta description), tarjetas y pie de página.</span>
                                    <span :class="siteDescription.length > 165 ? 'text-amber-600 font-semibold' : 'text-gray-400'"
                                          x-text="siteDescription.length + ' caracteres (ideal SEO: 125–165)'"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CONTACTO Y REDES -->
                    <div x-show="activeTab === 'contacto'" x-cloak>
                        @include('admin.settings.partials.tab-contact')
                    </div>

                    <!-- TURNSTILE (CLAVE PROPIA + VIDEO GUÍA) -->
                    <div x-show="activeTab === 'turnstile'" x-cloak>
                        @include('admin.settings.partials.tab-turnstile')
                    </div>

                    <!-- ========================================================= -->
                    <!-- GRUPO 3: SISTEMA E IA (Motor IA & Chatbot, Scripts)       -->
                    <!-- ========================================================= -->

                    <!-- MOTOR IA Y CHATBOT -->
                    <div x-show="activeTab === 'ia'" x-cloak
                         x-data="{
                            testing: false,
                            testResult: null,
                            apiKeyInput: {{ \Illuminate\Support\Js::from($settings['gemini_api_key'] ?? '') }},
                            async testKey() {
                                this.testing = true;
                                this.testResult = null;
                                try {
                                    const res = await fetch('{{ route('admin.settings.test-ai') }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                            'Accept': 'application/json'
                                        },
                                        body: JSON.stringify({ api_key: this.apiKeyInput })
                                    });
                                    this.testResult = await res.json();
                                } catch (e) {
                                    this.testResult = { ok: false, message: 'No se pudo conectar con el servidor.' };
                                } finally {
                                    this.testing = false;
                                }
                            }
                         }">
                        <div class="space-y-6 sm:space-y-8">

                            <!-- 1. INTERRUPTOR MAESTRO Y MONITOR DE GASTO -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                                <!-- Control Maestro, Origen de API Key y Modelos -->
                                <div class="lg:col-span-7 bg-gray-50 p-5 sm:p-6 rounded-2xl border border-gray-200 space-y-5">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-gray-200">
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h3 class="text-base font-bold text-gray-900">Motor de IA (Google Gemini)</h3>
                                                @if($keySource === 'byok')
                                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                        Llave Propia (BYOK)
                                                    </span>
                                                @elseif($isUnlimited)
                                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 border border-indigo-200">
                                                        Plataforma · Ilimitado
                                                    </span>
                                                @else
                                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 border border-indigo-200">
                                                        Motor Incluido (Plataforma)
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-gray-500 mt-1">Encendido: constructor modular y herramientas con IA. Apagado: editor clásico HTML.</p>
                                        </div>

                                        <label x-data="{ on: {{ ($settings['ai_enabled'] ?? '0') === '1' ? 'true' : 'false' }} }"
                                               class="inline-flex items-center gap-2.5 cursor-pointer select-none shrink-0">
                                            <input type="hidden" name="ai_enabled" value="0">
                                            <input type="checkbox" name="ai_enabled" value="1" x-model="on" class="sr-only">
                                            <span class="text-xs font-bold uppercase"
                                                  :class="on ? 'text-indigo-600' : 'text-gray-400'"
                                                  x-text="on ? 'Activo' : 'Apagado'"></span>
                                            <div class="relative w-12 h-6 rounded-full transition-colors duration-200"
                                                 :style="on ? 'background-color: #4f46e5;' : 'background-color: #d1d5db;'">
                                                <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow transition-transform duration-200"
                                                     :style="on ? 'transform: translateX(24px);' : 'transform: translateX(0);'"></div>
                                            </div>
                                        </label>
                                    </div>

                                    <!-- API Key -->
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-1">
                                            Gemini API Key
                                            @if($canEditKey)
                                                <span class="text-xs font-normal text-gray-500">(opcional)</span>
                                            @endif
                                        </label>

                                        @if($canEditKey)
                                            <div class="flex flex-col sm:flex-row gap-2">
                                                <input type="password" name="gemini_api_key" x-model="apiKeyInput"
                                                       autocomplete="new-password"
                                                       placeholder="Vacío = usar saldo de plataforma (o pega tu AIzaSy...)"
                                                       class="flex-1 rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm font-mono">
                                                <button type="button" @click="testKey()" :disabled="testing"
                                                        class="px-4 py-2.5 bg-gray-800 hover:bg-gray-900 text-white text-xs font-bold rounded-xl transition shrink-0">
                                                    <span x-show="!testing"><i class="fa-solid fa-plug mr-1"></i> Probar Conexión</span>
                                                    <span x-show="testing" x-cloak>Probando...</span>
                                                </button>
                                            </div>
                                            <p class="text-[11px] text-gray-500 mt-1.5">
                                                Déjalo vacío para usar el saldo incluido de la plataforma. Si guardas tu propia clave de Google AI Studio, el consumo se facturará en tu cuenta de Google.
                                            </p>
                                        @else
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-white border border-gray-200">
                                                <div class="text-xs text-gray-600">
                                                    <i class="fa-solid fa-shield-halved text-indigo-600 mr-1.5"></i>
                                                    Este sitio opera con el motor de IA gestionado por la plataforma.
                                                </div>
                                                <button type="button" @click="testKey()" :disabled="testing"
                                                        class="px-3.5 py-2 bg-gray-800 hover:bg-gray-900 text-white text-xs font-bold rounded-xl transition shrink-0">
                                                    <span x-show="!testing"><i class="fa-solid fa-plug mr-1"></i> Probar Conexión</span>
                                                    <span x-show="testing" x-cloak>Probando...</span>
                                                </button>
                                            </div>
                                        @endif

                                        <template x-if="testResult">
                                            <div class="mt-2 p-3 rounded-xl text-xs font-semibold"
                                                 :class="testResult.ok ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'"
                                                 x-text="testResult.message">
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Modelo por Defecto y Tipo de Cambio -->
                                    <div class="grid grid-cols-1 {{ $isSuperAdmin ? 'sm:grid-cols-2' : '' }} gap-4">
                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Modelo por Defecto (Editor)</label>
                                            <select name="ai_default_model" class="w-full rounded-xl border-gray-300 text-sm">
                                                @foreach($aiModels as $modelKey => $modelInfo)
                                                    <option value="{{ $modelKey }}" {{ ($settings['ai_default_model'] ?? 'gemini-3.8-flash') === $modelKey ? 'selected' : '' }}>
                                                        {{ $modelInfo['label'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        @if($isSuperAdmin)
                                            <div>
                                                <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Tipo de Cambio (USD → MXN)</label>
                                                <input type="number" step="0.01" name="ai_usd_to_mxn"
                                                       value="{{ $settings['ai_usd_to_mxn'] ?? '20.00' }}"
                                                       class="w-full rounded-xl border-gray-300 text-sm">
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Tarjeta de Control de Saldo y Consumo -->
                                <div class="lg:col-span-5 text-white p-5 sm:p-6 rounded-2xl shadow-lg flex flex-col justify-between space-y-5"
                                     style="background-color: #0f172a;">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-3">
                                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-300">
                                                @if($keySource === 'byok')
                                                    Consumo con Llave Propia
                                                @elseif($isUnlimited)
                                                    Consumo de Plataforma
                                                @else
                                                    Saldo Incluido en tu Plan
                                                @endif
                                            </span>
                                            <span class="text-xs px-2.5 py-0.5 rounded-full bg-white/10 text-gray-300">
                                                {{ number_format($aiSummary['total_requests']) }} peticiones
                                            </span>
                                        </div>

                                        <div class="flex flex-wrap items-baseline justify-between gap-3 mb-2">
                                            <div>
                                                @if($isUnlimited)
                                                    <span class="text-3xl font-black text-emerald-400">Ilimitado</span>
                                                    <span class="block text-xs text-gray-400 mt-0.5">Sin corte automático</span>
                                                @else
                                                    <span class="text-3xl font-black {{ $isExhausted ? 'text-red-400' : 'text-white' }}">
                                                        ${{ number_format($aiSummary['remaining_mxn'], 2) }}
                                                    </span>
                                                    <span class="text-xs text-gray-400">
                                                        MXN de ${{ number_format($aiSummary['budget_mxn'], 2) }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="text-right">
                                                <span class="text-xs text-gray-300 block">
                                                    Gastado: ${{ number_format($aiSummary['spent_mxn'], 2) }} MXN
                                                </span>
                                                <span class="text-[11px] text-gray-400">
                                                    ({{ number_format($aiSummary['total_tokens']) }} tokens)
                                                </span>
                                            </div>
                                        </div>

                                        @if(!$isUnlimited)
                                            <div class="w-full bg-white/10 rounded-full h-2.5 overflow-hidden mb-3">
                                                <div class="h-2.5 rounded-full transition-all duration-500"
                                                     style="width: {{ $aiSummary['percent_used'] }}%; background-color: {{ ($isExhausted || $aiSummary['low_balance']) ? '#ef4444' : '#34d399' }};"></div>
                                            </div>
                                        @endif

                                        @if($isExhausted)
                                            <div class="p-3 rounded-xl bg-red-500/20 border border-red-400/30 text-xs text-red-200 flex items-start gap-2">
                                                <i class="fa-solid fa-ban text-red-400 mt-0.5"></i>
                                                <span>
                                                    Saldo incluido agotado.
                                                    @if($allowByok)
                                                        Ingresa tu propia API Key de Gemini a la izquierda y guarda cambios, o recarga una bolsa en Saldo IA.
                                                    @else
                                                        Recarga una bolsa en Saldo IA para reactivar el servicio.
                                                    @endif
                                                </span>
                                            </div>
                                        @elseif($aiSummary['low_balance'])
                                            <div class="p-3 rounded-xl bg-amber-500/20 border border-amber-400/30 text-xs text-amber-200 flex items-start gap-2">
                                                <i class="fa-solid fa-triangle-exclamation text-amber-400 mt-0.5"></i>
                                                <span>
                                                    @if($keySource === 'byok')
                                                        Saldo de referencia bajo (menos del 15%). Revisa tu cuota en Google AI Studio.
                                                    @else
                                                        Saldo incluido bajo (menos del 15%). Considera recargar una bolsa o conectar tu propia API Key.
                                                    @endif
                                                </span>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="pt-4 border-t border-white/10 flex flex-wrap items-end justify-between gap-3">
                                        @if($keySource === 'byok' || $isUnlimited)
                                            <div class="flex-1 min-w-[140px]">
                                                <label class="block text-[11px] font-bold uppercase text-gray-400 mb-1">
                                                    Presupuesto Referencia (MXN)
                                                </label>
                                                <input type="number" step="1" name="ai_budget_mxn"
                                                       value="{{ $settings['ai_budget_mxn'] ?? '100' }}"
                                                       class="w-full rounded-xl bg-white/10 border-white/20 text-white text-sm focus:border-indigo-400">
                                            </div>
                                        @else
                                            <div class="flex-1 text-xs text-gray-300">
                                                <span class="block text-[11px] font-bold uppercase text-gray-400">Límite de Plan</span>
                                                <span>${{ number_format($aiSummary['budget_mxn'], 2) }} MXN asignados</span>
                                            </div>
                                        @endif

                                        @if($canResetAi)
                                            <button type="button"
                                                    onclick="if(confirm('¿Reiniciar el contador de gasto a $0.00 MXN?')) document.getElementById('reset-ai-form').submit();"
                                                    class="px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-xs font-bold rounded-xl transition text-gray-200 shrink-0">
                                                <i class="fa-solid fa-rotate-left mr-1"></i> Reiniciar Gasto
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- 2. CONFIGURACIÓN DEL CHATBOT PÚBLICO (Solo si el módulo chatbot está activo) -->
                            @if($hasChatbotModule)
                                <div class="bg-gray-50 p-5 sm:p-6 rounded-2xl border border-gray-200 space-y-5">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-gray-200">
                                        <div>
                                            <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                                                <i class="fa-solid fa-robot text-indigo-600"></i> Asistente Virtual / Chatbot del Sitio Público
                                            </h3>
                                            <p class="text-xs text-gray-500 mt-0.5">Muestra un widget de atención con IA en el frontend capaz de responder dudas y capturar leads directo al CRM.</p>
                                        </div>

                                        <label x-data="{ on: {{ ($settings['chatbot_enabled'] ?? '0') === '1' ? 'true' : 'false' }} }"
                                               class="inline-flex items-center gap-2.5 cursor-pointer select-none shrink-0">
                                            <input type="hidden" name="chatbot_enabled" value="0">
                                            <input type="checkbox" name="chatbot_enabled" value="1" x-model="on" class="sr-only">
                                            <span class="text-xs font-bold uppercase"
                                                  :class="on ? 'text-indigo-600' : 'text-gray-400'"
                                                  x-text="on ? 'Activo' : 'Apagado'"></span>
                                            <div class="relative w-12 h-6 rounded-full transition-colors duration-200"
                                                 :style="on ? 'background-color: #4f46e5;' : 'background-color: #d1d5db;'">
                                                <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow transition-transform duration-200"
                                                     :style="on ? 'transform: translateX(24px);' : 'transform: translateX(0);'"></div>
                                            </div>
                                        </label>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Nombre del Asistente</label>
                                            <input type="text" name="chatbot_name"
                                                   value="{{ $settings['chatbot_name'] ?? 'Asistente Virtual' }}"
                                                   placeholder="Ej. Sofía - Asesora Web"
                                                   class="w-full rounded-xl border-gray-300 text-sm">
                                        </div>

                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Modelo del Chatbot</label>
                                            <select name="chatbot_model" class="w-full rounded-xl border-gray-300 text-sm">
                                                @foreach($aiModels as $modelKey => $modelInfo)
                                                    <option value="{{ $modelKey }}" {{ ($settings['chatbot_model'] ?? 'gemini-3.5-flash-lite') === $modelKey ? 'selected' : '' }}>
                                                        {{ $modelInfo['label'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Mensaje de Bienvenida</label>
                                            <input type="text" name="chatbot_welcome"
                                                   value="{{ $settings['chatbot_welcome'] ?? '¡Hola! 👋 ¿En qué puedo ayudarte hoy?' }}"
                                                   class="w-full rounded-xl border-gray-300 text-sm">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Base de Conocimiento e Instrucciones del Chatbot</label>
                                        <textarea name="chatbot_context" rows="4"
                                                  placeholder="Describe aquí los servicios de la empresa, horarios, ubicación, tono de atención y reglas para pedir datos de contacto..."
                                                  class="w-full rounded-xl border-gray-300 text-sm">{{ $settings['chatbot_context'] ?? 'Eres el asistente virtual oficial del sitio web. Responde de forma amable, breve y profesional. Si el usuario muestra interés en cotizar o contratar un servicio, pídele su nombre y número de WhatsApp para que un asesor lo contacte.' }}</textarea>
                                        <p class="text-[11px] text-gray-500 mt-1">
                                            <i class="fa-solid fa-circle-info text-indigo-500"></i> Además de este texto, el chatbot leerá automáticamente tus Páginas publicadas, módulos activos y teléfonos oficiales.
                                        </p>
                                    </div>
                                </div>
                            @else
                                {{-- Preserva el estado actual si el módulo Chatbot está oculto --}}
                                <input type="hidden" name="chatbot_enabled" value="{{ $settings['chatbot_enabled'] ?? '0' }}">
                            @endif

                            <!-- 3. BORRADORES AUTOMÁTICOS DE BLOG CON IA (Solo si el módulo blog está activo) -->
                            @if($hasBlogModule)
                                <div class="bg-gray-50 p-5 sm:p-6 rounded-2xl border border-gray-200 space-y-5">
                                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-200">
                                        <div>
                                            <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                                                <i class="fa-solid fa-newspaper text-indigo-600"></i> Borradores Automáticos de Blog con IA
                                            </h3>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                Genera borradores diarios descontando de tu saldo IA, clasificados automáticamente en tus categorías activas.
                                            </p>
                                        </div>

                                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $pendingTopicsCount > 0 ? 'bg-indigo-100 text-indigo-700' : 'bg-white border border-gray-200 text-gray-500' }}">
                                            {{ $pendingTopicsCount }} tema(s) en cola
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <label class="flex items-start gap-3 p-4 rounded-2xl border border-gray-200 bg-white cursor-pointer hover:border-indigo-400 transition">
                                            <input type="hidden" name="blog_auto_drafts_enabled" value="0">
                                            <input type="checkbox"
                                                   name="blog_auto_drafts_enabled"
                                                   value="1"
                                                   @checked(($settings['blog_auto_drafts_enabled'] ?? '0') === '1')
                                                   class="mt-1 w-5 h-5 text-indigo-600 rounded focus:ring-indigo-500">
                                            <div>
                                                <span class="block text-sm font-bold text-gray-800">Activar borradores automáticos diarios</span>
                                                <span class="block text-xs text-gray-500 mt-0.5">
                                                    Ejecuta la tarea programada (<code class="font-mono">blog:generate-ai-drafts</code>) para este sitio. Requiere tener encendido el Motor IA.
                                                </span>
                                            </div>
                                        </label>

                                        <label class="flex items-start gap-3 p-4 rounded-2xl border border-gray-200 bg-white cursor-pointer hover:border-indigo-400 transition">
                                            <input type="hidden" name="blog_auto_ideate_enabled" value="0">
                                            <input type="checkbox"
                                                   name="blog_auto_ideate_enabled"
                                                   value="1"
                                                   @checked(($settings['blog_auto_ideate_enabled'] ?? '0') === '1')
                                                   class="mt-1 w-5 h-5 text-indigo-600 rounded focus:ring-indigo-500">
                                            <div>
                                                <span class="block text-sm font-bold text-gray-800">Modo autónomo si la cola está vacía</span>
                                                <span class="block text-xs text-gray-500 mt-0.5">
                                                    Si no quedan temas escritos abajo, Gemini propondrá un tema nuevo sin repetir artículos previos.
                                                </span>
                                            </div>
                                        </label>
                                    </div>

                                    <div class="max-w-md">
                                        <label class="block text-xs font-bold uppercase text-gray-600 mb-1">
                                            Modelo de IA para Borradores Automáticos
                                        </label>
                                        <select name="blog_auto_model" class="w-full rounded-xl border-gray-300 text-sm">
                                            <option value="">Usar modelo predeterminado del sitio</option>
                                            @foreach($aiModels as $modelKey => $modelInfo)
                                                <option value="{{ $modelKey }}" @selected(($settings['blog_auto_model'] ?? '') === $modelKey)>
                                                    {{ $modelInfo['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                            <label class="block text-xs font-bold uppercase text-gray-600">
                                                Cola de Temas Pendientes (uno por línea)
                                            </label>
                                            <a href="{{ route('admin.post-categories.index') }}" class="text-xs font-bold text-indigo-600 hover:underline">
                                                <i class="fa-solid fa-folder-tree mr-1"></i> Administrar categorías del blog
                                            </a>
                                        </div>

                                        <textarea name="blog_auto_topics"
                                                  rows="5"
                                                  placeholder="Cómo elegir el mejor plan para tu negocio
5 errores comunes en SEO local | seo"
                                                  class="w-full rounded-xl border-gray-300 text-sm font-mono focus:border-indigo-500 focus:ring-indigo-500">{{ $settings['blog_auto_topics'] ?? '' }}</textarea>

                                        <p class="text-xs text-gray-500 mt-2">
                                            Cada ejecución toma la <strong>primera línea</strong>, crea el borrador y la elimina de la cola. Puedes forzar una categoría añadiendo <code class="px-1.5 py-0.5 bg-white border border-gray-200 rounded font-mono">| nombre-o-slug</code>.
                                        </p>

                                        @if($blogAutoCategories->isNotEmpty())
                                            <div class="mt-3 flex flex-wrap items-center gap-1.5">
                                                <span class="text-[11px] font-bold text-gray-400 uppercase mr-1">Categorías activas:</span>
                                                @foreach($blogAutoCategories as $cat)
                                                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-gray-200 text-slate-700 text-[11px] font-semibold">
                                                        {{ $cat->name }} <span class="text-slate-400 font-mono">({{ $cat->slug }})</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @else
                                {{-- Preserva los switches del blog si el módulo está oculto --}}
                                <input type="hidden" name="blog_auto_drafts_enabled" value="{{ $settings['blog_auto_drafts_enabled'] ?? '0' }}">
                                <input type="hidden" name="blog_auto_ideate_enabled" value="{{ $settings['blog_auto_ideate_enabled'] ?? '0' }}">
                            @endif

                        </div>
                    </div>

                    <!-- SCRIPTS -->
                    <div x-show="activeTab === 'scripts'" x-cloak class="space-y-6">
                        <div class="border-b border-gray-200 pb-4">
                            <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
                                <i class="fa-solid fa-code text-indigo-600"></i> Inyección de Códigos y Etiquetas
                            </h3>
                            <p class="text-xs text-gray-500 mt-1">Pega etiquetas de Google Analytics, Tag Manager, Meta Pixel o verificaciones de dominio.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-2">Scripts en el <HEAD></label>
                            <textarea name="head_scripts" rows="5" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 transition font-mono text-xs sm:text-sm text-gray-700 leading-relaxed">{{ $settings['head_scripts'] ?? '' }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-2">Scripts al inicio del <BODY></label>
                            <textarea name="body_start_scripts" rows="5" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 transition font-mono text-xs sm:text-sm text-gray-700 leading-relaxed">{{ $settings['body_start_scripts'] ?? '' }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-600 mb-2">Scripts al final del <BODY></label>
                            <textarea name="body_end_scripts" rows="5" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 transition font-mono text-xs sm:text-sm text-gray-700 leading-relaxed">{{ $settings['body_end_scripts'] ?? '' }}</textarea>
                        </div>
                    </div>

                </div>

                <!-- BARRA INFERIOR FIJA DE GUARDADO (Cómoda en móvil y escritorio) -->
                <div class="sticky bottom-3 z-20 mt-6">
                    <div class="bg-white/95 backdrop-blur-md border border-gray-200/90 shadow-lg rounded-2xl px-4 sm:px-6 py-3.5 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                        <div class="hidden sm:flex items-center gap-2 text-xs text-gray-500">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            <span>Sección actual: <strong class="text-gray-800" x-text="currentTabMeta().label"></strong></span>
                        </div>

                        <button type="submit"
                                class="w-full sm:w-auto bg-brandDark hover:bg-indigo-700 text-white font-bold py-3 px-7 rounded-xl shadow-md hover:shadow-lg transition-all duration-200 flex items-center justify-center gap-2 text-sm">
                            <i class="fa-solid fa-save"></i> Guardar Configuraciones
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- DATOS INICIALES DESDE BASE DE DATOS -->
    <script type="application/json" id="saved-theme-json">{!! $settings['tailwind_theme_json'] ?? 'null' !!}</script>
    <script type="application/json" id="saved-tailwind-script">{!! json_encode($settings['tailwind_config_script'] ?? '') !!}</script>
    <script type="application/json" id="saved-contact-json">{!! $settings['contact_directory_json'] ?? 'null' !!}</script>
    <script type="application/json" id="saved-turnstile-code">{!! json_encode($settings['turnstile_widget_code'] ?? '') !!}</script>
    <script type="application/json" id="saved-preview-menu">{!! json_encode($previewMenu ?? []) !!}</script>

    <script>
    function settingsWorkspace() {
        const savedTheme     = JSON.parse(document.getElementById('saved-theme-json').textContent || 'null');
        const savedScript    = JSON.parse(document.getElementById('saved-tailwind-script').textContent || '""');
        const savedContact   = JSON.parse(document.getElementById('saved-contact-json').textContent || 'null');
        const savedTurnstile = JSON.parse(document.getElementById('saved-turnstile-code').textContent || '""');
        const savedMenu      = JSON.parse(document.getElementById('saved-preview-menu').textContent || '[]');

        const fallbackMenu = [
            { title: 'Inicio' },
            { title: 'Servicios' },
            { title: 'Soluciones' },
            { title: 'Contacto' }
        ];

        const navGroups = [
            {
                id: 'design_group',
                label: 'Diseño',
                icon: 'fa-solid fa-palette',
                tabs: [
                    { id: 'branding',   label: 'Logotipos',            icon: 'fa-solid fa-image' },
                    { id: 'diseno',     label: 'Paleta y Tipografía',  icon: 'fa-solid fa-swatchbook' },
                    { id: 'encabezado', label: 'Encabezado',           icon: 'fa-solid fa-window-maximize' },
                    { id: 'pie_pagina', label: 'Pie de Página',        icon: 'fa-solid fa-shoe-prints' },
                ]
            },
            {
                id: 'business_group',
                label: 'Negocio & Seguridad',
                icon: 'fa-solid fa-shield-halved',
                tabs: [
                    { id: 'generales', label: 'Identidad', icon: 'fa-solid fa-building' },
                    { id: 'contacto',  label: 'Contacto',  icon: 'fa-solid fa-phone' },
                    { id: 'turnstile', label: 'Turnstile', icon: 'fa-solid fa-shield-halved' },
                ]
            },
            {
                id: 'system_group',
                label: 'Sistema e IA',
                icon: 'fa-solid fa-wand-magic-sparkles',
                tabs: [
                    { id: 'ia',      label: 'Motor IA & Chatbot', icon: 'fa-solid fa-wand-magic-sparkles' },
                    { id: 'scripts', label: 'Scripts',            icon: 'fa-solid fa-code' },
                ]
            }
        ];

        const initialTab = @js($initialTab);
        const findGroupByTab = (tabId) => {
            const found = navGroups.find(g => g.tabs.some(t => t.id === tabId));
            return found ? found.id : navGroups[0].id;
        };

        return {
            navGroups,
            activeTab: initialTab,
            activeGroup: findGroupByTab(initialTab),
            previewDevice: 'desktop',
            previewSection: 'all',
            _fontListenerBound: false,

            // Módulos activos del sitio
            hasCatalogModule: @js($hasCatalogModule),
            hasBlogModule: @js($hasBlogModule),
            hasChatbotModule: @js($hasChatbotModule),

            // Tema unificado (sin duplicados)
            theme: Object.assign({
                brandDark: '#1A0B5E',
                brandLight: '#9484F7',
                brandGray: '#606060',
                brandBg: '#FBFBFE',
                font: 'Plus Jakarta Sans',
                heading_font: ''
            }, savedTheme || {}),
            tailwindScript: savedScript,

            // Layout de portada
            siteLayout: @js($settings['site_layout'] ?? 'general'),
            homeShowCustomHero: @js(($settings['home_show_custom_hero'] ?? '0') === '1'),
            layoutPresetNotice: '',

            // Identidad & Contacto
            siteName: @js($settings['site_name'] ?? ''),
            siteDescription: @js($settings['site_description'] ?? ''),

            // Asistente IA para Descripción
            aiDescOpen: false,
            aiDescTone: 'seo',
            aiDescInstruction: '',
            isGeneratingDesc: false,
            previousDescription: null,
            aiDescError: '',

            contactEmail: @js($settings['contact_email'] ?? ''),
            whatsappNumber: @js($settings['whatsapp_number'] ?? ''),

            // Logos en vivo + buffer base64 para análisis multimodal antes de guardar
            headerLogoPreview: @js(!empty($settings['header_logo']) ? asset('storage/' . $settings['header_logo']) : ''),
            footerLogoPreview: @js(!empty($settings['footer_logo']) ? asset('storage/' . $settings['footer_logo']) : ''),
            faviconPreview: @js(!empty($settings['favicon']) ? asset('storage/' . $settings['favicon']) : ''),
            headerLogoBase64: '',
            headerLogoMime: '',
            previewMenuItems: (Array.isArray(savedMenu) && savedMenu.length) ? savedMenu : fallbackMenu,

            // Generador de Paleta y Tipografía con IA
            giro: '',
            giroPersonalizado: '',
            useLogoForAi: @js(!empty($settings['header_logo'])),
            isGenerating: false,

            // Encabezado
            header: {
                variant: @js($settings['header_variant'] ?? 'default'),
                logo_size: @js($settings['header_logo_size'] ?? 'h-10'),
                logo_container: @js($settings['header_logo_container'] ?? 'none'),
                logo_scale: @js($settings['header_logo_scale'] ?? 'scale-100'),
                show_brand_text: @js(($settings['header_show_brand_text'] ?? '0') === '1'),
                logo_overflow: @js(($settings['header_logo_overflow'] ?? '0') === '1'),
                brand_title: @js($settings['header_brand_title'] ?? ''),
                brand_subtitle: @js($settings['header_brand_subtitle'] ?? ''),
                bg: @js($settings['header_bg'] ?? 'glass'),
                sticky: @js(($settings['header_sticky'] ?? '1') === '1'),
                topbar_enabled: @js(($settings['header_topbar_enabled'] ?? '0') === '1'),
                topbar_text: @js($settings['header_topbar_text'] ?? ''),
                show_cta: @js(($settings['header_show_cta'] ?? '1') === '1'),
                cta_text: @js($settings['header_cta_text'] ?? 'Cotizar por WhatsApp'),
                cta_url: @js($settings['header_cta_url'] ?? ''),
                cta_style: @js($settings['header_cta_style'] ?? 'brand_dark'),
                show_cart: @js(($settings['header_show_cart'] ?? '0') === '1'),
                search_mode: @js($settings['header_search_mode'] ?? 'none'),
                subbar_mode: @js($settings['header_subbar_mode'] ?? 'none'),
            },

            // Pie de Página
            footer: {
                variant: @js($settings['footer_variant'] ?? 'default'),
                bg: @js($settings['footer_bg'] ?? 'dark'),
                logo_size: @js($settings['footer_logo_size'] ?? 'h-10'),
                logo_container: @js($settings['footer_logo_container'] ?? 'none'),
                logo_scale: @js($settings['footer_logo_scale'] ?? 'scale-100'),
                show_brand_text: @js(($settings['footer_show_brand_text'] ?? '0') === '1'),
                brand_title: @js($settings['footer_brand_title'] ?? ''),
                brand_subtitle: @js($settings['footer_brand_subtitle'] ?? ''),
                show_socials: @js(($settings['footer_show_socials'] ?? '1') === '1'),
                show_contact: @js(($settings['footer_show_contact'] ?? '1') === '1'),
                description: @js($settings['footer_description'] ?? ''),
                copyright: @js($settings['footer_copyright'] ?? ''),
                show_recent_posts: @js(($settings['footer_show_recent_posts'] ?? '0') === '1'),
                show_product_categories: @js(($settings['footer_show_product_categories'] ?? '0') === '1'),
                show_cart_link: @js(($settings['footer_show_cart_link'] ?? '0') === '1'),
            },

            // Directorio de Contacto
            phones: (savedContact && savedContact.phones && savedContact.phones.length) ? savedContact.phones : [
                { label: 'Ventas / Principal', number: @js($settings['whatsapp_number'] ?? ''), is_whatsapp: true, is_call: true }
            ],
            socials: (savedContact && savedContact.socials && savedContact.socials.length) ? savedContact.socials : [
                { network: 'Facebook', url: '' },
                { network: 'Instagram', url: '' }
            ],

            // Turnstile (clave propia por cliente)
            turnstileSiteKey: @js($settings['turnstile_site_key'] ?? ''),
            turnstileSecretKey: @js($settings['turnstile_secret_key'] ?? ''),
            turnstileCode: savedTurnstile,

            init() {
                // Asegura que el layout seleccionado corresponda a módulos activos
                if (this.siteLayout === 'store' && !this.hasCatalogModule) this.siteLayout = 'general';
                if (this.siteLayout === 'blog' && !this.hasBlogModule) this.siteLayout = 'general';

                if (!this.tailwindScript || this.tailwindScript.trim() === '') {
                    this.buildTailwindScript();
                }
                this.loadPreviewFont();

                if (!this._fontListenerBound) {
                    this._fontListenerBound = true;
                    window.addEventListener('cms-font-selected', (e) => {
                        this.applySelectedFont(e.detail);
                    });
                }
            },

            currentGroupMeta() {
                return this.navGroups.find(g => g.id === this.activeGroup) || this.navGroups[0];
            },

            currentTabMeta() {
                for (const g of this.navGroups) {
                    const found = g.tabs.find(t => t.id === this.activeTab);
                    if (found) return found;
                }
                return this.navGroups[0].tabs[0];
            },

            switchGroup(groupId) {
                const group = this.navGroups.find(g => g.id === groupId);
                if (!group) return;
                this.activeGroup = group.id;
                if (!group.tabs.some(t => t.id === this.activeTab)) {
                    this.switchTab(group.tabs[0].id);
                }
            },

            switchTab(tab) {
                this.activeTab = tab;
                this.activeGroup = findGroupByTab(tab);
                if (tab === 'diseno') this.previewSection = 'all';
                if (tab === 'encabezado') this.previewSection = 'header';
                if (tab === 'pie_pagina') this.previewSection = 'footer';
            },

            syncTurnstileSnippet() {
                const key = (this.turnstileSiteKey || '').trim();
                if (key) {
                    this.turnstileCode = `<div class="cf-turnstile my-4" data-sitekey="${key}"></div>`;
                } else {
                    this.turnstileCode = '';
                }
            },

            applyLayoutPreset() {
                if (this.siteLayout === 'store' && this.hasCatalogModule) {
                    this.header.show_cart = true;
                    this.header.search_mode = 'products';
                    this.header.subbar_mode = 'products';
                    this.footer.show_product_categories = true;
                    this.footer.show_cart_link = true;
                    this.layoutPresetNotice = 'Sugerencias de Tienda aplicadas en Encabezado y Pie de Página. Recuerda pulsar Guardar.';
                } else if (this.siteLayout === 'blog' && this.hasBlogModule) {
                    this.header.show_cart = false;
                    this.header.search_mode = 'blog';
                    this.header.subbar_mode = 'blog';
                    this.footer.show_recent_posts = true;
                    this.layoutPresetNotice = 'Sugerencias de Blog aplicadas en Encabezado y Pie de Página. Recuerda pulsar Guardar.';
                } else {
                    this.header.show_cart = false;
                    this.header.search_mode = 'none';
                    this.header.subbar_mode = 'none';
                    this.footer.show_recent_posts = false;
                    this.footer.show_product_categories = false;
                    this.footer.show_cart_link = false;
                    this.layoutPresetNotice = 'Sugerencias de Sitio General aplicadas. Recuerda pulsar Guardar.';
                }

                setTimeout(() => { this.layoutPresetNotice = ''; }, 6000);
            },

            getFontDetails(rawFontName = null, fontObj = null) {
                const candidate = (fontObj && fontObj.family) || rawFontName || this.theme.font || 'Plus Jakarta Sans';
                const fontName = String(candidate).replace(/["'\\]/g, '').trim() || 'Plus Jakarta Sans';
                const meta = fontObj
                    || (window.__cmsGoogleFontsMap && window.__cmsGoogleFontsMap[fontName])
                    || null;

                let fontQuery = '';
                if (meta && meta.css_query) {
                    fontQuery = meta.css_query;
                } else {
                    const encodedName = encodeURIComponent(fontName).replace(/%20/g, '+');
                    const matches = Array.from((this.tailwindScript || '').matchAll(/[?&]family=([^&"']+)/gi));
                    const found = matches.find((m) => m[1].split(':')[0].toLowerCase() === encodedName.toLowerCase());
                    fontQuery = found ? found[1] : encodedName;
                }

                const category = meta ? meta.category : '';
                let fallbackStack = `'Inter', 'sans-serif'`;
                let cssFallback = 'Inter, sans-serif';
                if (category === 'serif') {
                    fallbackStack = `'Georgia', 'serif'`;
                    cssFallback = 'Georgia, serif';
                } else if (category === 'monospace') {
                    fallbackStack = `'ui-monospace', 'monospace'`;
                    cssFallback = 'ui-monospace, monospace';
                } else if (category === 'handwriting') {
                    fallbackStack = `'cursive'`;
                    cssFallback = 'cursive';
                }

                return { fontName, fontQuery, fallbackStack, cssFallback };
            },

            headingFontName() {
                const h = String(this.theme.heading_font || '').replace(/["'\\]/g, '').trim();
                return h || this.theme.font || 'Plus Jakarta Sans';
            },

            headingFontStyle() {
                const { fontName, cssFallback } = this.getFontDetails(this.headingFontName());
                return `font-family: '${fontName}', ${cssFallback};`;
            },

            fontBadgeLabel() {
                const body = this.theme.font || 'Plus Jakarta Sans';
                const head = (this.theme.heading_font || '').trim();
                if (head && head.toLowerCase() !== body.toLowerCase()) {
                    return `${head} / ${body}`;
                }
                return body;
            },

            applySelectedFont(detail) {
                if (!detail) return;
                if (!('role' in detail) && detail.family) {
                    this.theme.font = detail.family;
                    this.buildTailwindScript(detail, null);
                    window.dispatchEvent(new CustomEvent('cms-font-sync', { detail: { role: 'body', family: detail.family } }));
                    return;
                }

                if (detail.role === 'heading') {
                    this.theme.heading_font = detail.font ? detail.font.family : '';
                    this.buildTailwindScript(null, detail.font || null);
                } else if (detail.font && detail.font.family) {
                    this.theme.font = detail.font.family;
                    this.buildTailwindScript(detail.font, null);
                    window.dispatchEvent(new CustomEvent('cms-font-sync', { detail: { role: 'body', family: detail.font.family } }));
                }
            },

            loadPreviewFont(bodyFontObj = null, headingFontObj = null) {
                const body = this.getFontDetails(this.theme.font, bodyFontObj);
                const hasSeparateHeading = Boolean(
                    this.theme.heading_font
                    && this.theme.heading_font.trim() !== ''
                    && this.theme.heading_font.trim().toLowerCase() !== body.fontName.toLowerCase()
                );

                const families = [`family=${body.fontQuery}`];
                if (hasSeparateHeading) {
                    const heading = this.getFontDetails(this.theme.heading_font, headingFontObj);
                    if (heading.fontQuery !== body.fontQuery) {
                        families.unshift(`family=${heading.fontQuery}`);
                    }
                }

                const href = `https://fonts.googleapis.com/css2?${families.join('&')}&display=swap`;
                let link = document.getElementById('live-preview-google-font');
                if (!link) {
                    link = document.createElement('link');
                    link.id = 'live-preview-google-font';
                    link.rel = 'stylesheet';
                    document.head.appendChild(link);
                }
                if (link.getAttribute('href') !== href) {
                    link.href = href;
                }
                return href;
            },

            previewImage(event, targetProp, captureForAi = false) {
                const file = event.target.files[0];
                if (!file) return;

                this[targetProp] = URL.createObjectURL(file);

                if (captureForAi) {
                    this.useLogoForAi = true;
                    const reader = new FileReader();
                    reader.onload = () => {
                        const result = String(reader.result || '');
                        const match = result.match(/^data:([^;]+);base64,(.+)$/);
                        if (match) {
                            this.headerLogoMime = match[1];
                            this.headerLogoBase64 = match[2];
                        }
                    };
                    reader.readAsDataURL(file);
                }
            },

            logoPixelHeight(sizeClass) {
                const map = {
                    'h-9': 24, 'h-10': 28, 'h-12': 34, 'h-14': 38,
                    'h-16': 44, 'h-20': 52, 'h-24': 62, 'h-28': 72,
                };
                return map[sizeClass] || 28;
            },

            logoScaleFactor(scaleClass) {
                const map = { 'scale-100': 1, 'scale-110': 1.1, 'scale-125': 1.25 };
                return map[scaleClass] || 1;
            },

            logoWrapperStyle(section) {
                const cfg = section === 'footer' ? this.footer : this.header;
                const px = this.logoPixelHeight(cfg.logo_size);
                const isOverflow = section === 'header' && cfg.logo_overflow && cfg.variant !== 'centered';

                const styles = [
                    'display: inline-flex', 'align-items: center', 'justify-content: center',
                    'overflow: hidden', 'flex-shrink: 0', 'transition: all 0.2s ease',
                ];

                if (cfg.logo_container === 'circle_white') {
                    const box = px + 8;
                    styles.push(
                        `width: ${box}px`, `height: ${box}px`, 'background-color: #FFFFFF',
                        'border-radius: 9999px', 'padding: 4px',
                        'box-shadow: 0 4px 10px rgba(0,0,0,0.12)', 'border: 1px solid rgba(0,0,0,0.06)'
                    );
                } else if (cfg.logo_container === 'rounded_white') {
                    styles.push(
                        'background-color: #FFFFFF', 'border-radius: 10px', 'padding: 4px 8px',
                        'box-shadow: 0 2px 6px rgba(0,0,0,0.10)', 'border: 1px solid rgba(0,0,0,0.06)'
                    );
                }

                if (isOverflow) {
                    const shift = cfg.logo_size === 'h-28' ? 16 : (cfg.logo_size === 'h-24' ? 13 : 10);
                    styles.push('position: relative', 'z-index: 30', `transform: translateY(${shift}px)`);
                    if (cfg.logo_container === 'circle_white' || cfg.logo_container === 'rounded_white') {
                        styles.push('box-shadow: 0 10px 20px rgba(0,0,0,0.18)');
                    } else {
                        styles.push('filter: drop-shadow(0 6px 10px rgba(0,0,0,0.22))');
                    }
                }

                return styles.join('; ') + ';';
            },

            logoImgStyle(section) {
                const cfg = section === 'footer' ? this.footer : this.header;
                const px = this.logoPixelHeight(cfg.logo_size);
                const scale = this.logoScaleFactor(cfg.logo_scale);

                const styles = [
                    'object-fit: contain', 'transition: transform 0.2s ease', `transform: scale(${scale})`,
                ];

                if (cfg.logo_container === 'circle_white') {
                    styles.push('width: 100%', 'height: 100%');
                } else {
                    styles.push(`height: ${px}px`, 'width: auto');
                }

                if (cfg.logo_container === 'invert_white') {
                    styles.push('filter: brightness(0) invert(1)');
                }

                return styles.join('; ') + ';';
            },

            headerStyles() {
                switch (this.header.bg) {
                    case 'brand_dark':
                        return { bg: this.theme.brandDark, text: 'rgba(255,255,255,0.85)', heading: '#FFFFFF', border: 'rgba(255,255,255,0.12)' };
                    case 'brand_bg':
                        return { bg: this.theme.brandBg, text: this.theme.brandGray, heading: this.theme.brandDark, border: 'rgba(0,0,0,0.08)' };
                    case 'white':
                        return { bg: '#FFFFFF', text: this.theme.brandGray, heading: this.theme.brandDark, border: '#E5E7EB' };
                    default:
                        return { bg: 'rgba(255,255,255,0.92)', text: this.theme.brandGray, heading: this.theme.brandDark, border: '#F3F4F6' };
                }
            },

            ctaButtonStyle() {
                if (this.header.cta_style === 'whatsapp') return 'background-color: #16A34A; color: #FFFFFF;';
                if (this.header.cta_style === 'brand_light') return `background-color: ${this.theme.brandLight}; color: #FFFFFF;`;
                return `background-color: ${this.theme.brandDark}; color: #FFFFFF;`;
            },

            footerStyles() {
                switch (this.footer.bg) {
                    case 'brand_dark':
                        return { bg: this.theme.brandDark, text: 'rgba(255,255,255,0.78)', heading: '#FFFFFF', border: 'rgba(255,255,255,0.12)', chipBg: 'rgba(255,255,255,0.12)', chipText: '#FFFFFF' };
                    case 'brand_light':
                        return { bg: this.theme.brandLight, text: '#0F172A', heading: '#020617', border: 'rgba(2,6,23,0.14)', chipBg: 'rgba(2,6,23,0.10)', chipText: '#020617' };
                    case 'brand_bg':
                        return { bg: this.theme.brandBg, text: '#4B5563', heading: '#111827', border: '#E5E7EB', chipBg: 'rgba(17,24,39,0.08)', chipText: '#1F2937' };
                    case 'white':
                        return { bg: '#FFFFFF', text: '#4B5563', heading: '#111827', border: '#E5E7EB', chipBg: '#F3F4F6', chipText: '#1F2937' };
                    default:
                        return { bg: '#111827', text: '#9CA3AF', heading: '#FFFFFF', border: '#1F2937', chipBg: '#1F2937', chipText: '#D1D5DB' };
                }
            },

            activeSocials() {
                const filled = this.socials.filter(s => s.url && s.url.trim() !== '');
                if (filled.length) return filled;
                return [
                    { network: 'Facebook', url: '#' },
                    { network: 'Instagram', url: '#' },
                    { network: 'TikTok', url: '#' }
                ];
            },

            socialIcon(network) {
                const map = {
                    'Facebook': 'fa-brands fa-facebook-f',
                    'Instagram': 'fa-brands fa-instagram',
                    'TikTok': 'fa-brands fa-tiktok',
                    'YouTube': 'fa-brands fa-youtube',
                    'LinkedIn': 'fa-brands fa-linkedin-in',
                    'X / Twitter': 'fa-brands fa-x-twitter',
                    'Spotify': 'fa-brands fa-spotify',
                    'Google Maps': 'fa-solid fa-location-dot',
                };
                return map[network] || 'fa-solid fa-globe';
            },

            async generarConfiguracionIA() {
                const contextoNegocio = this.giro === 'otro' ? this.giroPersonalizado.trim() : this.giro;
                const usarLogo = Boolean(this.useLogoForAi && this.headerLogoPreview);

                if (!contextoNegocio && !usarLogo) {
                    alert('Selecciona un giro de negocio, describe tu marca o activa la opción de analizar tu logotipo.');
                    return;
                }

                this.isGenerating = true;

                try {
                    const res = await fetch('{{ route('admin.settings.generate-theme') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            contexto: contextoNegocio,
                            use_logo: usarLogo,
                            logo_base64: usarLogo ? this.headerLogoBase64 : '',
                            logo_mime: usarLogo ? this.headerLogoMime : ''
                        })
                    });

                    const json = await res.json();

                    if (res.ok && json.status === 'success') {
                        this.theme.brandDark    = json.data.brandDark;
                        this.theme.brandLight   = json.data.brandLight;
                        this.theme.brandGray    = json.data.brandGray;
                        this.theme.brandBg      = json.data.brandBg;
                        this.theme.font         = json.data.font;
                        this.theme.heading_font = json.data.heading_font || '';

                        this.buildTailwindScript();
                        window.dispatchEvent(new CustomEvent('cms-font-sync', { detail: { role: 'body', family: this.theme.font } }));
                        window.dispatchEvent(new CustomEvent('cms-font-sync', { detail: { role: 'heading', family: this.theme.heading_font } }));
                    } else {
                        alert(json.message || 'No se pudo generar la paleta con IA.');
                    }
                } catch (e) {
                    console.error(e);
                    alert('Ocurrió un error de conexión con el servidor.');
                } finally {
                    this.isGenerating = false;
                }
            },

            async generarDescripcionIA() {
                this.isGeneratingDesc = true;
                this.aiDescError = '';

                try {
                    const res = await fetch('{{ route('admin.settings.generate-description') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            site_name: this.siteName,
                            current_description: this.siteDescription,
                            tone: this.aiDescTone,
                            instruction: this.aiDescInstruction
                        })
                    });

                    const json = await res.json();

                    if (res.ok && json.status === 'success' && json.data?.description) {
                        this.previousDescription = this.siteDescription;
                        this.siteDescription = json.data.description;
                    } else {
                        this.aiDescError = json.message || 'No se pudo generar la descripción con IA.';
                    }
                } catch (e) {
                    console.error(e);
                    this.aiDescError = 'Ocurrió un error de conexión con el servidor.';
                } finally {
                    this.isGeneratingDesc = false;
                }
            },

            undoDescription() {
                if (this.previousDescription !== null) {
                    this.siteDescription = this.previousDescription;
                    this.previousDescription = null;
                }
            },

            buildTailwindScript(bodyFontObj = null, headingFontObj = null) {
                const body = this.getFontDetails(this.theme.font, bodyFontObj);
                const rawHeading = String(this.theme.heading_font || '').trim();
                const hasSeparateHeading = Boolean(
                    rawHeading && rawHeading.toLowerCase() !== body.fontName.toLowerCase()
                );

                const heading = hasSeparateHeading
                    ? this.getFontDetails(rawHeading, headingFontObj)
                    : body;

                const href = this.loadPreviewFont(bodyFontObj, headingFontObj);

                const headingConfigLine = hasSeparateHeading
                    ? `\n                    heading: ['"${heading.fontName}"', ${heading.fallbackStack}],\n                    display: ['"${heading.fontName}"', ${heading.fallbackStack}],`
                    : '';

                const headingStyleBlock = hasSeparateHeading
                    ? `\n<style>\n    h1:not(.font-sans), h2:not(.font-sans), h3:not(.font-sans), h4:not(.font-sans), h5:not(.font-sans), h6:not(.font-sans), .font-heading, .prose :is(h1, h2, h3, h4, h5, h6):not(.font-sans) {\n        font-family: '${heading.fontName}', ${heading.cssFallback};\n    }\n<\/style>`
                    : '';

                this.tailwindScript = `<link href="${href}" rel="stylesheet">\n<script>\n    tailwind.config = {\n        theme: {\n            extend: {\n                fontFamily: {\n                    sans: ['"${body.fontName}"', ${body.fallbackStack}],${headingConfigLine}\n                },\n                colors: {\n                    brandDark: '${this.theme.brandDark}',\n                    brandLight: '${this.theme.brandLight}',\n                    brandGray: '${this.theme.brandGray}',\n                    brandBg: '${this.theme.brandBg}',\n                }\n            }\n        }\n    }\n<\/script>${headingStyleBlock}`;
            },

            syncMainWhatsapp() {
                const firstWa = this.phones.find(p => p.is_whatsapp && p.number.trim() !== '');
                if (firstWa) {
                    this.whatsappNumber = firstWa.number.replace(/[^0-9]/g, '');
                }
            },

            addPhone() {
                this.phones.push({ label: '', number: '', is_whatsapp: true, is_call: true });
            },
            removePhone(index) {
                this.phones.splice(index, 1);
                this.syncMainWhatsapp();
            },
            addSocial() {
                this.socials.push({ network: 'Instagram', url: '' });
            },
            removeSocial(index) {
                this.socials.splice(index, 1);
            }
        }
    }
    </script>
</x-app-layout>