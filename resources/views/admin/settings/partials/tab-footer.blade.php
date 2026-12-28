@php
    $hasCatalogModule = $hasCatalogModule ?? (class_exists(\App\Services\ModuleManager::class)
        ? \App\Services\ModuleManager::isEnabled('catalog')
        : true);
    $hasBlogModule = $hasBlogModule ?? (class_exists(\App\Services\ModuleManager::class)
        ? \App\Services\ModuleManager::isEnabled('blog')
        : true);
@endphp

<div class="space-y-6">
    <div class="border-b border-gray-200 pb-4">
        <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
            <i class="fa-solid fa-shoe-prints text-indigo-600"></i> Configuración del Pie de Página (Footer)
        </h3>
        <p class="text-xs text-gray-500 mt-1">
            Define el acomodo, paleta de fondo, texto descriptivo y bloques visibles en el cierre de tu sitio.
        </p>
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
                <option value="h-20">Extra Grande (80px — sellos y escudos)</option>
                <option value="h-24">Emblema (96px — alta presencia)</option>
            </select>
        </div>
    </div>

    <!-- Adaptación para Logos Cuadrados, Circulares o Sellos -->
    <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-4">
        <div>
            <h4 class="text-xs font-bold uppercase text-gray-800 flex items-center gap-2">
                <i class="fa-solid fa-certificate text-indigo-600"></i> Adaptación para Logos Cuadrados / Circulares
            </h4>
            <p class="text-[11px] text-gray-500 mt-0.5">Evita que un sello oscuro o con fondo blanco se pierda sobre fondos oscuros.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Estilo de Contenedor</label>
                <select name="footer_logo_container" x-model="footer.logo_container" class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                    <option value="none">Sin contenedor (transparente)</option>
                    <option value="circle_white">Medallón circular blanco</option>
                    <option value="rounded_white">Tarjeta redondeada blanca</option>
                    <option value="invert_white">Invertir a blanco (PNG/SVG sin fondo)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Compensar Margen / Zoom</label>
                <select name="footer_logo_scale" x-model="footer.logo_scale" class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs font-semibold">
                    <option value="scale-100">Normal (100%)</option>
                    <option value="scale-110">Zoom +10% (margen leve)</option>
                    <option value="scale-125">Zoom +25% (mucho margen blanco)</option>
                </select>
            </div>
        </div>

        <div class="flex items-center justify-between gap-3 p-3 bg-white rounded-xl border border-gray-200">
            <div class="min-w-0">
                <h5 class="text-xs font-bold uppercase text-gray-800">Mostrar nombre junto al logo</h5>
                <p class="text-[11px] text-gray-500">Muestra título y subtítulo legibles a un lado del sello.</p>
            </div>
            <label class="inline-flex items-center cursor-pointer shrink-0">
                <input type="hidden" name="footer_show_brand_text" value="0">
                <input type="checkbox" name="footer_show_brand_text" value="1" x-model="footer.show_brand_text" class="sr-only peer">
                <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
            </label>
        </div>

        <div x-show="footer.show_brand_text" x-cloak x-transition class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-gray-200">
            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Título Corto (Opcional)</label>
                <input type="text" name="footer_brand_title" x-model="footer.brand_title"
                       placeholder="Ej. TEVC (vacío usa el Nombre del Sitio)"
                       class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Subtítulo / Giro (Opcional)</label>
                <input type="text" name="footer_brand_subtitle" x-model="footer.brand_subtitle"
                       placeholder="Ej. Traslados Especiales"
                       class="w-full px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs">
            </div>
        </div>
    </div>

    <!-- Switches de visibilidad -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="flex items-center justify-between gap-3 p-4 bg-gray-50 rounded-2xl border border-gray-200">
            <div class="min-w-0">
                <h4 class="text-xs font-bold uppercase text-gray-800">Mostrar Redes Sociales</h4>
                <p class="text-[11px] text-gray-500">Lee tu pestaña de Contacto.</p>
            </div>
            <label class="inline-flex items-center cursor-pointer shrink-0">
                <input type="hidden" name="footer_show_socials" value="0">
                <input type="checkbox" name="footer_show_socials" value="1" x-model="footer.show_socials" class="sr-only peer">
                <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
            </label>
        </div>

        <div class="flex items-center justify-between gap-3 p-4 bg-gray-50 rounded-2xl border border-gray-200">
            <div class="min-w-0">
                <h4 class="text-xs font-bold uppercase text-gray-800">Mostrar Datos de Contacto</h4>
                <p class="text-[11px] text-gray-500">WhatsApp y correo visible.</p>
            </div>
            <label class="inline-flex items-center cursor-pointer shrink-0">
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

    <!-- Contenido Dinámico en Pie de Página (Adaptado a módulos instalados) -->
    @if($hasCatalogModule || $hasBlogModule)
        <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-3">
            <div>
                <h4 class="text-xs font-bold uppercase text-gray-800 flex items-center gap-2">
                    <i class="fa-solid fa-layer-group text-indigo-600"></i> Contenido Dinámico en Pie de Página
                </h4>
                <p class="text-[11px] text-gray-500 mt-0.5">
                    Agrega bloques automáticos de tus módulos activos en cualquier variante del pie de página.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-2.5">
                @if($hasBlogModule)
                    <div class="flex items-center justify-between gap-3 p-3 bg-white rounded-xl border border-gray-200">
                        <div class="min-w-0">
                            <h5 class="text-xs font-bold uppercase text-gray-800">Últimas Entradas del Blog</h5>
                            <p class="text-[11px] text-gray-500">Muestra los 3 artículos publicados más recientes.</p>
                        </div>
                        <label class="inline-flex items-center cursor-pointer shrink-0">
                            <input type="hidden" name="footer_show_recent_posts" value="0">
                            <input type="checkbox" name="footer_show_recent_posts" value="1" x-model="footer.show_recent_posts" class="sr-only peer">
                            <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>
                @else
                    <input type="hidden" name="footer_show_recent_posts" value="{{ $settings['footer_show_recent_posts'] ?? '0' }}">
                @endif

                @if($hasCatalogModule)
                    <div class="flex items-center justify-between gap-3 p-3 bg-white rounded-xl border border-gray-200">
                        <div class="min-w-0">
                            <h5 class="text-xs font-bold uppercase text-gray-800">Categorías del Catálogo</h5>
                            <p class="text-[11px] text-gray-500">Enlaza a tus categorías activas de productos y a «Ver todo el catálogo».</p>
                        </div>
                        <label class="inline-flex items-center cursor-pointer shrink-0">
                            <input type="hidden" name="footer_show_product_categories" value="0">
                            <input type="checkbox" name="footer_show_product_categories" value="1" x-model="footer.show_product_categories" class="sr-only peer">
                            <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>

                    <div class="flex items-center justify-between gap-3 p-3 bg-white rounded-xl border border-gray-200">
                        <div class="min-w-0">
                            <h5 class="text-xs font-bold uppercase text-gray-800">Botón de Acceso al Carrito</h5>
                            <p class="text-[11px] text-gray-500">Permite abrir el resumen del pedido/cotización directo desde el pie de página.</p>
                        </div>
                        <label class="inline-flex items-center cursor-pointer shrink-0">
                            <input type="hidden" name="footer_show_cart_link" value="0">
                            <input type="checkbox" name="footer_show_cart_link" value="1" x-model="footer.show_cart_link" class="sr-only peer">
                            <div class="relative w-11 h-6 bg-gray-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>
                @else
                    <input type="hidden" name="footer_show_product_categories" value="{{ $settings['footer_show_product_categories'] ?? '0' }}">
                    <input type="hidden" name="footer_show_cart_link" value="{{ $settings['footer_show_cart_link'] ?? '0' }}">
                @endif
            </div>
        </div>
    @else
        {{-- Preserva valores previos si tanto Catálogo como Blog están ocultos --}}
        <input type="hidden" name="footer_show_recent_posts" value="{{ $settings['footer_show_recent_posts'] ?? '0' }}">
        <input type="hidden" name="footer_show_product_categories" value="{{ $settings['footer_show_product_categories'] ?? '0' }}">
        <input type="hidden" name="footer_show_cart_link" value="{{ $settings['footer_show_cart_link'] ?? '0' }}">
    @endif
</div>