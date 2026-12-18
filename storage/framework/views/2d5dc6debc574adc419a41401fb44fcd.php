<div class="space-y-8">
    <div class="border-b border-gray-200 pb-4">
        <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
            <i class="fa-solid fa-address-book text-indigo-600"></i> Directorio Dinámico de Contacto y Redes
        </h3>
        <p class="text-xs text-gray-500 mt-1">Centraliza tus correos, teléfonos, WhatsApps y redes sociales. Alimentan automáticamente el Header, Footer, CRM y módulos generados con IA.</p>
    </div>

    <!-- Contacto Principal (Leads y CRM) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gray-50 p-6 rounded-3xl border border-gray-200">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-600 mb-2">
                <i class="fa-solid fa-envelope mr-1 text-indigo-500"></i> Correo de Destino para Formularios
            </label>
            <input type="email" name="contact_email" x-model="contactEmail"
                   placeholder="Ej. ventas@tuempresa.com"
                   class="w-full px-4 py-3 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 text-sm">
            <p class="text-[11px] text-gray-400 mt-1">Todos los leads capturados se enviarán automáticamente a este correo.</p>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase text-gray-600 mb-2">
                <i class="fa-brands fa-whatsapp mr-1 text-emerald-500"></i> WhatsApp Principal del CRM (Botón flotante y Leads)
            </label>
            <input type="text" name="whatsapp_number" id="main_whatsapp_number" x-model="whatsappNumber"
                   placeholder="Ej. 5215512345678"
                   class="w-full px-4 py-3 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 text-sm font-mono">
            <p class="text-[11px] text-gray-400 mt-1">Solo números con código de país, sin espacios ni símbolo +. Se sincroniza con el primer WhatsApp del directorio.</p>
        </div>
    </div>

    <!-- JSON Unificado para el Backend y la IA -->
    <input type="hidden" name="contact_directory_json" :value="JSON.stringify({ phones: phones, socials: socials })">

    <!-- Lista dinámica de Teléfonos y WhatsApp -->
    <div class="bg-gray-50 p-6 rounded-3xl border border-gray-200 space-y-4">
        <div class="flex justify-between items-center">
            <div>
                <label class="text-xs font-bold uppercase text-gray-700 block">Teléfonos y Números de WhatsApp</label>
                <p class="text-[11px] text-gray-500">Agrega sucursales, líneas de ventas o atención a clientes.</p>
            </div>
            <button type="button" @click="addPhone()" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-plus"></i> Agregar Número
            </button>
        </div>

        <template x-for="(item, index) in phones" :key="index">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center bg-white p-3.5 rounded-2xl border border-gray-200 shadow-sm">
                <div class="md:col-span-3">
                    <input type="text" x-model="item.label" placeholder="Etiqueta (ej. Ventas, Matriz)"
                           class="w-full text-xs rounded-xl border-gray-300 py-2 px-3">
                </div>
                <div class="md:col-span-4">
                    <input type="text" x-model="item.number" @input="syncMainWhatsapp()" placeholder="Número (ej. +52 55 3979 6157)"
                           class="w-full text-xs font-mono rounded-xl border-gray-300 py-2 px-3">
                </div>
                <div class="md:col-span-4 flex items-center gap-4 px-2">
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 cursor-pointer">
                        <input type="checkbox" x-model="item.is_whatsapp" @change="syncMainWhatsapp()" class="rounded text-green-600 focus:ring-green-500">
                        <i class="fa-brands fa-whatsapp text-green-600 text-sm"></i> WhatsApp
                    </label>
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 cursor-pointer">
                        <input type="checkbox" x-model="item.is_call" class="rounded text-indigo-600 focus:ring-indigo-500">
                        <i class="fa-solid fa-phone text-indigo-600 text-xs"></i> Llamadas
                    </label>
                </div>
                <div class="md:col-span-1 flex justify-end">
                    <button type="button" @click="removePhone(index)" class="text-red-500 hover:bg-red-50 p-2 rounded-xl transition">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            </div>
        </template>
    </div>

    <!-- Lista dinámica de Redes Sociales -->
    <div class="bg-gray-50 p-6 rounded-3xl border border-gray-200 space-y-4">
        <div class="flex justify-between items-center">
            <div>
                <label class="text-xs font-bold uppercase text-gray-700 block">Enlaces de Redes Sociales</label>
                <p class="text-[11px] text-gray-500">Los enlaces activos aparecen automáticamente en el Footer y en el previsualizador.</p>
            </div>
            <button type="button" @click="addSocial()" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-plus"></i> Agregar Red Social
            </button>
        </div>

        <template x-for="(soc, index) in socials" :key="index">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center bg-white p-3.5 rounded-2xl border border-gray-200 shadow-sm">
                <div class="md:col-span-4">
                    <select x-model="soc.network" class="w-full text-xs font-semibold rounded-xl border-gray-300 py-2 px-3">
                        <option value="Facebook">Facebook</option>
                        <option value="Instagram">Instagram</option>
                        <option value="TikTok">TikTok</option>
                        <option value="YouTube">YouTube</option>
                        <option value="LinkedIn">LinkedIn</option>
                        <option value="X / Twitter">X / Twitter</option>
                        <option value="Spotify">Spotify</option>
                        <option value="Google Maps">Google Maps / Ubicación</option>
                    </select>
                </div>
                <div class="md:col-span-7">
                    <input type="url" x-model="soc.url" placeholder="https://www.instagram.com/tu_marca"
                           class="w-full text-xs font-mono rounded-xl border-gray-300 py-2 px-3">
                </div>
                <div class="md:col-span-1 flex justify-end">
                    <button type="button" @click="removeSocial(index)" class="text-red-500 hover:bg-red-50 p-2 rounded-xl transition">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            </div>
        </template>
    </div>
</div><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/settings/partials/tab-contact.blade.php ENDPATH**/ ?>