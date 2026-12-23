<?php
    $supportWhatsappRaw = preg_replace('/[^0-9]/', '', (string) config('services.support.whatsapp', ''));
    $supportWhatsappUrl = $supportWhatsappRaw !== ''
        ? 'https://wa.me/' . $supportWhatsappRaw . '?text=' . rawurlencode('Hola, necesito soporte técnico con mi panel de control.')
        : '';
?>

<div x-data="adminHelpChatbot({
        endpoint: '<?php echo e(route('admin.help-chat.send')); ?>',
        csrf: '<?php echo e(csrf_token()); ?>',
        whatsappUrl: '<?php echo e($supportWhatsappUrl); ?>'
     })"
     x-cloak
     class="fixed bottom-5 right-5 z-50 font-sans">

    <!-- Ventana del Chat -->
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="mb-3 w-[360px] max-w-[calc(100vw-2.5rem)] bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col"
         style="height: 520px; max-height: calc(100vh - 7rem);">

        <!-- Header -->
        <div class="bg-[#1A0B5E] text-white px-4 py-3.5 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center">
                    <i class="fa-solid fa-life-ring text-indigo-200"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold leading-tight">Guía del Panel</h3>
                    <p class="text-[11px] text-indigo-200">Te ayudo paso a paso sin costo</p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button"
                        @click="clearHistory()"
                        title="Reiniciar conversación"
                        class="p-2 rounded-lg text-indigo-200 hover:text-white hover:bg-white/10 transition text-xs">
                    <i class="fa-solid fa-rotate-right"></i>
                </button>
                <button type="button"
                        @click="open = false"
                        title="Cerrar"
                        class="p-2 rounded-lg text-indigo-200 hover:text-white hover:bg-white/10 transition text-sm">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <!-- Mensajes -->
        <div x-ref="messagesBox" class="flex-1 overflow-y-auto p-4 space-y-3 bg-slate-50/70">
            <template x-for="(msg, idx) in messages" :key="idx">
                <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div :class="msg.role === 'user'
                            ? 'bg-[#1A0B5E] text-white rounded-2xl rounded-br-sm px-3.5 py-2.5 max-w-[85%] text-xs leading-relaxed shadow-sm'
                            : 'bg-white text-slate-700 border border-slate-200/80 rounded-2xl rounded-bl-sm px-3.5 py-2.5 max-w-[90%] text-xs leading-relaxed shadow-sm space-y-2.5'">

                        <div x-html="formatText(msg.text)"></div>

                        <!-- Botones de navegación rápida devueltos por el asistente -->
                        <template x-if="msg.links && msg.links.length > 0">
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                <template x-for="(lnk, lIdx) in msg.links" :key="lIdx">
                                    <a :href="lnk.url"
                                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold text-[11px] transition">
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                        <span x-text="lnk.label"></span>
                                    </a>
                                </template>
                            </div>
                        </template>

                        <!-- Escalamiento a WhatsApp si se requiere soporte humano -->
                        <template x-if="msg.needsHuman && whatsappUrl">
                            <div class="pt-1">
                                <a :href="whatsappUrl"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] transition shadow-sm">
                                    <i class="fa-brands fa-whatsapp text-sm"></i>
                                    Hablar con soporte por WhatsApp
                                </a>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Indicador de escritura -->
            <div x-show="loading" class="flex justify-start">
                <div class="bg-white border border-slate-200 rounded-2xl rounded-bl-sm px-3.5 py-2.5 text-xs text-slate-400 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-bounce"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-bounce" style="animation-delay: 120ms"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-bounce" style="animation-delay: 240ms"></span>
                </div>
            </div>

            <!-- Preguntas rápidas según la pantalla actual (solo al inicio) -->
            <div x-show="messages.length <= 1 && !loading" class="pt-1 space-y-1.5">
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide px-1">Preguntas rápidas:</p>
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="(chip, cIdx) in quickChips" :key="cIdx">
                        <button type="button"
                                @click="askChip(chip)"
                                class="text-left text-[11px] px-2.5 py-1.5 rounded-xl bg-white border border-slate-200 hover:border-indigo-400 hover:text-indigo-700 text-slate-600 transition shadow-2xs">
                            <span x-text="chip"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <!-- Formulario de entrada -->
        <form @submit.prevent="send()" class="p-3 bg-white border-t border-slate-200 shrink-0 space-y-2">
            <div class="flex items-center gap-2">
                <input type="text"
                       x-model="draft"
                       :disabled="loading"
                       maxlength="500"
                       placeholder="Ej. ¿Cómo cambio mi logo o recargo IA?"
                       class="flex-1 px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-indigo-500 focus:bg-white transition">
                <button type="submit"
                        :disabled="loading || draft.trim() === ''"
                        class="w-9 h-9 rounded-xl bg-[#1A0B5E] hover:bg-indigo-900 disabled:opacity-40 text-white flex items-center justify-center transition shrink-0">
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                </button>
            </div>

            <?php if($supportWhatsappUrl !== ''): ?>
                <div class="flex items-center justify-between text-[11px] text-slate-400 px-0.5">
                    <span>¿Sigues con dudas?</span>
                    <a href="<?php echo e($supportWhatsappUrl); ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-1 font-semibold text-emerald-600 hover:text-emerald-700">
                        <i class="fa-brands fa-whatsapp"></i> Soporte por WhatsApp
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- Botón Flotante -->
    <div class="flex justify-end">
        <button type="button"
                @click="toggle()"
                class="group inline-flex items-center gap-2.5 px-4 py-3 rounded-full bg-[#1A0B5E] hover:bg-indigo-900 text-white shadow-lg shadow-indigo-900/25 transition-all duration-200">
            <i class="fa-solid text-sm" :class="open ? 'fa-xmark' : 'fa-circle-question'"></i>
            <span class="text-xs font-bold tracking-wide" x-text="open ? 'Cerrar ayuda' : '¿Necesitas ayuda?'"></span>
        </button>
    </div>
</div>

<script>
function adminHelpChatbot(config) {
    const STORAGE_KEY = 'webiconica_admin_help_chat_v1';

    return {
        open: false,
        loading: false,
        draft: '',
        endpoint: config.endpoint,
        csrf: config.csrf,
        whatsappUrl: config.whatsappUrl,
        messages: [],
        quickChips: [],

        init() {
            this.quickChips = this.buildChipsForPath(window.location.pathname);

            try {
                const saved = sessionStorage.getItem(STORAGE_KEY);
                if (saved) {
                    const parsed = JSON.parse(saved);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        this.messages = parsed;
                        return;
                    }
                }
            } catch (e) {}

            this.resetWelcome();
        },

        resetWelcome() {
            this.messages = [{
                role: 'bot',
                text: '¡Hola! Soy tu **Guía del Panel**. Pregúntame dónde está cualquier función o cómo hacer un cambio paso a paso.',
                links: [],
                needsHuman: false
            }];
            this.persist();
        },

        clearHistory() {
            sessionStorage.removeItem(STORAGE_KEY);
            this.resetWelcome();
            this.scrollToBottom();
        },

        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.$nextTick(() => this.scrollToBottom());
            }
        },

        askChip(text) {
            this.draft = text;
            this.send();
        },

        buildChipsForPath(path) {
            if (path.includes('/admin/crm')) {
                return [
                    '¿Cómo exporto mis clientes a CSV?',
                    '¿Cómo cambio la etapa de un prospecto?',
                    '¿Cómo agrego una nota interna?'
                ];
            }
            if (path.includes('/admin/settings')) {
                return [
                    '¿Dónde entreno al Chatbot con mis precios?',
                    '¿Cómo cambio mi logo y colores?',
                    '¿Cómo activo los borradores automáticos del blog?'
                ];
            }
            if (path.includes('/admin/integraciones')) {
                return [
                    '¿Cómo instalo el Chatbot en mi sitio web?',
                    '¿Para qué sirve Meta Conversions API?',
                    '¿Qué pongo en dominios permitidos?'
                ];
            }
            if (path.includes('/admin/ia-saldo') || path.includes('/admin/facturacion')) {
                return [
                    '¿Qué pasa si mi saldo de IA llega a $0?',
                    '¿Cómo recargo una bolsa de tokens?',
                    '¿Dónde descargo mis facturas?'
                ];
            }
            if (path.includes('/admin/paginas')) {
                return [
                    '¿Cómo edito la página de inicio?',
                    '¿Cómo uso el generador de IA?',
                    '¿Debo poner el menú o footer aquí?'
                ];
            }
            return [
                '¿Dónde configuro el Chatbot de mi sitio?',
                '¿Cómo veo y exporto mis prospectos?',
                '¿Cómo recargo mi saldo de IA?'
            ];
        },

        async send() {
            const text = this.draft.trim();
            if (!text || this.loading) return;

            this.messages.push({ role: 'user', text, links: [], needsHuman: false });
            this.draft = '';
            this.loading = true;
            this.persist();
            this.scrollToBottom();

            const historyPayload = this.messages
                .slice(-7, -1)
                .map(m => ({ role: m.role, text: m.text }));

            try {
                const res = await fetch(this.endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf
                    },
                    body: JSON.stringify({
                        message: text,
                        current_path: window.location.pathname,
                        history: historyPayload
                    })
                });

                if (res.status === 429) {
                    this.messages.push({
                        role: 'bot',
                        text: 'Has enviado varias consultas seguidas. Espera un minuto y vuelve a intentar.',
                        links: [],
                        needsHuman: false
                    });
                } else {
                    const data = await res.json();
                    this.messages.push({
                        role: 'bot',
                        text: data.reply || 'No pude obtener una respuesta en este momento.',
                        links: Array.isArray(data.links) ? data.links : [],
                        needsHuman: Boolean(data.needs_human_support)
                    });
                }
            } catch (err) {
                this.messages.push({
                    role: 'bot',
                    text: 'No pude conectarme con el servidor. Verifica tu conexión o escríbenos por WhatsApp.',
                    links: [],
                    needsHuman: true
                });
            } finally {
                this.loading = false;
                this.persist();
                this.scrollToBottom();
            }
        },

        persist() {
            try {
                sessionStorage.setItem(STORAGE_KEY, JSON.stringify(this.messages.slice(-20)));
            } catch (e) {}
        },

        scrollToBottom() {
            this.$nextTick(() => {
                if (this.$refs.messagesBox) {
                    this.$refs.messagesBox.scrollTop = this.$refs.messagesBox.scrollHeight;
                }
            });
        },

        formatText(raw) {
            const escaped = String(raw || '')
                .replace(/&/g, '&')
                .replace(/</g, '<')
                .replace(/>/g, '>');

            return escaped
                .replace(/\*\*(.+?)\*\*/g, '<strong class="font-bold">$1</strong>')
                .replace(/`([^`]+)`/g, '<code class="px-1 py-0.5 rounded bg-slate-100 text-indigo-700 font-mono text-[11px]">$1</code>')
                .replace(/\n/g, '<br>');
        }
    };
}
</script><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/partials/help-chatbot.blade.php ENDPATH**/ ?>