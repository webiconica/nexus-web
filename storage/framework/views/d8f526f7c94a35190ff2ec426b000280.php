<div class="space-y-6">
    <div class="border-b border-gray-200 pb-4">
        <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
            <i class="fa-solid fa-palette text-indigo-600"></i> Sistema de Diseño (Tailwind Config & Fuentes)
        </h3>
        <p class="text-xs text-gray-500 mt-1">Configura manualmente tu paleta y tipografía o genera una propuesta automática con el Botón Mágico.</p>
    </div>


    <!-- Tipo de Sitio / Layout de Portada -->
    <div class="p-5 bg-gray-50 rounded-2xl border border-gray-200 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-xs font-black uppercase text-indigo-950 flex items-center gap-2">
                    <i class="fa-solid fa-table-columns text-indigo-600"></i> Tipo de Sitio (Layout de Portada)
                </h4>
                <p class="text-[11px] text-gray-500 mt-0.5">Define la estructura de la portada (/). El encabezado y pie de página siguen siendo 100% ajustables por separado.</p>
            </div>
        </div>

        <input type="hidden" name="site_layout" :value="siteLayout">

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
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
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-gray-200">
            <label x-show="siteLayout !== 'general'" style="display: none;" class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 cursor-pointer">
                <input type="hidden" name="home_show_custom_hero" value="0">
                <input type="checkbox" name="home_show_custom_hero" value="1" x-model="homeShowCustomHero" class="rounded text-indigo-600">
                <span>Mostrar contenido de la página «inicio» como banner superior</span>
            </label>

            <button type="button" @click="applyLayoutPreset()"
                    class="ml-auto px-3.5 py-2 rounded-xl bg-white hover:bg-indigo-50 border border-indigo-200 text-indigo-700 text-[11px] font-bold transition shadow-xs">
                <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Aplicar sugerencias en Header y Footer
            </button>
        </div>

        <p x-show="layoutPresetNotice" x-transition style="display: none;"
           class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2"
           x-text="layoutPresetNotice"></p>
    </div>
    

    <!-- Botón Mágico por Giro de Negocio -->
    <div class="p-5 bg-gray-50 rounded-2xl border border-gray-200 space-y-3">
        <label class="block text-[11px] font-bold uppercase text-indigo-950">
            <i class="fa-solid fa-wand-magic-sparkles text-indigo-600 mr-1"></i> Generador de Paleta con IA
        </label>

        <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
            <div class="flex-1">
                <select x-model="giro" class="w-full px-4 py-2.5 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 font-semibold text-xs transition-colors">
                    <option value="">-- Elige un Giro de Negocio --</option>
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
                <span x-show="!isGenerating" class="flex items-center gap-1.5"><i class="fa-solid fa-wand-magic-sparkles"></i> Botón Mágico IA</span>
                <span x-show="isGenerating" style="display: none;" class="flex items-center gap-1.5"><i class="fa-solid fa-spinner fa-spin"></i> Generando...</span>
            </button>
        </div>

        <!-- Campo Condicional de Texto Libre -->
        <div x-show="giro === 'otro'"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             style="display: none;"
             class="p-3.5 bg-indigo-50/60 rounded-2xl border border-indigo-100">
            <label class="block text-[11px] font-bold uppercase text-indigo-950 mb-1.5">
                <i class="fa-solid fa-robot mr-1 text-indigo-600"></i> Describe tu negocio y colores para la IA
            </label>
            <textarea x-model="giroPersonalizado"
                      rows="2"
                      placeholder="Ej. Restaurante de sushi con colores vibrantes, fondo negro, acentos en morado y naranja..."
                      class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 text-xs"></textarea>
        </div>
    </div>

    <!-- Selectores Manuales de Color -->
    <div class="grid grid-cols-2 gap-4">
        <div class="bg-gray-50 p-3.5 rounded-2xl border border-gray-200">
            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1.5">brandDark (Principal)</label>
            <div class="flex items-center gap-2">
                <input type="color" x-model="theme.brandDark" @input="buildTailwindScript()" class="h-9 w-11 rounded-lg cursor-pointer border-0 p-0 bg-transparent">
                <input type="text" x-model="theme.brandDark" @input="buildTailwindScript()" class="w-full text-xs font-mono bg-white border-gray-200 rounded-lg py-2 px-2.5">
            </div>
        </div>

        <div class="bg-gray-50 p-3.5 rounded-2xl border border-gray-200">
            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1.5">brandLight (Acento)</label>
            <div class="flex items-center gap-2">
                <input type="color" x-model="theme.brandLight" @input="buildTailwindScript()" class="h-9 w-11 rounded-lg cursor-pointer border-0 p-0 bg-transparent">
                <input type="text" x-model="theme.brandLight" @input="buildTailwindScript()" class="w-full text-xs font-mono bg-white border-gray-200 rounded-lg py-2 px-2.5">
            </div>
        </div>

        <div class="bg-gray-50 p-3.5 rounded-2xl border border-gray-200">
            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1.5">brandGray (Texto Sec.)</label>
            <div class="flex items-center gap-2">
                <input type="color" x-model="theme.brandGray" @input="buildTailwindScript()" class="h-9 w-11 rounded-lg cursor-pointer border-0 p-0 bg-transparent">
                <input type="text" x-model="theme.brandGray" @input="buildTailwindScript()" class="w-full text-xs font-mono bg-white border-gray-200 rounded-lg py-2 px-2.5">
            </div>
        </div>

        <div class="bg-gray-50 p-3.5 rounded-2xl border border-gray-200">
            <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1.5">brandBg (Fondo Base)</label>
            <div class="flex items-center gap-2">
                <input type="color" x-model="theme.brandBg" @input="buildTailwindScript()" class="h-9 w-11 rounded-lg cursor-pointer border-0 p-0 bg-transparent">
                <input type="text" x-model="theme.brandBg" @input="buildTailwindScript()" class="w-full text-xs font-mono bg-white border-gray-200 rounded-lg py-2 px-2.5">
            </div>
        </div>
    </div>

    <!-- Tipografía Principal -->
    <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200">
        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1.5">Tipografía Principal (Google Fonts)</label>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 col-span-full">
    <div class="bg-white p-3 rounded-2xl border border-gray-200">
        <?php echo $__env->make('admin.settings.partials.google-font-picker', [
            'role'  => 'body',
            'label' => 'Tipografía de Contenido / Párrafos',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="bg-white p-3 rounded-2xl border border-gray-200">
        <?php echo $__env->make('admin.settings.partials.google-font-picker', [
            'role'       => 'heading',
            'label'      => 'Tipografía de Encabezados (H1–H6)',
            'allowEmpty' => true,
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
</div>
    </div>

    <!-- Código Tailwind Config (Colapsable / Editable) -->
    <div class="space-y-2">
        <div class="flex justify-between items-center">
            <label class="block text-xs font-bold uppercase text-gray-600">
                Código <code>tailwind.config</code> (Editable)
            </label>
            <button type="button" @click="buildTailwindScript()" class="text-[11px] text-indigo-600 hover:underline font-bold">
                <i class="fa-solid fa-rotate mr-1"></i> Regenerar desde controles
            </button>
        </div>
        <textarea name="tailwind_config_script" x-model="tailwindScript" rows="10"
                  class="w-full font-mono text-xs bg-slate-950 text-emerald-400 p-4 rounded-2xl border border-slate-800 focus:outline-none focus:border-indigo-500"></textarea>
        <input type="hidden" name="tailwind_theme_json" :value="JSON.stringify(theme)">
    </div>
</div><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/settings/partials/tab-design.blade.php ENDPATH**/ ?>