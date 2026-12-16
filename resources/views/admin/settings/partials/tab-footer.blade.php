<div class="space-y-6">
    <div class="border-b border-gray-200 pb-4">
        <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
            <i class="fa-solid fa-shoe-prints text-indigo-600"></i> Configuración del Pie de Página (Footer)
        </h3>
        <p class="text-xs text-gray-500 mt-1">Define el acomodo, paleta de fondo, texto descriptivo y bloques visibles en el cierre de tu sitio.</p>
    </div>

    <!-- Variante de Footer (Tarjetas) -->
    <div>
        <label class="block text-xs font-bold uppercase text-gray-600 mb-2">Variante de Estructura</label>
        <input type="hidden" name="footer_variant" :value="footer.variant">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <button type="button" @click="footer.variant = 'default'"
                    :class="footer.variant === 'default' ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-gray-200 bg-gray-50 hover:bg-white'"
                    class="p-3.5 rounded-2xl border text-left transition">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-black text-gray-800">Clásico 4 Col.</span>
                    <i class="fa-solid fa-circle-check text-indigo-600 text-xs" x-show="footer.variant === 'default'"></i>
                </div>
                <p class="text-[11px] text-gray-500 leading-snug">Logo + Descripción + Menú + Contacto/Redes.</p>
            </button>

            <button type="button" @click="footer.variant = 'compact'"
                    :class="footer.variant === 'compact' ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-gray-200 bg-gray-50 hover:bg-white'"
                    class="p-3.5 rounded-2xl border text-left transition">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-black text-gray-800">Compacto</span>
                    <i class="fa-solid fa-circle-check text-indigo-600 text-xs" x-show="footer.variant === 'compact'"></i>
                </div>
                <p class="text-[11px] text-gray-500 leading-snug">Una fila limpia con logo, enlaces y redes.</p>
            </button>

            <button type="button" @click="footer.variant = 'centered'"
                    :class="footer.variant === 'centered' ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-gray-200 bg-gray-50 hover:bg-white'"
                    class="p-3.5 rounded-2xl border text-left transition">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-black text-gray-800">Centrado</span>
                    <i class="fa-solid fa-circle-check text-indigo-600 text-xs" x-show="footer.variant === 'centered'"></i>
                </div>
                <p class="text-[11px] text-gray-500 leading-snug">Logo centrado + descripción + enlaces + redes.</p>
            </button>
        </div>
    </div>

    <!-- Fondo y Tamaño de Logo del Footer -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200">
            <label class="block text-xs font-bold uppercase text-gray-600 mb-2">Color de Fondo del Footer</label>
            <select name="footer_bg" x-model="footer.bg" class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                <option value="dark">Oscuro Clásico (bg-gray-900)</option>
                <option value="brand_dark">Color Principal (bg-brandDark)</option>
                <option value="brand_light">Color de Acento (bg-brandLight)</option>
                <option value="brand_bg">Fondo Base del Tema (bg-brandBg)</option>
                <option value="white">Blanco Limpio (bg-white)</option>
            </select>
        </div>

        <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200">
            <label class="block text-xs font-bold uppercase text-gray-600 mb-2">Tamaño del Logo en Footer</label>
            <select name="footer_logo_size" x-model="footer.logo_size" class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                <option value="h-9">Compacto (36px)</option>
                <option value="h-10">Estándar (40px)</option>
                <option value="h-12">Mediano (48px)</option>
                <option value="h-16">Grande (64px)</option>
            </select>
        </div>
    </div>

    <!-- Switches de visibilidad -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-2xl border border-gray-200">
            <div>
                <h4 class="text-xs font-bold uppercase text-gray-800">Mostrar Redes Sociales</h4>
                <p class="text-[11px] text-gray-500">Lee tu pestaña de Contacto.</p>
            </div>
            <label class="inline-flex items-center cursor-pointer">
                <input type="hidden" name="footer_show_socials" value="0">
                <input type="checkbox" name="footer_show_socials" value="1" x-model="footer.show_socials" class="sr-only peer">
                <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
            </label>
        </div>

        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-2xl border border-gray-200">
            <div>
                <h4 class="text-xs font-bold uppercase text-gray-800">Mostrar Datos de Contacto</h4>
                <p class="text-[11px] text-gray-500">WhatsApp y correo visible.</p>
            </div>
            <label class="inline-flex items-center cursor-pointer">
                <input type="hidden" name="footer_show_contact" value="0">
                <input type="checkbox" name="footer_show_contact" value="1" x-model="footer.show_contact" class="sr-only peer">
                <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
            </label>
        </div>
    </div>

    <!-- Textos Personalizados -->
    <div class="space-y-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-600 mb-1.5">Descripción Personalizada del Footer (Opcional)</label>
            <textarea name="footer_description" x-model="footer.description" rows="2"
                      placeholder="Si lo dejas vacío, se usará automáticamente la Descripción Principal del Sitio."
                      class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 text-xs"></textarea>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase text-gray-600 mb-1.5">Texto de Copyright (Opcional)</label>
            <input type="text" name="footer_copyright" x-model="footer.copyright"
                   placeholder="Ej. © 2026 Tu Empresa S.A. de C.V. Todos los derechos reservados."
                   class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 text-xs">
        </div>
    </div>
</div>