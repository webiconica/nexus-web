<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
     <?php $__env->slot('header', null, []); ?> 
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <?php echo e(__('Configuración Global del Sitio')); ?>

        </h2>
     <?php $__env->endSlot(); ?>

    <div class="py-10">
        <div class="max-w-[1440px] mx-auto sm:px-6 lg:px-8" x-data="settingsWorkspace()" x-init="init()">

            <?php if(session('success')): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-2xl flex items-center shadow-sm">
                <i class="fa-solid fa-circle-check mr-3 text-xl"></i>
                <span class="font-semibold"><?php echo e(session('success')); ?></span>
            </div>
            <?php endif; ?>

            <?php if(session('error')): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-2xl flex items-center shadow-sm">
                <i class="fa-solid fa-circle-exclamation mr-3 text-xl"></i>
                <span class="font-semibold"><?php echo e(session('error')); ?></span>
            </div>
            <?php endif; ?>

            <form id="reset-ai-form" action="<?php echo e(route('admin.settings.reset-ai-usage')); ?>" method="POST" class="hidden">
                <?php echo csrf_field(); ?>
            </form>

            <form action="<?php echo e(route('admin.settings.update')); ?>" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="_active_tab" :value="activeTab">

                <!-- NAVEGACIÓN DE PESTAÑAS -->
                <div class="border-b border-gray-200 mb-8">
                    <nav class="-mb-px flex space-x-6 overflow-x-auto pb-0.5">
                        <button type="button" @click.prevent="switchTab('generales')"
                                :class="activeTab === 'generales' ? 'border-brandDark text-brandDark' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-xs uppercase tracking-wider transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-building"></i> Identidad
                        </button>

                        <button type="button" @click.prevent="switchTab('diseno')"
                                :class="activeTab === 'diseno' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-xs uppercase tracking-wider transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-palette"></i> Diseño
                        </button>

                        <button type="button" @click.prevent="switchTab('encabezado')"
                                :class="activeTab === 'encabezado' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-xs uppercase tracking-wider transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-window-maximize"></i> Encabezado
                        </button>

                        <button type="button" @click.prevent="switchTab('pie_pagina')"
                                :class="activeTab === 'pie_pagina' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-xs uppercase tracking-wider transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-shoe-prints"></i> Pie de Página
                        </button>

                        <button type="button" @click.prevent="switchTab('contacto')"
                                :class="activeTab === 'contacto' ? 'border-brandDark text-brandDark' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-xs uppercase tracking-wider transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-phone"></i> Contacto
                        </button>

                        <button type="button" @click.prevent="switchTab('turnstile')"
                                :class="activeTab === 'turnstile' ? 'border-brandDark text-brandDark' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-xs uppercase tracking-wider transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved"></i> Turnstile
                        </button>

                        <button type="button" @click.prevent="switchTab('branding')"
                                :class="activeTab === 'branding' ? 'border-brandDark text-brandDark' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-xs uppercase tracking-wider transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-image"></i> Logotipos
                        </button>

                        <button type="button" @click.prevent="switchTab('scripts')"
                                :class="activeTab === 'scripts' ? 'border-brandDark text-brandDark' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-xs uppercase tracking-wider transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-code"></i> Scripts
                        </button>

                        <button type="button" @click.prevent="switchTab('ia')"
                                :class="activeTab === 'ia' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-xs uppercase tracking-wider transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Motor IA & Chatbot
                        </button>

                        <button type="button" @click.prevent="switchTab('prompts')"
                                :class="activeTab === 'prompts' ? 'border-brandDark text-brandDark' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-xs uppercase tracking-wider transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-robot"></i> Prompts IA
                        </button>
                    </nav>
                </div>

                <div class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-gray-100 space-y-6">

                    <!-- PESTAÑA 1: IDENTIDAD PRINCIPAL -->
                    <div x-show="activeTab === 'generales'" class="space-y-6">
                        <h3 class="text-sm font-bold uppercase tracking-widest text-brandDark border-b pb-2">Identidad Principal</h3>

                        <div class="grid grid-cols-1 gap-6">
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Nombre del Sitio *</label>
                                <input type="text" name="site_name" x-model="siteName" required
                                       class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight focus:ring-1 focus:ring-brandLight transition">
                            </div>

                            <div class="space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="block text-xs font-bold uppercase text-gray-500">
                                        Descripción principal del sitio web *
                                    </label>

                                    <div class="flex items-center gap-2">
                                        <button type="button"
                                                x-show="previousDescription !== null"
                                                @click="undoDescription()"
                                                style="display: none;"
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

                                <!-- Panel desplegable de ajuste con IA -->
                                <div x-show="aiDescOpen"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     style="display: none;"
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
                                                <span x-show="isGeneratingDesc" style="display: none;" class="flex items-center gap-1.5">
                                                    <i class="fa-solid fa-spinner fa-spin"></i> Redactando...
                                                </span>
                                            </button>
                                        </div>
                                    </div>

                                    <template x-if="aiDescError">
                                        <p class="text-xs font-semibold text-red-600" x-text="aiDescError"></p>
                                    </template>
                                </div>

                                <textarea name="site_description" x-model="siteDescription" rows="3" required
                                          class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight focus:ring-1 focus:ring-brandLight transition"></textarea>

                                <div class="flex flex-wrap items-center justify-between text-[11px] text-gray-400">
                                    <span>Se usa en el SEO del sitio (meta description), tarjetas y pie de página.</span>
                                    <span :class="siteDescription.length > 165 ? 'text-amber-600 font-semibold' : 'text-gray-400'"
                                          x-text="siteDescription.length + ' caracteres (ideal SEO: 125–165)'"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BLOQUE SPLIT CON PREVISUALIZADOR EN VIVO (DISEÑO, ENCABEZADO Y PIE DE PÁGINA) -->
                    <div x-show="['diseno', 'encabezado', 'pie_pagina'].includes(activeTab)" style="display: none;">
                        <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
                            <!-- Columna Izquierda: Controles -->
                            <div class="xl:col-span-7">
                                <div x-show="activeTab === 'diseno'" style="display: none;">
                                    <?php echo $__env->make('admin.settings.partials.tab-design', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                </div>

                                <div x-show="activeTab === 'encabezado'" style="display: none;">
                                    <?php echo $__env->make('admin.settings.partials.tab-header', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                </div>

                                <div x-show="activeTab === 'pie_pagina'" style="display: none;">
                                    <?php echo $__env->make('admin.settings.partials.tab-footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                </div>
                            </div>

                            <!-- Columna Derecha: Previsualizador en Tiempo Real -->
                            <div class="xl:col-span-5">
                                <?php echo $__env->make('admin.settings.partials.live-preview', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            </div>
                        </div>
                    </div>

                    <!-- PESTAÑA 5: CONTACTO Y REDES -->
                    <div x-show="activeTab === 'contacto'" style="display: none;">
                        <?php echo $__env->make('admin.settings.partials.tab-contact', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </div>

                    <!-- PESTAÑA 6: TURNSTILE -->
                    <div x-show="activeTab === 'turnstile'" style="display: none;">
                        <?php echo $__env->make('admin.settings.partials.tab-turnstile', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </div>

                    <!-- PESTAÑA 7: LOGOTIPOS -->
                    <div x-show="activeTab === 'branding'" style="display: none;" class="space-y-6">
                        <div class="border-b pb-3">
                            <h3 class="text-sm font-bold uppercase tracking-widest text-brandDark">Logotipos e Ícono del Navegador</h3>
                            <p class="text-xs text-gray-500 mt-1">Al subir un logo aquí podrás verlo de inmediato en el Previsualizador de Encabezado y Pie de Página.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <!-- Logo del Header -->
                            <div class="bg-gray-50 p-5 rounded-2xl border border-gray-200 flex flex-col justify-between space-y-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-600 mb-3">Logo del Header</label>
                                    <div class="h-20 bg-white rounded-xl border border-gray-200 flex items-center justify-center p-3 shadow-inner">
                                        <template x-if="headerLogoPreview">
                                            <img :src="headerLogoPreview" class="max-h-14 object-contain">
                                        </template>
                                        <template x-if="!headerLogoPreview">
                                            <span class="text-xs text-gray-400">Sin logo cargado</span>
                                        </template>
                                    </div>
                                </div>
                                <input type="file" name="header_logo" accept="image/*" @change="previewImage($event, 'headerLogoPreview')"
                                       class="w-full px-3 py-2.5 bg-white rounded-xl border border-gray-200 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brandDark file:text-white hover:file:bg-brandLight transition">
                            </div>

                            <!-- Logo del Footer (Opcional) -->
                            <div class="bg-gray-50 p-5 rounded-2xl border border-gray-200 flex flex-col justify-between space-y-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Logo del Footer (Opcional)</label>
                                    <p class="text-[11px] text-gray-400 mb-2">Útil si tu footer es oscuro y necesitas versión blanca. Si no subes uno, usa el del Header.</p>
                                    <div class="h-20 bg-slate-900 rounded-xl border border-slate-700 flex items-center justify-center p-3 shadow-inner">
                                        <template x-if="footerLogoPreview">
                                            <img :src="footerLogoPreview" class="max-h-14 object-contain">
                                        </template>
                                        <template x-if="!footerLogoPreview">
                                            <span class="text-xs text-slate-400">Usará el logo del Header</span>
                                        </template>
                                    </div>
                                </div>
                                <input type="file" name="footer_logo" accept="image/*" @change="previewImage($event, 'footerLogoPreview')"
                                       class="w-full px-3 py-2.5 bg-white rounded-xl border border-gray-200 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brandDark file:text-white hover:file:bg-brandLight transition">
                            </div>

                            <!-- Favicon -->
                            <div class="bg-gray-50 p-5 rounded-2xl border border-gray-200 flex flex-col justify-between space-y-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-600 mb-3">Favicon (.ico / .png)</label>
                                    <div class="h-20 bg-white rounded-xl border border-gray-200 flex items-center justify-center p-3 shadow-inner">
                                        <?php if(isset($settings['favicon'])): ?>
                                            <img src="<?php echo e(asset('storage/' . $settings['favicon'])); ?>" class="h-10 w-10 object-contain">
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400">Sin favicon</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <input type="file" name="favicon" accept=".ico,.png"
                                       class="w-full px-3 py-2.5 bg-white rounded-xl border border-gray-200 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brandDark file:text-white hover:file:bg-brandLight transition">
                            </div>
                        </div>
                    </div>

                    <!-- PESTAÑA 8: SCRIPTS -->
                    <div x-show="activeTab === 'scripts'" style="display: none;" class="space-y-8">
                        <h3 class="text-sm font-bold uppercase tracking-widest text-brandDark border-b pb-2">Inyección de Códigos</h3>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Scripts en el <HEAD></label>
                            <textarea name="head_scripts" rows="5" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight focus:ring-1 focus:ring-brandLight transition font-mono text-sm text-gray-700 leading-relaxed"><?php echo e($settings['head_scripts'] ?? ''); ?></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Scripts al inicio del <BODY></label>
                            <textarea name="body_start_scripts" rows="5" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight focus:ring-1 focus:ring-brandLight transition font-mono text-sm text-gray-700 leading-relaxed"><?php echo e($settings['body_start_scripts'] ?? ''); ?></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Scripts al final del <BODY></label>
                            <textarea name="body_end_scripts" rows="5" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight focus:ring-1 focus:ring-brandLight transition font-mono text-sm text-gray-700 leading-relaxed"><?php echo e($settings['body_end_scripts'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- PESTAÑA 9: MOTOR IA Y CHATBOT -->
                    <?php
                        $isSuperAdmin = auth()->check() && auth()->user()->hasRole('Super Admin');
                        $keySource    = $aiSummary['key_source'] ?? 'platform';
                        $isUnlimited  = (bool) ($aiSummary['is_unlimited'] ?? false);
                        $allowByok    = (bool) ($aiSummary['allow_byok'] ?? true);
                        $canEditKey   = $isSuperAdmin || $allowByok;
                        $canResetAi   = $isSuperAdmin || $keySource === 'byok';
                        $isExhausted  = !$isUnlimited && $keySource === 'platform' && ($aiSummary['remaining_mxn'] ?? 0) <= 0;

                        $blogAutoCategories = \App\Models\PostCategory::where('is_active', true)
                            ->orderBy('sort_order')
                            ->orderBy('name')
                            ->get(['name', 'slug']);

                        $rawAutoTopics = (string) ($settings['blog_auto_topics'] ?? '');
                        $pendingTopicsCount = count(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawAutoTopics))));
                    ?>

                    <div x-show="activeTab === 'ia'" style="display: none;"
                         x-data="{
                            testing: false,
                            testResult: null,
                            apiKeyInput: <?php echo e(\Illuminate\Support\Js::from($settings['gemini_api_key'] ?? '')); ?>,
                            async testKey() {
                                this.testing = true;
                                this.testResult = null;
                                try {
                                    const res = await fetch('<?php echo e(route('admin.settings.test-ai')); ?>', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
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
                        <div class="space-y-8">

                            <!-- 1. INTERRUPTOR MAESTRO Y MONITOR DE GASTO -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                                <!-- Control Maestro, Origen de API Key y Modelos -->
                                <div class="lg:col-span-7 bg-gray-50 p-6 rounded-2xl border border-gray-200 space-y-5">
                                    <div class="flex items-center justify-between pb-4 border-b border-gray-200">
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h3 class="text-base font-bold text-gray-900">Motor de IA (Google Gemini)</h3>
                                                <?php if($keySource === 'byok'): ?>
                                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                        Llave Propia (BYOK)
                                                    </span>
                                                <?php elseif($isUnlimited): ?>
                                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 border border-indigo-200">
                                                        Plataforma · Ilimitado
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 border border-indigo-200">
                                                        Motor Incluido (Plataforma)
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-1">Encendido: constructor modular y herramientas con IA. Apagado: editor clásico HTML.</p>
                                        </div>

                                        <!-- Switch reactivo con Alpine (estable en producción con Vite) -->
                                        <label x-data="{ on: <?php echo e(($settings['ai_enabled'] ?? '0') === '1' ? 'true' : 'false'); ?> }"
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

                                    <!-- API Key (Opcional si BYOK está permitido) -->
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-sm font-bold text-gray-700">
                                                Gemini API Key
                                                <?php if($canEditKey): ?>
                                                    <span class="text-xs font-normal text-gray-500">(opcional)</span>
                                                <?php endif; ?>
                                            </label>
                                        </div>

                                        <?php if($canEditKey): ?>
                                            <div class="flex gap-2">
                                                <input type="password" name="gemini_api_key" x-model="apiKeyInput"
                                                       autocomplete="new-password"
                                                       placeholder="Vacío = usar saldo de plataforma (o pega tu AIzaSy...)"
                                                       class="flex-1 rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm font-mono">
                                                <button type="button" @click="testKey()" :disabled="testing"
                                                        class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-xs font-bold rounded-xl transition shrink-0">
                                                    <span x-show="!testing"><i class="fa-solid fa-plug mr-1"></i> Probar Conexión</span>
                                                    <span x-show="testing" style="display: none;">Probando...</span>
                                                </button>
                                            </div>
                                            <p class="text-[11px] text-gray-500 mt-1.5">
                                                Déjalo vacío para usar el saldo incluido de la plataforma. Si guardas tu propia clave de Google AI Studio, el consumo se facturará en tu cuenta de Google sin límite de plataforma.
                                            </p>
                                        <?php else: ?>
                                            <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-white border border-gray-200">
                                                <div class="text-xs text-gray-600">
                                                    <i class="fa-solid fa-shield-halved text-indigo-600 mr-1.5"></i>
                                                    Este sitio opera con el motor de IA gestionado por la plataforma.
                                                </div>
                                                <button type="button" @click="testKey()" :disabled="testing"
                                                        class="px-3.5 py-2 bg-gray-800 hover:bg-gray-900 text-white text-xs font-bold rounded-xl transition shrink-0">
                                                    <span x-show="!testing"><i class="fa-solid fa-plug mr-1"></i> Probar Conexión</span>
                                                    <span x-show="testing" style="display: none;">Probando...</span>
                                                </button>
                                            </div>
                                        <?php endif; ?>

                                        <template x-if="testResult">
                                            <div class="mt-2 p-3 rounded-xl text-xs font-semibold"
                                                 :class="testResult.ok ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'"
                                                 x-text="testResult.message">
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Modelo por Defecto y Tipo de Cambio (solo editable por Super Admin) -->
                                    <div class="grid grid-cols-1 <?php echo e($isSuperAdmin ? 'sm:grid-cols-2' : ''); ?> gap-4">
                                        <div>
                                            <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Modelo por Defecto (Editor)</label>
                                            <select name="ai_default_model" class="w-full rounded-xl border-gray-300 text-sm">
                                                <?php $__currentLoopData = $aiModels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $modelKey => $modelInfo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <option value="<?php echo e($modelKey); ?>" <?php echo e(($settings['ai_default_model'] ?? 'gemini-3.8-flash') === $modelKey ? 'selected' : ''); ?>>
                                                        <?php echo e($modelInfo['label']); ?>

                                                    </option>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </select>
                                        </div>

                                        <?php if($isSuperAdmin): ?>
                                            <div>
                                                <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Tipo de Cambio (USD → MXN)</label>
                                                <input type="number" step="0.01" name="ai_usd_to_mxn"
                                                       value="<?php echo e($settings['ai_usd_to_mxn'] ?? '20.00'); ?>"
                                                       class="w-full rounded-xl border-gray-300 text-sm">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Tarjeta de Control de Saldo y Consumo -->
                                <div class="lg:col-span-5 text-white p-6 rounded-2xl shadow-lg flex flex-col justify-between space-y-5"
                                     style="background-color: #0f172a;">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-3">
                                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-300">
                                                <?php if($keySource === 'byok'): ?>
                                                    Consumo con Llave Propia
                                                <?php elseif($isUnlimited): ?>
                                                    Consumo de Plataforma
                                                <?php else: ?>
                                                    Saldo Incluido en tu Plan
                                                <?php endif; ?>
                                            </span>
                                            <span class="text-xs px-2.5 py-0.5 rounded-full bg-white/10 text-gray-300">
                                                <?php echo e(number_format($aiSummary['total_requests'])); ?> peticiones
                                            </span>
                                        </div>

                                        <div class="flex items-baseline justify-between gap-3 mb-2">
                                            <div>
                                                <?php if($isUnlimited): ?>
                                                    <span class="text-3xl font-black text-emerald-400">Ilimitado</span>
                                                    <span class="block text-xs text-gray-400 mt-0.5">Sin corte automático</span>
                                                <?php else: ?>
                                                    <span class="text-3xl font-black <?php echo e($isExhausted ? 'text-red-400' : 'text-white'); ?>">
                                                        $<?php echo e(number_format($aiSummary['remaining_mxn'], 2)); ?>

                                                    </span>
                                                    <span class="text-xs text-gray-400">
                                                        MXN de $<?php echo e(number_format($aiSummary['budget_mxn'], 2)); ?>

                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="text-right">
                                                <span class="text-xs text-gray-300 block">
                                                    Gastado: $<?php echo e(number_format($aiSummary['spent_mxn'], 2)); ?> MXN
                                                </span>
                                                <span class="text-[11px] text-gray-400">
                                                    (<?php echo e(number_format($aiSummary['total_tokens'])); ?> tokens)
                                                </span>
                                            </div>
                                        </div>

                                        <?php if(!$isUnlimited): ?>
                                            <div class="w-full bg-white/10 rounded-full h-2.5 overflow-hidden mb-3">
                                                <div class="h-2.5 rounded-full transition-all duration-500"
                                                     style="width: <?php echo e($aiSummary['percent_used']); ?>%; background-color: <?php echo e(($isExhausted || $aiSummary['low_balance']) ? '#ef4444' : '#34d399'); ?>;"></div>
                                            </div>
                                        <?php endif; ?>

                                        <?php if($isExhausted): ?>
                                            <div class="p-3 rounded-xl bg-red-500/20 border border-red-400/30 text-xs text-red-200 flex items-start gap-2">
                                                <i class="fa-solid fa-ban text-red-400 mt-0.5"></i>
                                                <span>
                                                    Saldo incluido agotado.
                                                    <?php if($allowByok): ?>
                                                        Ingresa tu propia API Key de Gemini a la izquierda y guarda cambios, o solicita una recarga.
                                                    <?php else: ?>
                                                        Solicita una recarga de saldo de IA para reactivar el servicio.
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        <?php elseif($aiSummary['low_balance']): ?>
                                            <div class="p-3 rounded-xl bg-amber-500/20 border border-amber-400/30 text-xs text-amber-200 flex items-start gap-2">
                                                <i class="fa-solid fa-triangle-exclamation text-amber-400 mt-0.5"></i>
                                                <span>
                                                    <?php if($keySource === 'byok'): ?>
                                                        Saldo de referencia bajo (menos del 15%). Revisa tu cuota en Google AI Studio.
                                                    <?php else: ?>
                                                        Saldo incluido bajo (menos del 15%). Considera recargar saldo o conectar tu propia API Key.
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Pie de tarjeta: Presupuesto editable solo para BYOK o Ilimitado; Reset restringido -->
                                    <div class="pt-4 border-t border-white/10 flex items-end justify-between gap-3">
                                        <?php if($keySource === 'byok' || $isUnlimited): ?>
                                            <div class="flex-1">
                                                <label class="block text-[11px] font-bold uppercase text-gray-400 mb-1">
                                                    Presupuesto Referencia (MXN)
                                                </label>
                                                <input type="number" step="1" name="ai_budget_mxn"
                                                       value="<?php echo e($settings['ai_budget_mxn'] ?? '100'); ?>"
                                                       class="w-full rounded-xl bg-white/10 border-white/20 text-white text-sm focus:border-indigo-400">
                                            </div>
                                        <?php else: ?>
                                            <div class="flex-1 text-xs text-gray-300">
                                                <span class="block text-[11px] font-bold uppercase text-gray-400">Límite de Plan</span>
                                                <span>$<?php echo e(number_format($aiSummary['budget_mxn'], 2)); ?> MXN asignados</span>
                                                <?php if($isSuperAdmin): ?>
                                                    <span class="block text-[11px] text-indigo-300 mt-0.5">Editable desde /admin/clientes</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if($canResetAi): ?>
                                            <button type="button"
                                                    onclick="if(confirm('¿Reiniciar el contador de gasto a $0.00 MXN?')) document.getElementById('reset-ai-form').submit();"
                                                    class="px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-xs font-bold rounded-xl transition text-gray-200 shrink-0">
                                                <i class="fa-solid fa-rotate-left mr-1"></i> Reiniciar Gasto
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. CONFIGURACIÓN DEL CHATBOT PÚBLICO -->
                            <div class="bg-gray-50 p-6 rounded-2xl border border-gray-200 space-y-5">
                                <div class="flex items-center justify-between pb-4 border-b border-gray-200">
                                    <div>
                                        <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                                            <i class="fa-solid fa-robot text-indigo-600"></i> Asistente Virtual / Chatbot del Sitio Público
                                        </h3>
                                        <p class="text-xs text-gray-500">Muestra un widget de atención con IA en el frontend capaz de responder dudas y capturar leads directo al CRM.</p>
                                    </div>

                                    <!-- Switch reactivo con Alpine -->
                                    <label x-data="{ on: <?php echo e(($settings['chatbot_enabled'] ?? '0') === '1' ? 'true' : 'false'); ?> }"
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

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Nombre del Asistente</label>
                                        <input type="text" name="chatbot_name"
                                               value="<?php echo e($settings['chatbot_name'] ?? 'Asistente Virtual'); ?>"
                                               placeholder="Ej. Sofía - Asesora Web"
                                               class="w-full rounded-xl border-gray-300 text-sm">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Modelo del Chatbot</label>
                                        <select name="chatbot_model" class="w-full rounded-xl border-gray-300 text-sm">
                                            <?php $__currentLoopData = $aiModels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $modelKey => $modelInfo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($modelKey); ?>" <?php echo e(($settings['chatbot_model'] ?? 'gemini-3.5-flash-lite') === $modelKey ? 'selected' : ''); ?>>
                                                    <?php echo e($modelInfo['label']); ?>

                                                </option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Mensaje de Bienvenida</label>
                                        <input type="text" name="chatbot_welcome"
                                               value="<?php echo e($settings['chatbot_welcome'] ?? '¡Hola! 👋 ¿En qué puedo ayudarte hoy?'); ?>"
                                               class="w-full rounded-xl border-gray-300 text-sm">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-600 mb-1">Base de Conocimiento e Instrucciones del Chatbot</label>
                                    <textarea name="chatbot_context" rows="4"
                                              placeholder="Describe aquí los servicios de la empresa, horarios, ubicación, tono de atención y reglas para pedir datos de contacto..."
                                              class="w-full rounded-xl border-gray-300 text-sm"><?php echo e($settings['chatbot_context'] ?? 'Eres el asistente virtual oficial del sitio web. Responde de forma amable, breve y profesional. Si el usuario muestra interés en cotizar o contratar un servicio, pídele su nombre y número de WhatsApp para que un asesor lo contacte.'); ?></textarea>
                                    <p class="text-[11px] text-gray-500 mt-1">
                                        <i class="fa-solid fa-circle-info text-indigo-500"></i> Además de este texto, el chatbot leerá automáticamente tus Páginas publicadas, Catálogo, Blog y teléfonos oficiales.
                                    </p>
                                </div>
                            </div>

                            <!-- 3. BORRADORES AUTOMÁTICOS DE BLOG CON IA -->
                            <div class="bg-gray-50 p-6 rounded-2xl border border-gray-200 space-y-5">
                                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-200">
                                    <div>
                                        <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                                            <i class="fa-solid fa-newspaper text-indigo-600"></i> Borradores Automáticos de Blog con IA
                                        </h3>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            Genera borradores diarios descontando de tu saldo IA, clasificados automáticamente en tus categorías activas para revisión antes de publicar.
                                        </p>
                                    </div>

                                    <span class="px-3 py-1 rounded-full text-xs font-bold <?php echo e($pendingTopicsCount > 0 ? 'bg-indigo-100 text-indigo-700' : 'bg-white border border-gray-200 text-gray-500'); ?>">
                                        <?php echo e($pendingTopicsCount); ?> tema(s) en cola
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <label class="flex items-start gap-3 p-4 rounded-2xl border border-gray-200 bg-white cursor-pointer hover:border-indigo-400 transition">
                                        <input type="hidden" name="blog_auto_drafts_enabled" value="0">
                                        <input type="checkbox"
                                               name="blog_auto_drafts_enabled"
                                               value="1"
                                               <?php if(($settings['blog_auto_drafts_enabled'] ?? '0') === '1'): echo 'checked'; endif; ?>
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
                                               <?php if(($settings['blog_auto_ideate_enabled'] ?? '0') === '1'): echo 'checked'; endif; ?>
                                               class="mt-1 w-5 h-5 text-indigo-600 rounded focus:ring-indigo-500">
                                        <div>
                                            <span class="block text-sm font-bold text-gray-800">Modo autónomo si la cola está vacía</span>
                                            <span class="block text-xs text-gray-500 mt-0.5">
                                                Si no quedan temas escritos abajo, Gemini propondrá un tema nuevo usando la descripción del sitio, catálogo y categorías sin repetir artículos previos.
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
                                        <?php $__currentLoopData = $aiModels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $modelKey => $modelInfo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($modelKey); ?>" <?php if(($settings['blog_auto_model'] ?? '') === $modelKey): echo 'selected'; endif; ?>>
                                                <?php echo e($modelInfo['label']); ?>

                                            </option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>

                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                        <label class="block text-xs font-bold uppercase text-gray-600">
                                            Cola de Temas Pendientes (uno por línea)
                                        </label>
                                        <a href="<?php echo e(route('admin.post-categories.index')); ?>" class="text-xs font-bold text-indigo-600 hover:underline">
                                            <i class="fa-solid fa-folder-tree mr-1"></i> Administrar categorías del blog
                                        </a>
                                    </div>

                                    <textarea name="blog_auto_topics"
                                              rows="6"
                                              placeholder="Cómo elegir el mejor plan para tu negocio
5 errores comunes en SEO local | seo
Guía paso a paso para automatizar WhatsApp | automatizacion"
                                              class="w-full rounded-xl border-gray-300 text-sm font-mono focus:border-indigo-500 focus:ring-indigo-500"><?php echo e($settings['blog_auto_topics'] ?? ''); ?></textarea>

                                    <p class="text-xs text-gray-500 mt-2">
                                        Cada ejecución toma la <strong>primera línea</strong>, crea el borrador y la elimina de la cola. Puedes forzar una categoría añadiendo <code class="px-1.5 py-0.5 bg-white border border-gray-200 rounded font-mono">| nombre-o-slug</code>; si lo omites, Gemini elegirá la mejor categoría activa.
                                    </p>

                                    <?php if($blogAutoCategories->isNotEmpty()): ?>
                                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                                            <span class="text-[11px] font-bold text-gray-400 uppercase mr-1">Categorías activas:</span>
                                            <?php $__currentLoopData = $blogAutoCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <span class="px-2.5 py-0.5 rounded-full bg-white border border-gray-200 text-slate-700 text-[11px] font-semibold">
                                                    <?php echo e($cat->name); ?> <span class="text-slate-400 font-mono">(<?php echo e($cat->slug); ?>)</span>
                                                </span>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- PESTAÑA 10: PROMPTS IA -->
                    <?php
                        $defaultPromptPages = <<<'TEXT'
Actúa como un diseñador UI/UX senior, desarrollador web experto y copywriter de conversión. Por favor, crea el contenido y código HTML de una nueva sección para mi sitio web.

REQUISITOS TÉCNICOS ESTRICTOS:
- Entrega ÚNICAMENTE fragmentos HTML (<section>...</section>). PROHIBIDO incluir <!DOCTYPE>, <html>, <head>, <body>, <header>, <nav>, <footer> ni sintaxis Blade (@if, @foreach, {{ }}).
- Utiliza Tailwind CSS, íconos de FontAwesome 6 (<i class="fa-solid fa-..."></i> / <i class="fa-brands fa-..."></i>) y Alpine.js 3.x (x-data, x-show, @click, :class, @submit.prevent).
- Plugins de Alpine.js YA cargados en el núcleo (úsalos directamente, NO agregues <script> CDN ni librerías externas):
  * x-intersect.once (@alpinejs/intersect): animaciones sutiles al hacer scroll o contadores. Nunca ocultes el Hero inicial con opacity-0.
  * x-collapse (@alpinejs/collapse): acordeones de Preguntas Frecuentes (FAQ), filtros y desplegables con transición suave de altura.
  * x-trap / x-trap.noscroll (@alpinejs/focus): encerrar el foco del teclado dentro de modales, lightboxes y drawers.
  * x-mask (@alpinejs/mask): formatear teléfonos (99 9999 9999), códigos postales o montos en formularios.
- En cualquier elemento con x-show que inicie oculto, agrega style="display: none;" para evitar parpadeos al cargar.
- Genera un diseño moderno, limpio, con alto contraste, espaciado amplio (py-16 md:py-24) y 100% responsive.

PALETA Y TIPOGRAFÍA DINÁMICAS (tailwind.config):
- Primario Oscuro: bg-brandDark o text-brandDark
- Primario Claro (Acentos): bg-brandLight o text-brandLight
- Textos secundarios: text-brandGray
- Fondos claros: bg-brandBg (o bg-white)
- Tipografía principal: font-sans

ESTILOS ESPECIALES:
- Puedes usar la clase 'glow-effect' para aplicar nuestra sombra luminosa de acento.
- Usa bordes redondeados modernos (rounded-2xl / rounded-3xl) y sombras suaves.
TEXT;

                        $defaultPromptPosts = <<<'TEXT'
Actúa como un redactor SEO experto y estructurador de contenido web. Escribe una entrada de blog detallada, escaneable y persuasiva.

PALETA Y TIPOGRAFÍA DINÁMICAS (tailwind.config):
- Primario Oscuro: bg-brandDark o text-brandDark
- Primario Claro (Acentos): bg-brandLight o text-brandLight
- Textos secundarios: text-brandGray
- Fondos claros: bg-brandBg (o bg-white)
- Tipografía principal: font-sans

ESTILOS ESPECIALES:
- Puedes usar la clase 'glow-effect' para aplicar nuestra sombra luminosa de acento en cajas destacadas o CTA.

REQUISITOS DEL FORMATO:
- Entrega el resultado directamente en código HTML limpio (sin <!DOCTYPE>, <html>, <head>, <body> ni sintaxis Blade).
- Utiliza etiquetas semánticas (<h2>, <h3>, <p>, <ul>, <li>, <strong>).
- Utiliza clases de Tailwind CSS para darle formato y espaciado (ej. text-brandGray, mb-4, text-2xl, font-bold, rounded-2xl).
- Para títulos principales usa text-brandDark y para palabras clave, citas o acentos visuales usa text-brandLight.
- Si incluyes un bloque desplegable de Preguntas Frecuentes (FAQ) al final, puedes usar Alpine.js 3.x con x-collapse y style="display: none;" en los paneles cerrados (sin agregar <script> CDN).

ESTRUCTURA SOLICITADA:
1. Un título h2 atrapante.
2. Una introducción ganadora enfocada en la intención de búsqueda.
3. Al menos 3 subtítulos h3 con contenido de valor, listas o cajas destacadas.
4. Una conclusión con un Call to Action (Llamado a la acción) en un bloque visual atractivo.
5. Sugiere también una descripción breve (excerpt) de máximo 155 caracteres.
TEXT;
                    ?>

                    <div x-show="activeTab === 'prompts'" style="display: none;" class="space-y-6">
                        <div class="border-b pb-2">
                            <h3 class="text-sm font-bold uppercase tracking-widest text-brandDark">Instrucciones Base para IA</h3>
                            <p class="text-xs text-gray-500 mt-1">Estas reglas base se combinan automáticamente con tu Tailwind Config, Directorio de Contacto y Turnstile cada vez que generas un módulo o página.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-8">
                            <div x-data="{ copyText() { navigator.clipboard.writeText($refs.promptPages.value); alert('¡Prompt de Páginas copiado al portapapeles!'); } }">
                                <div class="flex justify-between items-center mb-2">
                                    <label class="block text-xs font-bold uppercase text-gray-500">Prompt Base para Páginas y Módulos</label>
                                    <button type="button" @click="copyText()" class="inline-flex items-center gap-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold py-1.5 px-3 rounded-lg transition shadow-sm border border-gray-200">
                                        <i class="fa-regular fa-copy"></i> Copiar Prompt
                                    </button>
                                </div>
                                <textarea name="ai_prompt_pages" x-ref="promptPages" rows="16" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight focus:ring-1 focus:ring-brandLight transition font-mono text-xs text-gray-600 leading-relaxed"><?php echo e($settings['ai_prompt_pages'] ?? $defaultPromptPages); ?></textarea>
                            </div>

                            <div x-data="{ copyText() { navigator.clipboard.writeText($refs.promptPosts.value); alert('¡Prompt de Blog copiado al portapapeles!'); } }">
                                <div class="flex justify-between items-center mb-2">
                                    <label class="block text-xs font-bold uppercase text-gray-500">Prompt para Entradas de Blog</label>
                                    <button type="button" @click="copyText()" class="inline-flex items-center gap-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold py-1.5 px-3 rounded-lg transition shadow-sm border border-gray-200">
                                        <i class="fa-regular fa-copy"></i> Copiar Prompt
                                    </button>
                                </div>
                                <textarea name="ai_prompt_posts" x-ref="promptPosts" rows="16" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight focus:ring-1 focus:ring-brandLight transition font-mono text-xs text-gray-600 leading-relaxed"><?php echo e($settings['ai_prompt_posts'] ?? $defaultPromptPosts); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- BOTÓN DE GUARDADO -->
                    <div class="mt-8 pt-6 border-t border-gray-100 flex justify-end">
                        <button type="submit" class="bg-brandDark hover:bg-brandLight text-white font-bold py-3 px-8 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-0.5 flex items-center gap-2">
                            <i class="fa-solid fa-save"></i> Guardar Configuraciones
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <!-- DATOS INICIALES DESDE BASE DE DATOS -->
    <script type="application/json" id="saved-theme-json"><?php echo $settings['tailwind_theme_json'] ?? 'null'; ?></script>
    <script type="application/json" id="saved-tailwind-script"><?php echo json_encode($settings['tailwind_config_script'] ?? ''); ?></script>
    <script type="application/json" id="saved-contact-json"><?php echo $settings['contact_directory_json'] ?? 'null'; ?></script>
    <script type="application/json" id="saved-turnstile-code"><?php echo json_encode($settings['turnstile_widget_code'] ?? ''); ?></script>
    <script type="application/json" id="saved-preview-menu"><?php echo json_encode($previewMenu ?? []); ?></script>

    <script>
    function settingsWorkspace() {
        const savedTheme = JSON.parse(document.getElementById('saved-theme-json').textContent || 'null');
        const savedScript = JSON.parse(document.getElementById('saved-tailwind-script').textContent || '""');
        const savedContact = JSON.parse(document.getElementById('saved-contact-json').textContent || 'null');
        const savedTurnstile = JSON.parse(document.getElementById('saved-turnstile-code').textContent || '""');
        const savedMenu = JSON.parse(document.getElementById('saved-preview-menu').textContent || '[]');

        const fallbackMenu = [
            { title: 'Inicio' },
            { title: 'Servicios' },
            { title: 'Soluciones' },
            { title: 'Blog' },
            { title: 'Contacto' }
        ];

        return {
            activeTab: <?php echo \Illuminate\Support\Js::from(session('active_tab', 'generales'))->toHtml() ?>,
            previewDevice: 'desktop',
            previewSection: 'all',
            _fontListenerBound: false,

            theme: Object.assign({
                brandDark: '#1A0B5E',
                brandLight: '#9484F7',
                brandGray: '#606060',
                brandBg: '#FBFBFE',
                font: 'Plus Jakarta Sans',
                heading_font: ''
            }, savedTheme || {}),

            // Layout de portada
            siteLayout: <?php echo \Illuminate\Support\Js::from($settings['site_layout'] ?? 'general')->toHtml() ?>,
            homeShowCustomHero: <?php echo \Illuminate\Support\Js::from(($settings['home_show_custom_hero'] ?? '0') === '1')->toHtml() ?>,
            layoutPresetNotice: '',

            // Identidad & Contacto reactivos
            siteName: <?php echo \Illuminate\Support\Js::from($settings['site_name'] ?? '')->toHtml() ?>,
            siteDescription: <?php echo \Illuminate\Support\Js::from($settings['site_description'] ?? '')->toHtml() ?>,

            // Asistente IA para Descripción Principal
            aiDescOpen: false,
            aiDescTone: 'seo',
            aiDescInstruction: '',
            isGeneratingDesc: false,
            previousDescription: null,
            aiDescError: '',

            contactEmail: <?php echo \Illuminate\Support\Js::from($settings['contact_email'] ?? '')->toHtml() ?>,
            whatsappNumber: <?php echo \Illuminate\Support\Js::from($settings['whatsapp_number'] ?? '')->toHtml() ?>,

            // Logos en vivo
            headerLogoPreview: <?php echo \Illuminate\Support\Js::from(!empty($settings['header_logo']) ? asset('storage/' . $settings['header_logo']) : '')->toHtml() ?>,
            footerLogoPreview: <?php echo \Illuminate\Support\Js::from(!empty($settings['footer_logo']) ? asset('storage/' . $settings['footer_logo']) : '')->toHtml() ?>,
            previewMenuItems: (Array.isArray(savedMenu) && savedMenu.length) ? savedMenu : fallbackMenu,

            // Diseño / IA
            giro: '',
            giroPersonalizado: '',
            isGenerating: false,
            theme: savedTheme || {
                brandDark: '#1A0B5E',
                brandLight: '#9484F7',
                brandGray: '#606060',
                brandBg: '#FBFBFE',
                font: 'Plus Jakarta Sans'
            },
            tailwindScript: savedScript,

            // Encabezado
            header: {
                variant: <?php echo \Illuminate\Support\Js::from($settings['header_variant'] ?? 'default')->toHtml() ?>,
                logo_size: <?php echo \Illuminate\Support\Js::from($settings['header_logo_size'] ?? 'h-10')->toHtml() ?>,
                logo_container: <?php echo \Illuminate\Support\Js::from($settings['header_logo_container'] ?? 'none')->toHtml() ?>,
                logo_scale: <?php echo \Illuminate\Support\Js::from($settings['header_logo_scale'] ?? 'scale-100')->toHtml() ?>,
                show_brand_text: <?php echo \Illuminate\Support\Js::from(($settings['header_show_brand_text'] ?? '0') === '1')->toHtml() ?>,
                logo_overflow: <?php echo \Illuminate\Support\Js::from(($settings['header_logo_overflow'] ?? '0') === '1')->toHtml() ?>,
                brand_title: <?php echo \Illuminate\Support\Js::from($settings['header_brand_title'] ?? '')->toHtml() ?>,
                brand_subtitle: <?php echo \Illuminate\Support\Js::from($settings['header_brand_subtitle'] ?? '')->toHtml() ?>,
                bg: <?php echo \Illuminate\Support\Js::from($settings['header_bg'] ?? 'glass')->toHtml() ?>,
                sticky: <?php echo \Illuminate\Support\Js::from(($settings['header_sticky'] ?? '1') === '1')->toHtml() ?>,
                topbar_enabled: <?php echo \Illuminate\Support\Js::from(($settings['header_topbar_enabled'] ?? '0') === '1')->toHtml() ?>,
                topbar_text: <?php echo \Illuminate\Support\Js::from($settings['header_topbar_text'] ?? '')->toHtml() ?>,
                show_cta: <?php echo \Illuminate\Support\Js::from(($settings['header_show_cta'] ?? '1') === '1')->toHtml() ?>,
                cta_text: <?php echo \Illuminate\Support\Js::from($settings['header_cta_text'] ?? 'Cotizar por WhatsApp')->toHtml() ?>,
                cta_url: <?php echo \Illuminate\Support\Js::from($settings['header_cta_url'] ?? '')->toHtml() ?>,
                cta_style: <?php echo \Illuminate\Support\Js::from($settings['header_cta_style'] ?? 'brand_dark')->toHtml() ?>,
                show_cart: <?php echo \Illuminate\Support\Js::from(($settings['header_show_cart'] ?? '0') === '1')->toHtml() ?>,
                search_mode: <?php echo \Illuminate\Support\Js::from($settings['header_search_mode'] ?? 'none')->toHtml() ?>,
                subbar_mode: <?php echo \Illuminate\Support\Js::from($settings['header_subbar_mode'] ?? 'none')->toHtml() ?>,
            },

            // Pie de Página
            footer: {
                variant: <?php echo \Illuminate\Support\Js::from($settings['footer_variant'] ?? 'default')->toHtml() ?>,
                bg: <?php echo \Illuminate\Support\Js::from($settings['footer_bg'] ?? 'dark')->toHtml() ?>,
                logo_size: <?php echo \Illuminate\Support\Js::from($settings['footer_logo_size'] ?? 'h-10')->toHtml() ?>,
                logo_container: <?php echo \Illuminate\Support\Js::from($settings['footer_logo_container'] ?? 'none')->toHtml() ?>,
                logo_scale: <?php echo \Illuminate\Support\Js::from($settings['footer_logo_scale'] ?? 'scale-100')->toHtml() ?>,
                show_brand_text: <?php echo \Illuminate\Support\Js::from(($settings['footer_show_brand_text'] ?? '0') === '1')->toHtml() ?>,
                brand_title: <?php echo \Illuminate\Support\Js::from($settings['footer_brand_title'] ?? '')->toHtml() ?>,
                brand_subtitle: <?php echo \Illuminate\Support\Js::from($settings['footer_brand_subtitle'] ?? '')->toHtml() ?>,
                show_socials: <?php echo \Illuminate\Support\Js::from(($settings['footer_show_socials'] ?? '1') === '1')->toHtml() ?>,
                show_contact: <?php echo \Illuminate\Support\Js::from(($settings['footer_show_contact'] ?? '1') === '1')->toHtml() ?>,
                description: <?php echo \Illuminate\Support\Js::from($settings['footer_description'] ?? '')->toHtml() ?>,
                copyright: <?php echo \Illuminate\Support\Js::from($settings['footer_copyright'] ?? '')->toHtml() ?>,
                show_recent_posts: <?php echo \Illuminate\Support\Js::from(($settings['footer_show_recent_posts'] ?? '0') === '1')->toHtml() ?>,
                show_product_categories: <?php echo \Illuminate\Support\Js::from(($settings['footer_show_product_categories'] ?? '0') === '1')->toHtml() ?>,
                show_cart_link: <?php echo \Illuminate\Support\Js::from(($settings['footer_show_cart_link'] ?? '0') === '1')->toHtml() ?>,
            },

            // Directorio de Contacto y Turnstile
            phones: (savedContact && savedContact.phones && savedContact.phones.length) ? savedContact.phones : [
                { label: 'Ventas / Principal', number: <?php echo \Illuminate\Support\Js::from($settings['whatsapp_number'] ?? '')->toHtml() ?>, is_whatsapp: true, is_call: true }
            ],
            socials: (savedContact && savedContact.socials && savedContact.socials.length) ? savedContact.socials : [
                { network: 'Facebook', url: '' },
                { network: 'Instagram', url: '' }
            ],
            turnstileCode: savedTurnstile,

            init() {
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

            switchTab(tab) {
                this.activeTab = tab;
                if (tab === 'diseno') this.previewSection = 'all';
                if (tab === 'encabezado') this.previewSection = 'header';
                if (tab === 'pie_pagina') this.previewSection = 'footer';
            },

            applyLayoutPreset() {
                if (this.siteLayout === 'store') {
                    this.header.show_cart = true;
                    this.header.search_mode = 'products';
                    this.header.subbar_mode = 'products';
                    this.footer.show_product_categories = true;
                    this.footer.show_cart_link = true;
                    this.layoutPresetNotice = 'Sugerencias de Tienda aplicadas en Encabezado y Pie de Página. Puedes ajustarlas en sus pestañas y pulsar Guardar.';
                } else if (this.siteLayout === 'blog') {
                    this.header.show_cart = false;
                    this.header.search_mode = 'blog';
                    this.header.subbar_mode = 'blog';
                    this.footer.show_recent_posts = true;
                    this.layoutPresetNotice = 'Sugerencias de Blog aplicadas en Encabezado y Pie de Página. Puedes ajustarlas en sus pestañas y pulsar Guardar.';
                } else {
                    this.header.show_cart = false;
                    this.header.search_mode = 'none';
                    this.header.subbar_mode = 'none';
                    this.footer.show_recent_posts = false;
                    this.footer.show_product_categories = false;
                    this.footer.show_cart_link = false;
                    this.layoutPresetNotice = 'Sugerencias de Sitio General aplicadas. Recuerda pulsar Guardar Configuraciones.';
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
                // Compatibilidad si llega solo un objeto de fuente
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
            

            

            previewImage(event, targetProp) {
                const file = event.target.files[0];
                if (file) {
                    this[targetProp] = URL.createObjectURL(file);
                }
            },

            logoPixelHeight(sizeClass) {
                const map = {
                    'h-9': 24,
                    'h-10': 28,
                    'h-12': 34,
                    'h-14': 38,
                    'h-16': 44,
                    'h-20': 52,
                    'h-24': 62,
                    'h-28': 72,
                };
                return map[sizeClass] || 28;
            },

            logoScaleFactor(scaleClass) {
                const map = {
                    'scale-100': 1,
                    'scale-110': 1.1,
                    'scale-125': 1.25,
                };
                return map[scaleClass] || 1;
            },

            logoWrapperStyle(section) {
                const cfg = section === 'footer' ? this.footer : this.header;
                const px = this.logoPixelHeight(cfg.logo_size);
                const isOverflow = section === 'header' && cfg.logo_overflow && cfg.variant !== 'centered';

                const styles = [
                    'display: inline-flex',
                    'align-items: center',
                    'justify-content: center',
                    'overflow: hidden',
                    'flex-shrink: 0',
                    'transition: all 0.2s ease',
                ];

                if (cfg.logo_container === 'circle_white') {
                    const box = px + 8;
                    styles.push(
                        `width: ${box}px`,
                        `height: ${box}px`,
                        'background-color: #FFFFFF',
                        'border-radius: 9999px',
                        'padding: 4px',
                        'box-shadow: 0 4px 10px rgba(0,0,0,0.12)',
                        'border: 1px solid rgba(0,0,0,0.06)'
                    );
                } else if (cfg.logo_container === 'rounded_white') {
                    styles.push(
                        'background-color: #FFFFFF',
                        'border-radius: 10px',
                        'padding: 4px 8px',
                        'box-shadow: 0 2px 6px rgba(0,0,0,0.10)',
                        'border: 1px solid rgba(0,0,0,0.06)'
                    );
                }

                if (isOverflow) {
                    const shift = cfg.logo_size === 'h-28' ? 16 : (cfg.logo_size === 'h-24' ? 13 : 10);
                    styles.push(
                        'position: relative',
                        'z-index: 30',
                        `transform: translateY(${shift}px)`
                    );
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
                    'object-fit: contain',
                    'transition: transform 0.2s ease',
                    `transform: scale(${scale})`,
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
                    default: // glass
                        return { bg: 'rgba(255,255,255,0.92)', text: this.theme.brandGray, heading: this.theme.brandDark, border: '#F3F4F6' };
                }
            },

            ctaButtonStyle() {
                if (this.header.cta_style === 'whatsapp') {
                    return 'background-color: #16A34A; color: #FFFFFF;';
                }
                if (this.header.cta_style === 'brand_light') {
                    return `background-color: ${this.theme.brandLight}; color: #FFFFFF;`;
                }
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
                    default: // dark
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
                if (!contextoNegocio) {
                    alert('Por favor selecciona un giro de la lista o escribe la descripción de tu negocio.');
                    return;
                }

                this.isGenerating = true;

                try {
                    const res = await fetch('<?php echo e(route('admin.settings.generate-theme')); ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ contexto: contextoNegocio })
                    });

                    const json = await res.json();

                    if (res.ok && json.status === 'success') {
                        this.theme.brandDark = json.data.brandDark;
                        this.theme.brandLight = json.data.brandLight;
                        this.theme.brandGray = json.data.brandGray;
                        this.theme.brandBg = json.data.brandBg;
                        this.theme.font = json.data.font;         
                        this.theme.heading_font = json.data.heading_font || '';

                        this.buildTailwindScript();
                        window.dispatchEvent(new CustomEvent('cms-font-sync', { detail: { role: 'body', family: this.theme.font } }));
                        window.dispatchEvent(new CustomEvent('cms-font-sync', { detail: { role: 'heading', family: this.theme.heading_font } }));

                
                        this.loadPreviewFont();
                        window.dispatchEvent(new CustomEvent('cms-font-sync', { detail: this.theme.font }));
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
                    const res = await fetch('<?php echo e(route('admin.settings.generate-description')); ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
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
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/settings/index.blade.php ENDPATH**/ ?>