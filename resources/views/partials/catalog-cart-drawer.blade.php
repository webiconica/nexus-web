@php
    $cartTenant = class_exists(\App\Services\TenantContext::class)
        ? \App\Services\TenantContext::current()
        : null;
    $cartTenantId = $cartTenant?->id ?? ($globalSettings['tenant_id'] ?? 1);
    $cartSiteName = $globalSettings['site_name'] ?? 'Nuestra Tienda';
    $cartWhatsapp = preg_replace('/[^0-9]/', '', (string) ($globalSettings['whatsapp_number'] ?? ''));
@endphp

<div x-data="catalogCartDrawer({
        tenantId: @js((int) $cartTenantId),
        siteName: @js($cartSiteName),
        whatsappNumber: @js($cartWhatsapp),
     })"
     @add-to-cart.window="addItem($event.detail)"
     @open-cart.window="isOpen = true"
     class="relative z-[90]">

    {{-- Botón flotante (solo visible cuando hay al menos 1 producto) --}}
    <button type="button" x-show="totalQty > 0" style="display: none;" x-transition
            @click="isOpen = true"
            class="fixed bottom-24 right-6 bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-3 rounded-full shadow-2xl flex items-center gap-2 font-bold text-sm transition">
        <i class="fa-solid fa-cart-shopping"></i>
        <span>Pedido</span>
        <span x-text="totalQty" class="bg-white text-emerald-700 text-xs font-black px-2 py-0.5 rounded-full"></span>
    </button>

    {{-- Backdrop --}}
    <div x-show="isOpen" style="display: none;" @click="isOpen = false"
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity"></div>

    {{-- Panel Lateral (Drawer) --}}
    <aside x-show="isOpen" style="display: none;"
           x-transition:enter="transition ease-out duration-250"
           x-transition:enter-start="translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-200"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="translate-x-full"
           class="fixed top-0 right-0 h-full w-full max-w-md bg-white shadow-2xl flex flex-col">

        {{-- Cabecera --}}
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="font-black text-brandDark text-base">Tu Pedido / Cotización</h3>
                <p class="text-xs text-gray-500"><span x-text="totalQty"></span> artículo(s) seleccionado(s)</p>
            </div>
            <button type="button" @click="isOpen = false" class="text-gray-400 hover:text-gray-700 text-xl font-bold px-2">×</button>
        </div>

        {{-- Lista de Productos --}}
        <div class="flex-1 overflow-y-auto p-6 space-y-4">
            <template x-if="items.length === 0">
                <div class="text-center py-12 text-gray-400 text-sm">
                    <i class="fa-solid fa-cart-shopping text-3xl mb-2"></i>
                    <p>Tu carrito está vacío.</p>
                </div>
            </template>

            <template x-for="(item, idx) in items" :key="item.key">
                <div class="flex gap-3 p-3 rounded-2xl border border-gray-200 bg-gray-50/70">
                    <div class="w-16 h-16 rounded-xl bg-white border border-gray-200 overflow-hidden shrink-0 flex items-center justify-center">
                        <template x-if="item.image">
                            <img :src="item.image" :alt="item.name" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!item.image">
                            <i class="fa-solid fa-box text-gray-300"></i>
                        </template>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between gap-2">
                            <h4 class="text-xs font-bold text-gray-900 truncate" x-text="item.name"></h4>
                            <button type="button" @click="removeItem(idx)" class="text-rose-500 text-xs font-bold shrink-0">✕</button>
                        </div>

                        <p x-show="item.sku" class="text-[10px] text-gray-400" x-text="'SKU: ' + item.sku"></p>
                        <p x-show="formatVariants(item.selectedVariants)"
                           class="text-[11px] text-indigo-700 font-semibold mt-0.5"
                           x-text="formatVariants(item.selectedVariants)"></p>

                        <div class="flex items-center justify-between mt-2">
                            <div class="flex items-center border border-gray-300 rounded-lg bg-white">
                                <button type="button" @click="updateQty(idx, -1)" class="px-2 py-0.5 text-xs font-bold text-gray-600">−</button>
                                <span x-text="item.qty" class="px-2 text-xs font-bold"></span>
                                <button type="button" @click="updateQty(idx, 1)" class="px-2 py-0.5 text-xs font-bold text-gray-600">+</button>
                            </div>
                            <div class="text-right">
                                <span class="text-xs font-black text-brandDark block" x-text="formatLinePrice(item)"></span>
                                <span x-show="item.qty > 1 && item.price !== null && item.price !== ''"
                                      class="text-[10px] text-gray-400 block"
                                      x-text="formatCurrency(item.price, item.currency) + ' c/u'"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Formulario de Contacto + Botón WhatsApp --}}
        <form @submit.prevent="submitOrder()" class="p-6 border-t border-gray-200 bg-gray-50 space-y-3">
            <div class="flex justify-between items-center text-sm font-black text-gray-900 pb-1">
                <span>Subtotal estimado</span>
                <span x-text="formattedSubtotal"></span>
            </div>

            <input type="text" x-model="customer.name" required placeholder="Tu nombre completo *"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 bg-white text-xs">
            <input type="tel" x-model="customer.phone" required placeholder="Tu WhatsApp / Teléfono *"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 bg-white text-xs">
            <input type="text" x-model="customer.notes" placeholder="Ciudad, entrega o notas (opcional)"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 bg-white text-xs">

            <button type="submit" :disabled="items.length === 0 || isSubmitting"
                    class="w-full py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-lg transition disabled:opacity-50">
                <i class="fa-brands fa-whatsapp text-lg"></i>
                <span x-text="isSubmitting ? 'Registrando pedido...' : 'Enviar Pedido por WhatsApp'"></span>
            </button>
        </form>
    </aside>
</div>

<script>
function catalogCartDrawer(config) {
    const STORAGE_KEY = 'wk_catalog_cart_' + config.tenantId;

    return {
        isOpen: false,
        isSubmitting: false,
        items: [],
        customer: { name: '', phone: '', notes: '' },

        init() {
            try {
                const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
                this.items = Array.isArray(saved) ? saved : [];
                window.dispatchEvent(new CustomEvent('cart-updated', { detail: { totalQty: this.totalQty } }));
            } catch (e) {
                this.items = [];
            }
        },

        save() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(this.items));
                window.dispatchEvent(new CustomEvent('cart-updated', { detail: { totalQty: this.totalQty } }));
            } catch (e) {}
        },

        get totalQty() {
            return this.items.reduce((sum, i) => sum + (Number(i.qty) || 1), 0);
        },

        get subtotal() {
            return this.items.reduce((sum, i) => {
                const p = Number(i.price);
                return sum + (i.price !== null && i.price !== undefined && i.price !== '' && isFinite(p) ? p * (Number(i.qty) || 1) : 0);
            }, 0);
        },

        get primaryCurrency() {
            return this.items[0]?.currency || 'MXN';
        },

        get hasUnpricedItems() {
            return this.items.some(i => i.price === null || i.price === undefined || i.price === '');
        },

        get hasPricedItems() {
            return this.items.some(i => i.price !== null && i.price !== undefined && i.price !== '' && isFinite(Number(i.price)));
        },

        get formattedSubtotal() {
            if (this.hasUnpricedItems && !this.hasPricedItems) return 'Por cotizar';
            if (this.hasUnpricedItems && this.hasPricedItems) {
                return this.formatCurrency(this.subtotal, this.primaryCurrency) + ' + por cotizar';
            }
            return this.formatCurrency(this.subtotal, this.primaryCurrency);
        },

        normalizeVariantKey(id, variants, price, sku) {
            const sorted = {};
            Object.keys(variants || {}).sort().forEach(k => {
                sorted[k] = variants[k];
            });
            return `${id}|${JSON.stringify(sorted)}|${price ?? 'quote'}|${sku || ''}`;
        },

        addItem(item) {
            const variants = (item.selectedVariants && typeof item.selectedVariants === 'object') ? item.selectedVariants : {};
            const normalizedPrice = (item.price !== null && item.price !== undefined && item.price !== '' && isFinite(Number(item.price)))
                ? Number(item.price)
                : null;
            const sku = String(item.sku || '').trim();
            const key = this.normalizeVariantKey(item.id, variants, normalizedPrice, sku);
            const existing = this.items.find(i => i.key === key);

            if (existing) {
                existing.qty += Number(item.qty) || 1;
            } else {
                this.items.push({
                    key,
                    id: item.id,
                    name: item.name,
                    sku,
                    price: normalizedPrice,
                    currency: item.currency || 'MXN',
                    image: item.image || '',
                    selectedVariants: variants,
                    qty: Number(item.qty) || 1,
                });
            }

            this.save();
            this.isOpen = true;
        },

        updateQty(idx, delta) {
            const next = (Number(this.items[idx].qty) || 1) + delta;
            if (next <= 0) this.items.splice(idx, 1);
            else this.items[idx].qty = next;
            this.save();
        },

        removeItem(idx) {
            this.items.splice(idx, 1);
            this.save();
        },

        formatVariants(obj) {
            if (!obj || typeof obj !== 'object') return '';
            return Object.entries(obj).map(([k, v]) => `${k}: ${v}`).join(' · ');
        },

        formatCurrency(val, currency = 'MXN') {
            const cur = currency || 'MXN';
            return new Intl.NumberFormat('es-MX', { style: 'currency', currency: cur }).format(val || 0) + ' ' + cur;
        },

        formatLinePrice(item) {
            if (item.price === null || item.price === undefined || item.price === '') return 'A cotizar';
            return this.formatCurrency(Number(item.price) * (Number(item.qty) || 1), item.currency);
        },

        buildWhatsappText() {
            let lines = [`¡Hola! Quiero confirmar este pedido / cotización en *${config.siteName}*:`, ''];
            this.items.forEach((item, i) => {
                const vars = this.formatVariants(item.selectedVariants);
                const sku  = item.sku ? ` [SKU: ${item.sku}]` : '';
                lines.push(`${i + 1}. *${item.name}*${sku} x${item.qty} — ${this.formatLinePrice(item)}`);
                if (vars) lines.push(`   Opciones: ${vars}`);
            });

            lines.push('');
            lines.push(`*Subtotal estimado:* ${this.formattedSubtotal}`);
            lines.push(`*Nombre:* ${this.customer.name}`);
            lines.push(`*WhatsApp:* ${this.customer.phone}`);
            if (this.customer.notes.trim()) {
                lines.push(`*Notas:* ${this.customer.notes.trim()}`);
            }

            return lines.join('\n');
        },

        async submitOrder() {
            if (this.items.length === 0 || this.isSubmitting) return;
            this.isSubmitting = true;

            const waText = this.buildWhatsappText();
            const waUrl = config.whatsappNumber
                ? `https://api.whatsapp.com/send?phone=${config.whatsappNumber}&text=${encodeURIComponent(waText)}`
                : null;

            // Abrir ventana síncronamente para evitar bloqueo de pop-ups
            const waTab = waUrl ? window.open('about:blank', '_blank') : null;

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const tracking = typeof window.getCmsAttribution === 'function' ? window.getCmsAttribution() : {};

                const payload = {
                    tenant_id: config.tenantId,
                    origen: 'Carrito Catálogo Web',
                    datos_formulario: {
                        nombre: this.customer.name,
                        telefono: this.customer.phone,
                        notas: this.customer.notes,
                        subtotal: this.formattedSubtotal,
                        productos: this.items.map(i => `${i.name}${i.sku ? ' [' + i.sku + ']' : ''} x${i.qty}${this.formatVariants(i.selectedVariants) ? ' (' + this.formatVariants(i.selectedVariants) + ')' : ''} - ${this.formatLinePrice(i)}`).join(' | '),
                    },
                    tracking,
                    gclid: tracking.gclid || null,
                    gbraid: tracking.gbraid || null,
                    wbraid: tracking.wbraid || null,
                    fbclid: tracking.fbclid || null,
                    fbc: tracking.fbc || null,
                    fbp: tracking.fbp || null,
                };

                await fetch('/api/capturar-lead', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfMeta ? csrfMeta.content : '',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });
            } catch (e) {
                console.error('Error registrando pedido en CRM:', e);
            } finally {
                if (waTab && !waTab.closed && waUrl) {
                    waTab.location.href = waUrl;
                }

                this.items = [];
                this.customer = { name: '', phone: '', notes: '' };
                this.save();
                this.isOpen = false;
                this.isSubmitting = false;
            }
        }
    };
}
</script>