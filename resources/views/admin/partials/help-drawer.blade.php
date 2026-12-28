@php
    $helpGuides      = \App\Http\Controllers\Admin\HelpChatController::availableGuides();
    $defaultGuide    = \App\Http\Controllers\Admin\HelpChatController::resolveDefaultSlug(request()->route()?->getName());
    $supportWhatsapp = preg_replace('/\D/', '', (string) env('SUPPORT_WHATSAPP_NUMBER', ''));

    $guidesIndex = collect($helpGuides)->map(fn ($g) => [
        'slug'     => $g['slug'],
        'title'    => $g['title'],
        'category' => $g['category'] ?? 'General',
        'icon'     => $g['icon'] ?? 'fa-solid fa-book',
    ])->values();
@endphp

<div x-data="helpDrawerWorkspace({
        guides: @js($guidesIndex),
        defaultSlug: @js($defaultGuide),
        guideUrlTemplate: @js(route('admin.help-chat.guide', ['slug' => '__SLUG__'])),
        chatEndpoint: @js(route('admin.help-chat.send')),
        csrfToken: @js(csrf_token()),
        currentPath: @js(request()->getPathInfo()),
     })"
     @open-help.window="openFromEvent($event.detail)"
     @keydown.escape.window="isOpen = false">

    <!-- BOTÓN FLOTANTE DISCRETO (Esquina inferior derecha) -->
    <button type="button"
            x-show="!isOpen"
            @click="openDrawer()"
            class="fixed bottom-5 right-5 z-40 inline-flex items-center gap-2 px-4 py-3 rounded-full bg-brandDark hover:bg-indigo-700 text-white text-xs font-bold shadow-xl hover:shadow-2xl transition-all duration-200">
        <i class="fa-solid fa-circle-question text-base"></i>
        <span class="hidden sm:inline">Ayuda y Guías</span>
    </button>

    <!-- OVERLAY -->
    <div x-show="isOpen"
         x-cloak
         x-transition.opacity.duration.200ms
         @click="isOpen = false"
         class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px] z-50">
    </div>

    <!-- BARRA LATERAL DERECHA (DRAWER) -->
    <aside x-show="isOpen"
           x-cloak
           x-transition:enter="transition transform ease-out duration-200"
           x-transition:enter-start="translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition transform ease-in duration-150"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="translate-x-full"
           class="fixed top-0 right-0 z-50 h-screen w-full sm:w-[430px] bg-white shadow-2xl border-l border-gray-200 flex flex-col">

        <!-- Cabecera fija -->
        <div class="px-5 py-4 bg-brandDark text-white flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-life-ring text-base"></i>
                </span>
                <div class="min-w-0">
                    <h3 class="text-sm font-black tracking-wide truncate">Centro de Ayuda</h3>
                    <p class="text-[11px] text-indigo-200 truncate">Guías paso a paso y asistente IA</p>
                </div>
            </div>
            <button type="button"
                    @click="isOpen = false"
                    aria-label="Cerrar ayuda"
                    class="p-2 rounded-xl text-indigo-200 hover:text-white hover:bg-white/10 transition">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Selector de Pestañas (Guía Visual vs Asistente IA) -->
        <div class="px-4 py-2.5 bg-gray-50 border-b border-gray-200 grid grid-cols-2 gap-2 shrink-0">
            <button type="button"
                    @click="tab = 'guide'"
                    :class="tab === 'guide' ? 'bg-white text-indigo-700 shadow-xs border-indigo-200' : 'text-gray-500 hover:text-gray-800 border-transparent'"
                    class="py-2 px-3 rounded-xl border text-xs font-bold flex items-center justify-center gap-2 transition">
                <i class="fa-solid fa-book-open"></i> Guía Visual
            </button>

            <button type="button"
                    @click="tab = 'chat'"
                    :class="tab === 'chat' ? 'bg-white text-indigo-700 shadow-xs border-indigo-200' : 'text-gray-500 hover:text-gray-800 border-transparent'"
                    class="py-2 px-3 rounded-xl border text-xs font-bold flex items-center justify-center gap-2 transition">
                <i class="fa-solid fa-wand-magic-sparkles"></i> Asistente IA
            </button>
        </div>

        <!-- ===================================================== -->
        <!-- PESTAÑA 1: GUÍA VISUAL CONTEXTUAL + ÍNDICE            -->
        <!-- ===================================================== -->
        <div x-show="tab === 'guide'" class="flex-1 flex flex-col min-h-0">
            <!-- Selector rápido de tema -->
            <div class="px-4 py-3 border-b border-gray-100 bg-white space-y-2 shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <button type="button"
                            @click="showIndex = !showIndex"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-gray-50 hover:bg-indigo-50/60 border border-gray-200 text-left transition">
                        <span class="flex items-center gap-2 min-w-0">
                            <i :class="activeGuideMeta.icon || 'fa-solid fa-book'" class="text-indigo-600 text-xs shrink-0"></i>
                            <span class="text-xs font-bold text-gray-800 truncate" x-text="activeGuideMeta.title || 'Seleccionar guía'"></span>
                        </span>
                        <span class="text-[10px] font-bold text-indigo-600 shrink-0 flex items-center gap-1">
                            <span>Temas</span>
                            <i class="fa-solid fa-chevron-down transition-transform" :class="showIndex ? 'rotate-180' : ''"></i>
                        </span>
                    </button>
                </div>

                <!-- Índice desplegable con buscador -->
                <div x-show="showIndex" x-cloak x-transition class="p-2 bg-gray-50 rounded-2xl border border-gray-200 space-y-2">
                    <input type="text"
                           x-model="searchGuide"
                           placeholder="Buscar guía (ej. logo, turnstile, páginas...)"
                           class="w-full px-3 py-1.5 bg-white rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-indigo-500">

                    <div class="max-h-48 overflow-y-auto space-y-1">
                        <template x-for="g in filteredGuides" :key="g.slug">
                            <button type="button"
                                    @click="loadGuide(g.slug); showIndex = false"
                                    :class="currentSlug === g.slug ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-indigo-50'"
                                    class="w-full px-3 py-2 rounded-xl text-xs font-bold flex items-center justify-between gap-2 text-left transition">
                                <span class="flex items-center gap-2 min-w-0">
                                    <i :class="g.icon" class="w-4 text-center shrink-0"></i>
                                    <span class="truncate" x-text="g.title"></span>
                                </span>
                                <span class="text-[9px] uppercase opacity-75 shrink-0" x-text="g.category"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Contenido de la guía cargada -->
            <div class="flex-1 overflow-y-auto p-5 space-y-4">
                <div x-show="loadingGuide" class="py-16 text-center text-gray-400">
                    <i class="fa-solid fa-spinner fa-spin text-2xl mb-2 text-indigo-500"></i>
                    <p class="text-xs font-semibold">Cargando guía...</p>
                </div>

                <div x-show="!loadingGuide" x-html="guideHtml"></div>
            </div>
        </div>

        <!-- ===================================================== -->
        <!-- PESTAÑA 2: ASISTENTE IA CON ENLACE DIRECTO A GUÍAS    -->
        <!-- ===================================================== -->
        <div x-show="tab === 'chat'" x-cloak class="flex-1 flex flex-col min-h-0">
            <!-- Historial -->
            <div x-ref="chatScroll" class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50/60">
                <template x-for="(msg, idx) in messages" :key="idx">
                    <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                        <div :class="msg.role === 'user'
                                ? 'bg-indigo-600 text-white rounded-2xl rounded-br-sm'
                                : 'bg-white text-gray-800 border border-gray-200 rounded-2xl rounded-bl-sm shadow-xs'"
                             class="max-w-[88%] px-3.5 py-2.5 text-xs leading-relaxed space-y-2.5">
                            <p class="whitespace-pre-line" x-text="msg.text"></p>

                            <!-- Botón para abrir la guía visual exacta dentro del mismo drawer -->
                            <template x-if="msg.guide_slug">
                                <button type="button"
                                        @click="openGuideFromChat(msg.guide_slug)"
                                        class="w-full px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 font-bold text-[11px] flex items-center justify-between gap-2 transition">
                                    <span class="flex items-center gap-1.5 truncate">
                                        <i class="fa-solid fa-book-open shrink-0"></i>
                                        <span class="truncate" x-text="'Ver guía: ' + (msg.guide_title || 'Paso a paso')"></span>
                                    </span>
                                    <i class="fa-solid fa-arrow-right text-[10px] shrink-0"></i>
                                </button>
                            </template>

                            <!-- Enlaces a secciones del panel -->
                            <template x-if="msg.links && msg.links.length > 0">
                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    <template x-for="(lnk, lIdx) in msg.links" :key="lIdx">
                                        <a :href="lnk.url"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition">
                                            <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                                            <span x-text="lnk.label"></span>
                                        </a>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <div x-show="sending" class="flex justify-start">
                    <div class="bg-white border border-gray-200 rounded-2xl px-3.5 py-2.5 text-xs text-gray-400 flex items-center gap-2">
                        <i class="fa-solid fa-spinner fa-spin text-indigo-500"></i> Buscando respuesta...
                    </div>
                </div>
            </div>

            <!-- Input del chat -->
            <form @submit.prevent="sendMessage()" class="p-3 bg-white border-t border-gray-200 flex items-center gap-2 shrink-0">
                <input type="text"
                       x-model="chatInput"
                       :disabled="sending"
                       placeholder="Pregúntame cómo hacer algo aquí..."
                       class="flex-1 px-3.5 py-2.5 rounded-xl bg-gray-50 border border-gray-200 text-xs focus:outline-none focus:border-indigo-500 focus:bg-white">
                <button type="submit"
                        :disabled="sending || !chatInput.trim()"
                        class="px-3.5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition disabled:opacity-50 shrink-0">
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        </div>

        <!-- Pie fijo: Soporte humano por WhatsApp -->
        @if($supportWhatsapp !== '')
            <div class="px-4 py-2.5 bg-gray-50 border-t border-gray-200 flex items-center justify-between gap-2 text-[11px] shrink-0">
                <span class="text-gray-500">¿Necesitas ayuda personalizada?</span>
                <a href="https://wa.me/{{ $supportWhatsapp }}?text={{ urlencode('Hola, necesito apoyo en mi panel de Webicónica.') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 font-bold text-emerald-700 hover:text-emerald-800">
                    <i class="fa-brands fa-whatsapp text-sm"></i> Soporte WhatsApp
                </a>
            </div>
        @endif
    </aside>
</div>

@once
<script>
function helpDrawerWorkspace(cfg) {
    return {
        isOpen: false,
        tab: 'guide',
        guides: cfg.guides || [],
        currentSlug: cfg.defaultSlug || '',
        showIndex: false,
        searchGuide: '',
        loadingGuide: false,
        guideHtml: '',
        activeGuideMeta: {},
        guideCache: {},

        // Estado del chat IA
        chatInput: '',
        sending: false,
        messages: [
            {
                role: 'assistant',
                text: '¡Hola! Pregúntame cómo configurar cualquier herramienta del panel y te daré los pasos o abriré la guía exacta aquí mismo.',
                guide_slug: null,
                links: []
            }
        ],

        get filteredGuides() {
            const q = (this.searchGuide || '').trim().toLowerCase();
            if (!q) return this.guides;
            return this.guides.filter(g =>
                g.title.toLowerCase().includes(q) || g.category.toLowerCase().includes(q)
            );
        },

        openDrawer(slug = null, targetTab = 'guide') {
            this.isOpen = true;
            this.tab = targetTab;
            const slugToLoad = slug || this.currentSlug || (this.guides[0]?.slug ?? '');
            if (slugToLoad) {
                this.loadGuide(slugToLoad);
            }
        },

        openFromEvent(detail) {
            const topic = detail?.topic || null;
            const mode  = detail?.tab || 'guide';
            this.openDrawer(topic, mode);
        },

        async loadGuide(slug) {
            if (!slug) return;
            this.currentSlug = slug;

            if (this.guideCache[slug]) {
                this.activeGuideMeta = this.guideCache[slug];
                this.guideHtml = this.guideCache[slug].html;
                return;
            }

            this.loadingGuide = true;
            try {
                const url = cfg.guideUrlTemplate.replace('__SLUG__', encodeURIComponent(slug));
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.guideCache[slug] = data;
                    this.activeGuideMeta = data;
                    this.guideHtml = data.html;
                } else {
                    this.guideHtml = '<p class="text-xs text-rose-600">No se pudo cargar esta guía.</p>';
                }
            } catch (e) {
                this.guideHtml = '<p class="text-xs text-rose-600">Error de conexión al cargar la guía.</p>';
            } finally {
                this.loadingGuide = false;
            }
        },

        openGuideFromChat(slug) {
            this.tab = 'guide';
            this.loadGuide(slug);
        },

        async sendMessage() {
            const text = this.chatInput.trim();
            if (!text || this.sending) return;

            this.messages.push({ role: 'user', text });
            this.chatInput = '';
            this.sending = true;
            this.scrollChat();

            try {
                const history = this.messages.slice(-6).map(m => ({ role: m.role, text: m.text }));
                const res = await fetch(cfg.chatEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        message: text,
                        current_path: cfg.currentPath,
                        history
                    })
                });
                const data = await res.json();
                this.messages.push({
                    role: 'assistant',
                    text: data.reply || 'No pude responder en este momento.',
                    guide_slug: data.guide_slug || null,
                    guide_title: data.guide_title || null,
                    links: data.links || []
                });
            } catch (e) {
                this.messages.push({
                    role: 'assistant',
                    text: 'Ocurrió un error de conexión. Intenta nuevamente o consulta la pestaña "Guía Visual".',
                    guide_slug: null,
                    links: []
                });
            } finally {
                this.sending = false;
                this.scrollChat();
            }
        },

        scrollChat() {
            this.$nextTick(() => {
                const el = this.$refs.chatScroll;
                if (el) el.scrollTop = el.scrollHeight;
            });
        }
    };
}
</script>
@endonce