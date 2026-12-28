@php
    $guideVideoUrl = trim((string) env('TURNSTILE_GUIDE_VIDEO_URL', ''));
    $currentDomain = \App\Services\TenantContext::current()?->custom_domain
        ?: request()->getHost();
@endphp

<div class="space-y-6" x-data="{ showSecret: false, showSnippet: false }">
    <!-- Cabecera y estado -->
    <div class="border-b border-gray-200 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-black uppercase tracking-widest text-indigo-950 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-indigo-600"></i> Protección Anti-Spam (Cloudflare Turnstile)
                <button type="button" @click="$dispatch('open-help', { topic: 'turnstile' })" class="text-indigo-500 hover:text-indigo-700"><i class="fa-solid fa-circle-question"></i></button>
            </h3>
            <p class="text-xs text-gray-500 mt-1">
                Protege los formularios de este sitio contra bots y spam usando tus propias claves gratuitas de Cloudflare Turnstile.
            </p>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold shrink-0 self-start sm:self-auto"
              :class="(turnstileSiteKey.trim() && turnstileSecretKey.trim())
                  ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                  : (turnstileSiteKey.trim() || turnstileCode.trim()
                      ? 'bg-amber-50 text-amber-700 border border-amber-200'
                      : 'bg-slate-100 text-slate-600 border border-slate-200')">
            <span class="w-2 h-2 rounded-full"
                  :class="(turnstileSiteKey.trim() && turnstileSecretKey.trim())
                      ? 'bg-emerald-500'
                      : (turnstileSiteKey.trim() || turnstileCode.trim() ? 'bg-amber-500' : 'bg-slate-400')"></span>
            <span x-text="(turnstileSiteKey.trim() && turnstileSecretKey.trim())
                ? 'Protección Completa'
                : (turnstileSiteKey.trim() || turnstileCode.trim() ? 'Falta Clave Secreta' : 'Sin configurar')"></span>
        </span>
    </div>

    <!-- Layout responsivo: Claves a la izquierda, Video Guía a la derecha -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- COLUMNA IZQUIERDA: CLAVES PROPIAS DEL SITIO -->
        <div class="lg:col-span-7 space-y-5">

            <div class="bg-gray-50 p-4 sm:p-6 rounded-2xl sm:rounded-3xl border border-gray-200 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h4 class="text-xs font-black uppercase text-gray-800">Tus Claves de Cloudflare Turnstile</h4>
                        <p class="text-[11px] text-gray-500 mt-0.5">
                            Cada sitio debe contar con sus propias claves vinculadas a su dominio (<code class="font-mono text-indigo-700">{{ $currentDomain }}</code>).
                        </p>
                    </div>
                    <a href="https://dash.cloudflare.com/?to=/:account/turnstile"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-indigo-50 border border-gray-200 hover:border-indigo-300 text-xs font-bold text-indigo-700 transition shadow-xs">
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Crear clave gratis
                    </a>
                </div>

                <!-- Site Key -->
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-600 mb-1.5">
                        Site Key (Clave del Sitio — Pública)
                    </label>
                    <input type="text"
                           name="turnstile_site_key"
                           x-model="turnstileSiteKey"
                           @input="syncTurnstileSnippet()"
                           autocomplete="off"
                           placeholder="Ej. 0x4AAAAAAA..."
                           class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 text-xs sm:text-sm font-mono">
                    <p class="text-[11px] text-gray-400 mt-1">
                        Al pegarla aquí se genera automáticamente el código del widget para todos los formularios e IA.
                    </p>
                </div>

                <!-- Secret Key -->
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-600 mb-1.5">
                        Secret Key (Clave Secreta — Privada)
                    </label>
                    <div class="relative">
                        <input :type="showSecret ? 'text' : 'password'"
                               name="turnstile_secret_key"
                               x-model="turnstileSecretKey"
                               autocomplete="new-password"
                               placeholder="Ej. 0x4AAAAAAA..."
                               class="w-full pl-3.5 pr-11 py-2.5 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-indigo-500 text-xs sm:text-sm font-mono">
                        <button type="button"
                                @click="showSecret = !showSecret"
                                :title="showSecret ? 'Ocultar clave' : 'Mostrar clave'"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1.5 text-gray-400 hover:text-gray-700 transition">
                            <i class="fa-solid text-xs" :class="showSecret ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1">
                        Se utiliza en el servidor para validar cada envío y bloquear bots antes de guardar leads en el CRM.
                    </p>
                </div>

                <!-- Snippet HTML generado automáticamente (Avanzado / Colapsable) -->
                <div class="pt-3 border-t border-gray-200 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <button type="button"
                                @click="showSnippet = !showSnippet"
                                class="inline-flex items-center gap-2 text-xs font-bold uppercase text-gray-600 hover:text-indigo-700 transition">
                            <i class="fa-solid fa-code text-indigo-500"></i>
                            <span>Código HTML del Widget (Automático)</span>
                            <i class="fa-solid fa-chevron-down text-[10px] transition-transform"
                               :class="showSnippet ? 'rotate-180' : ''"></i>
                        </button>

                        <button type="button"
                                @click="syncTurnstileSnippet()"
                                class="text-[11px] font-bold text-indigo-600 hover:underline">
                            <i class="fa-solid fa-rotate mr-1"></i> Regenerar desde Site Key
                        </button>
                    </div>

                    <div x-show="showSnippet" x-cloak x-transition>
                        <textarea name="turnstile_widget_code"
                                  x-model="turnstileCode"
                                  rows="3"
                                  placeholder='<div class="cf-turnstile my-4" data-sitekey="0x4AAAAAAA..."></div>'
                                  class="w-full font-mono text-xs bg-slate-950 text-emerald-400 p-3.5 rounded-xl border border-slate-800 focus:outline-none focus:border-indigo-500"></textarea>
                    </div>
                </div>
            </div>

            <!-- Nota técnica compacta -->
            <div class="p-4 bg-indigo-50/60 rounded-2xl border border-indigo-100 flex items-start gap-3">
                <i class="fa-solid fa-circle-info text-indigo-600 mt-0.5 shrink-0"></i>
                <div class="text-xs text-gray-600 space-y-1 min-w-0">
                    <p class="font-bold text-indigo-950">¿Cómo se activa en tus formularios?</p>
                    <p>
                        El sistema ya carga automáticamente el script oficial de Cloudflare Turnstile en tu sitio. Solo pega tu <strong>Site Key</strong> y <strong>Secret Key</strong> arriba y pulsa <strong>Guardar Configuraciones</strong>.
                    </p>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: VIDEO GUÍA PASO A PASO -->
        <div class="lg:col-span-5">
            <div class="bg-slate-900 text-white rounded-2xl sm:rounded-3xl border border-slate-800 overflow-hidden shadow-md">
                <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-indigo-500/20 text-indigo-300 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-circle-play text-base"></i>
                        </span>
                        <div>
                            <h4 class="text-xs font-black uppercase tracking-wider text-white">Video Guía: Cómo obtener tus claves</h4>
                            <p class="text-[11px] text-slate-400">Toma menos de 2 minutos y es 100% gratis</p>
                        </div>
                    </div>
                </div>

                <!-- Reproductor 16:9 -->
                <div class="bg-black aspect-video w-full">
                    @if($guideVideoUrl !== '')
                        @if(str_ends_with(strtolower($guideVideoUrl), '.mp4') || str_ends_with(strtolower($guideVideoUrl), '.webm'))
                            <video controls playsinline preload="metadata" class="w-full h-full object-cover">
                                <source src="{{ $guideVideoUrl }}">
                                Tu navegador no soporta la reproducción de video.
                            </video>
                        @else
                            <iframe src="{{ $guideVideoUrl }}"
                                    title="Video guía de Cloudflare Turnstile"
                                    class="w-full h-full"
                                    frameborder="0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen></iframe>
                        @endif
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center text-center p-6 bg-gradient-to-br from-slate-900 to-indigo-950">
                            <div class="w-14 h-14 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center mb-3">
                                <i class="fa-solid fa-play text-xl text-indigo-300 ml-0.5"></i>
                            </div>
                            <p class="text-xs font-bold text-white">Video tutorial próximamente</p>
                            <p class="text-[11px] text-slate-400 mt-1 max-w-xs">
                                Define <code class="font-mono text-indigo-300">TURNSTILE_GUIDE_VIDEO_URL</code> en tu archivo <code class="font-mono">.env</code> con el enlace embed de YouTube o MP4.
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Pasos rápidos debajo del video -->
                <div class="p-5 space-y-2.5 text-xs text-slate-300">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-300 mb-2">Resumen rápido</p>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-indigo-500/20 text-indigo-300 font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <span>Crea o inicia sesión gratis en <strong>dash.cloudflare.com</strong> y entra a <strong>Turnstile</strong>.</span>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-indigo-500/20 text-indigo-300 font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <span>Haz clic en <strong>Add Widget</strong>, asigna un nombre y agrega tu dominio (<code class="font-mono text-indigo-200">{{ $currentDomain }}</code>).</span>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-indigo-500/20 text-indigo-300 font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <span>Elige el modo <strong>Managed</strong> (recomendado) y pulsa <strong>Create</strong>.</span>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-indigo-500/20 text-indigo-300 font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">4</span>
                        <span>Copia la <strong>Site Key</strong> y la <strong>Secret Key</strong>, pégalas a la izquierda y guarda cambios.</span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>