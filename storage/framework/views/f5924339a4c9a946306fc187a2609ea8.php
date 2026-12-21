<div class="space-y-6">
    <div class="border-b border-gray-200 pb-4">
        <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
            <i class="fa-solid fa-window-maximize text-indigo-600"></i> Configuración del Encabezado (Header)
        </h3>
        <p class="text-xs text-gray-500 mt-1">Personaliza la estructura, estilo visual, barra superior y botón de acción principal de tu encabezado.</p>
    </div>

    <!-- Variante de Encabezado (Tarjetas seleccionables) -->
    <div>
        <label class="block text-xs font-bold uppercase text-gray-600 mb-2">Variante de Estructura</label>
        <input type="hidden" name="header_variant" :value="header.variant">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <button type="button" @click="header.variant = 'default'"
                    :class="header.variant === 'default' ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-gray-200 bg-gray-50 hover:bg-white'"
                    class="p-3.5 rounded-2xl border text-left transition">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-black text-gray-800">Estándar</span>
                    <i class="fa-solid fa-circle-check text-indigo-600 text-xs" x-show="header.variant === 'default'"></i>
                </div>
                <p class="text-[11px] text-gray-500 leading-snug">Logo izquierda + Menú horizontal + CTA derecha.</p>
            </button>

            <button type="button" @click="header.variant = 'tall'"
                    :class="header.variant === 'tall' ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-gray-200 bg-gray-50 hover:bg-white'"
                    class="p-3.5 rounded-2xl border text-left transition">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-black text-gray-800">Barra Alta</span>
                    <i class="fa-solid fa-circle-check text-indigo-600 text-xs" x-show="header.variant === 'tall'"></i>
                </div>
                <p class="text-[11px] text-gray-500 leading-snug">Mayor altura. Ideal para logos cuadrados o altos.</p>
            </button>

            <button type="button" @click="header.variant = 'centered'"
                    :class="header.variant === 'centered' ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-gray-200 bg-gray-50 hover:bg-white'"
                    class="p-3.5 rounded-2xl border text-left transition">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-black text-gray-800">Centrado</span>
                    <i class="fa-solid fa-circle-check text-indigo-600 text-xs" x-show="header.variant === 'centered'"></i>
                </div>
                <p class="text-[11px] text-gray-500 leading-snug">Logo protagonizando arriba + Menú debajo.</p>
            </button>
        </div>
    </div>

    <!-- Estilo de Fondo y Tamaño de Logo -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200">
            <label class="block text-xs font-bold uppercase text-gray-600 mb-2">Fondo del Header</label>
            <select name="header_bg" x-model="header.bg" class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                <option value="glass">Blanco Translúcido (Glass Blur)</option>
                <option value="white">Blanco Sólido</option>
                <option value="brand_dark">Color Principal Oscuro (brandDark)</option>
                <option value="brand_bg">Fondo Base del Tema (brandBg)</option>
            </select>
        </div>

        <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200">
            <label class="block text-xs font-bold uppercase text-gray-600 mb-2">Tamaño del Logo</label>
            <select name="header_logo_size" x-model="header.logo_size" class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                <option value="h-10">Estándar (40px — logos horizontales)</option>
                <option value="h-14">Mediano (56px — logos cuadrados)</option>
                <option value="h-20">Grande (80px — emblemas detallados)</option>
                <option value="h-24">Extra Grande (96px — sellos y escudos)</option>
                <option value="h-28">Emblema (112px — ideal con Sello Sobresaliente)</option>
            </select>
        </div>
    </div>

    <!-- Adaptación para Logos Cuadrados, Circulares o Sellos -->
    <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-4">
        <div>
            <h4 class="text-xs font-bold uppercase text-gray-800 flex items-center gap-2">
                <i class="fa-solid fa-certificate text-indigo-600"></i> Adaptación para Logos Cuadrados / Circulares
            </h4>
            <p class="text-[11px] text-gray-500 mt-0.5">Mejora la presencia y legibilidad de sellos, escudos o imágenes con fondo blanco.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Estilo de Contenedor</label>
                <select name="header_logo_container" x-model="header.logo_container" class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                    <option value="none">Sin contenedor (transparente)</option>
                    <option value="circle_white">Medallón circular blanco</option>
                    <option value="rounded_white">Tarjeta redondeada blanca</option>
                    <option value="invert_white">Invertir a blanco (PNG/SVG sin fondo)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Compensar Margen / Zoom</label>
                <select name="header_logo_scale" x-model="header.logo_scale" class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                    <option value="scale-100">Normal (100%)</option>
                    <option value="scale-110">Zoom +10% (margen leve)</option>
                    <option value="scale-125">Zoom +25% (mucho margen blanco)</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-gray-200">
            <div class="flex items-center justify-between p-3 bg-white rounded-xl border border-gray-200">
                <div class="pr-2">
                    <h5 class="text-xs font-bold uppercase text-gray-800">Nombre junto al logo</h5>
                    <p class="text-[11px] text-gray-500">Convierte sellos 1:1 en marca horizontal.</p>
                </div>
                <label class="inline-flex items-center cursor-pointer shrink-0">
                    <input type="hidden" name="header_show_brand_text" value="0">
                    <input type="checkbox" name="header_show_brand_text" value="1" x-model="header.show_brand_text" class="sr-only peer">
                    <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                </label>
            </div>

            <div class="flex items-center justify-between p-3 bg-white rounded-xl border border-gray-200">
                <div class="pr-2">
                    <h5 class="text-xs font-bold uppercase text-gray-800">Sello sobresaliente</h5>
                    <p class="text-[11px] text-gray-500">El logo baja del borde sin agrandar la barra.</p>
                </div>
                <label class="inline-flex items-center cursor-pointer shrink-0">
                    <input type="hidden" name="header_logo_overflow" value="0">
                    <input type="checkbox" name="header_logo_overflow" value="1" x-model="header.logo_overflow" class="sr-only peer">
                    <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                </label>
            </div>
        </div>

        <div x-show="header.show_brand_text" x-transition class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-gray-200">
            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Título Corto (Opcional)</label>
                <input type="text" name="header_brand_title" x-model="header.brand_title"
                       placeholder="Ej. TEVC (vacío usa el Nombre del Sitio)"
                       class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Subtítulo / Giro (Opcional)</label>
                <input type="text" name="header_brand_subtitle" x-model="header.brand_subtitle"
                       placeholder="Ej. Traslados Especiales"
                       class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs">
            </div>
        </div>
    </div>

    <!-- Comportamiento Sticky -->
    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-2xl border border-gray-200">
        <div>
            <h4 class="text-xs font-bold uppercase text-gray-800">Encabezado Fijo (Sticky / Fixed)</h4>
            <p class="text-[11px] text-gray-500">Mantiene el menú siempre visible mientras el usuario hace scroll.</p>
        </div>
        <label class="inline-flex items-center cursor-pointer">
            <input type="hidden" name="header_sticky" value="0">
            <input type="checkbox" name="header_sticky" value="1" x-model="header.sticky" class="sr-only peer">
            <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
        </label>
    </div>

    <!-- Barra Superior de Anuncios (Top Bar) -->
    <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h4 class="text-xs font-bold uppercase text-gray-800">Barra Superior de Anuncios (Top Bar)</h4>
                <p class="text-[11px] text-gray-500">Franja delgada encima del menú para promociones, horarios o teléfono.</p>
            </div>
            <label class="inline-flex items-center cursor-pointer">
                <input type="hidden" name="header_topbar_enabled" value="0">
                <input type="checkbox" name="header_topbar_enabled" value="1" x-model="header.topbar_enabled" class="sr-only peer">
                <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
            </label>
        </div>

        <div x-show="header.topbar_enabled" x-transition>
            <input type="text" name="header_topbar_text" x-model="header.topbar_text"
                   placeholder="Ej. Envíos gratis en todo México · Atención Lunes a Sábado 9am - 7pm"
                   class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 text-xs">
        </div>
    </div>

    <!-- Botón de Acción Principal (CTA) -->
    <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h4 class="text-xs font-bold uppercase text-gray-800">Botón CTA en Encabezado</h4>
                <p class="text-[11px] text-gray-500">Botón destacado a la derecha del menú (por defecto abre WhatsApp).</p>
            </div>
            <label class="inline-flex items-center cursor-pointer">
                <input type="hidden" name="header_show_cta" value="0">
                <input type="checkbox" name="header_show_cta" value="1" x-model="header.show_cta" class="sr-only peer">
                <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
            </label>
        </div>

        <div x-show="header.show_cta" x-transition class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-gray-200">
            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Texto del Botón</label>
                <input type="text" name="header_cta_text" x-model="header.cta_text"
                       placeholder="Cotizar por WhatsApp"
                       class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Color del Botón</label>
                <select name="header_cta_style" x-model="header.cta_style" class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                    <option value="brand_dark">Principal (brandDark)</option>
                    <option value="brand_light">Acento (brandLight)</option>
                    <option value="whatsapp">Verde WhatsApp</option>
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">URL Personalizada (Opcional)</label>
                <input type="text" name="header_cta_url" x-model="header.cta_url"
                       placeholder="Déjalo vacío para abrir el WhatsApp principal automáticamente (o escribe /#contacto)"
                       class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs font-mono">
            </div>
        </div>
    </div>

    <!-- Módulos Independientes de Tienda y Blog en Encabezado -->
    <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-4">
        <div>
            <h4 class="text-xs font-bold uppercase text-gray-800 flex items-center gap-2">
                <i class="fa-solid fa-layer-group text-indigo-600"></i> Módulos de Tienda y Blog en Encabezado
            </h4>
            <p class="text-[11px] text-gray-500 mt-0.5">Activa herramientas de catálogo o blog en el header sin importar el layout del sitio.</p>
        </div>

        <div class="flex items-center justify-between p-3 bg-white rounded-xl border border-gray-200">
            <div class="pr-2">
                <h5 class="text-xs font-bold uppercase text-gray-800">Ícono de Carrito con Contador</h5>
                <p class="text-[11px] text-gray-500">Muestra el botón del carrito en la barra superior para abrir el drawer de pedido.</p>
            </div>
            <label class="inline-flex items-center cursor-pointer shrink-0">
                <input type="hidden" name="header_show_cart" value="0">
                <input type="checkbox" name="header_show_cart" value="1" x-model="header.show_cart" class="sr-only peer">
                <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
            </label>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Buscador Rápido</label>
                <select name="header_search_mode" x-model="header.search_mode" class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                    <option value="none">Oculto</option>
                    <option value="products">Buscar en Catálogo (/catalogo)</option>
                    <option value="blog">Buscar en Blog (/blog)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Sub-barra de Categorías</label>
                <select name="header_subbar_mode" x-model="header.subbar_mode" class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                    <option value="none">Oculta</option>
                    <option value="products">Categorías del Catálogo</option>
                    <option value="blog">Categorías del Blog</option>
                </select>
            </div>
        </div>
    </div>
    
</div><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/settings/partials/tab-header.blade.php ENDPATH**/ ?>