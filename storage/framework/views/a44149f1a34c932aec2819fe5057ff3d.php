<div class="space-y-6">
    <div class="border-b border-gray-200 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-indigo-600"></i> Protección Anti-Spam (Cloudflare Turnstile)
            </h3>
            <p class="text-xs text-gray-500 mt-1">Configura el widget de verificación invisible o interactivo que se inyectará en los formularios del sitio y en los módulos generados por IA.</p>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold"
              :class="turnstileCode.trim() ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'">
            <span class="w-2 h-2 rounded-full" :class="turnstileCode.trim() ? 'bg-emerald-500' : 'bg-amber-500'"></span>
            <span x-text="turnstileCode.trim() ? 'Widget configurado' : 'Sin configurar'"></span>
        </span>
    </div>

    <div class="bg-gray-50 p-6 rounded-3xl border border-gray-200 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <label class="block text-xs font-bold uppercase text-gray-700">Snippet HTML del Widget Turnstile</label>
                <p class="text-[11px] text-gray-500 mt-0.5">Cuando la IA cree un formulario de contacto o cotización, insertará exactamente este bloque antes del botón de envío.</p>
            </div>
            <button type="button"
                    @click='turnstileCode = `<div class="cf-turnstile my-4" data-sitekey="<?php echo e(env('TURNSTILE_SITE_KEY', 'TU_SITE_KEY')); ?>"></div>`'
                    class="bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 text-xs font-bold px-3.5 py-2 rounded-xl transition whitespace-nowrap shadow-sm">
                <i class="fa-solid fa-bolt text-amber-500 mr-1"></i> Autocompletar con .env
            </button>
        </div>

        <textarea name="turnstile_widget_code" x-model="turnstileCode" rows="3"
                  placeholder='<div class="cf-turnstile my-4" data-sitekey="0x4AAAAAA..."></div>'
                  class="w-full font-mono text-xs bg-slate-950 text-emerald-400 p-4 rounded-2xl border border-slate-800 focus:outline-none focus:border-indigo-500"></textarea>

        <div class="p-4 bg-white rounded-2xl border border-gray-200 flex items-start gap-3">
            <i class="fa-solid fa-circle-info text-indigo-500 mt-0.5"></i>
            <div class="text-xs text-gray-600 space-y-1">
                <p class="font-bold text-gray-800">Recordatorio técnico:</p>
                <p>Asegúrate de tener el script oficial de Cloudflare Turnstile cargado en tu plantilla o en la pestaña <strong>Scripts → HEAD</strong>:</p>
                <code class="block bg-gray-100 text-gray-800 px-3 py-1.5 rounded-lg text-[11px] font-mono mt-1"><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script></code>
            </div>
        </div>
    </div>
</div><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/settings/partials/tab-turnstile.blade.php ENDPATH**/ ?>