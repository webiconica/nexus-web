@php
    $spei        = $spei ?? \App\Services\BillingConfigService::speiDetails();
    $currentPlan = $tenant ? $tenant->planDefinition() : null;
    $planAmount  = (float) ($currentPlan['price_mxn'] ?? 0);
    $planCycle   = ($currentPlan['billing_cycle'] ?? 'monthly') === 'annual' ? 'año' : 'mes';
    $speiRef     = $tenant ? 'WEB-' . $tenant->id : 'WEB';
    $authUser    = auth()->user();

    $isPendingManual = $tenant && (
        request('manual_request') === '1'
        || $tenant->subscription_status === 'pending_manual'
        || ($tenant->billing_mode === 'manual' && in_array($tenant->subscription_status, ['past_due', 'canceled', 'pending_checkout'], true))
    );

    $isManualRenewalSoon = $tenant
        && $tenant->billing_mode === 'manual'
        && $tenant->subscription_status === 'active'
        && $tenant->subscription_ends_at
        && $tenant->subscription_ends_at->lte(now()->addDays(15));

    $showSpeiBox = $tenant && $tenant->id !== 1 && ($isPendingManual || $isManualRenewalSoon);

    $waText = $tenant
        ? "Hola Webicónica, envío mi comprobante de transferencia SPEI:\n"
            . "• Negocio: {$tenant->name} (ID #{$tenant->id})\n"
            . "• Plan: {$tenant->planName()}\n"
            . "• Monto: $" . number_format($planAmount, 2) . " MXN\n"
            . "• Referencia: {$speiRef}\n"
            . "• Correo de acceso: " . ($authUser?->email ?? '')
        : '';

    $waUrl = !empty($spei['whatsapp'])
        ? 'https://wa.me/' . $spei['whatsapp'] . '?text=' . rawurlencode($waText)
        : null;

    $mailSubject = $tenant ? "Comprobante SPEI {$speiRef} — {$tenant->name}" : 'Comprobante SPEI';
    $mailUrl     = !empty($spei['email'])
        ? 'mailto:' . $spei['email'] . '?subject=' . rawurlencode($mailSubject) . '&body=' . rawurlencode($waText)
        : null;
@endphp

<x-app-layout>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6"
         x-data="{
            showManualDrawer: @js($showSpeiBox),
            copiedField: '',
            copyText(text, field) {
                if (!text) return;
                navigator.clipboard.writeText(text);
                this.copiedField = field;
                setTimeout(() => { if (this.copiedField === field) this.copiedField = ''; }, 2200);
            }
         }">

        <!-- Encabezado -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900">Suscripción y Facturación</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Consulta tu plan activo, vigencia, datos de pago SPEI, historial o compra bolsas de IA cuando las necesites.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($tenant && $tenant->id !== 1 && $tenant->billing_mode === 'manual' && !$showSpeiBox)
                    <button type="button"
                            @click="showManualDrawer = !showManualDrawer"
                            class="px-4 py-2.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-bold transition">
                        <i class="fa-solid fa-building-columns mr-1.5"></i>
                        <span x-text="showManualDrawer ? 'Ocultar datos SPEI' : 'Ver datos SPEI para renovar'"></span>
                    </button>
                @endif

                @if($tenant && $tenant->stripe_customer_id && $tenant->isStripeBilling())
                    <form method="POST" action="{{ route('admin.billing.portal') }}">
                        @csrf
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                            Abrir Portal de Facturación (Stripe)
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Alertas -->
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if(request('checkout') === 'success')
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">
                ¡Suscripción confirmada! Tu cuenta quedó activada.
            </div>
        @endif
        @if(request('checkout') === 'canceled')
            <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl text-sm font-medium">
                El proceso de pago con tarjeta fue cancelado. Puedes reintentar o elegir pago manual por SPEI.
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        <!-- BLOQUE DE INSTRUCCIONES SPEI Y ENVÍO DE COMPROBANTE -->
        @if($tenant && $tenant->id !== 1)
            <div x-show="showManualDrawer"
                 x-transition
                 @if(!$showSpeiBox) style="display: none;" @endif
                 class="bg-amber-50/90 border-2 border-amber-300 rounded-2xl p-6 shadow-sm space-y-5">

                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-amber-200 pb-4">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-200 text-amber-950 text-[10px] font-black uppercase tracking-wider">
                            <i class="fa-solid fa-building-columns"></i>
                            {{ $tenant->subscription_status === 'active' ? 'Renovación por Transferencia SPEI' : 'Activación Pendiente · Transferencia SPEI' }}
                        </span>
                        <h2 class="text-lg font-black text-slate-900 mt-1.5">
                            Instrucciones para completar tu pago manual
                        </h2>
                        <p class="text-xs text-slate-600 mt-0.5">
                            Realiza la transferencia por el monto exacto de tu plan e incluye tu referencia para activar tu cuenta de inmediato.
                        </p>
                    </div>

                    <div class="bg-white border border-amber-200 rounded-xl px-4 py-3 text-left md:text-right shrink-0">
                        <span class="block text-[10px] font-bold uppercase text-slate-400">{{ $tenant->planName() }}</span>
                        <span class="block text-2xl font-black text-slate-900">
                            ${{ number_format($planAmount, 2) }} <span class="text-xs font-bold text-slate-500">MXN / {{ $planCycle }}</span>
                        </span>
                    </div>
                </div>

                <!-- Datos Bancarios -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div class="bg-white rounded-xl border border-amber-200/80 p-3.5">
                        <span class="block text-[10px] font-bold uppercase text-slate-400">Banco</span>
                        <span class="block text-sm font-black text-slate-900 mt-1">
                            {{ $spei['bank_name'] ?: 'Solicitar banco por WhatsApp' }}
                        </span>
                    </div>

                    <div class="bg-white rounded-xl border border-amber-200/80 p-3.5">
                        <span class="block text-[10px] font-bold uppercase text-slate-400">Beneficiario</span>
                        <span class="block text-sm font-black text-slate-900 mt-1">
                            {{ $spei['beneficiary'] ?: 'Webicónica' }}
                        </span>
                    </div>

                    <div class="bg-white rounded-xl border border-amber-200/80 p-3.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">CLABE Interbancaria</span>
                            <span class="block text-sm font-mono font-black text-slate-900 mt-1 select-all truncate">
                                {{ $spei['clabe'] ?: 'Por configurar' }}
                            </span>
                            @if(!empty($spei['account']))
                                <span class="block text-[10px] font-mono text-slate-500 mt-0.5">Cuenta: {{ $spei['account'] }}</span>
                            @endif
                        </div>
                        @if(!empty($spei['clabe']))
                            <button type="button"
                                    @click="copyText(@js($spei['clabe']), 'clabe')"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold shrink-0 transition">
                                <span x-show="copiedField !== 'clabe'"><i class="fa-regular fa-copy mr-1"></i>Copiar</span>
                                <span x-show="copiedField === 'clabe'" style="display: none;" class="text-emerald-700"><i class="fa-solid fa-check mr-1"></i>¡Copiada!</span>
                            </button>
                        @endif
                    </div>

                    <div class="bg-white rounded-xl border border-amber-200/80 p-3.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">Concepto / Referencia</span>
                            <span class="block text-sm font-mono font-black text-indigo-700 mt-1 select-all">
                                {{ $speiRef }}
                            </span>
                        </div>
                        <button type="button"
                                @click="copyText(@js($speiRef), 'ref')"
                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold shrink-0 transition">
                            <span x-show="copiedField !== 'ref'"><i class="fa-regular fa-copy mr-1"></i>Copiar</span>
                            <span x-show="copiedField === 'ref'" style="display: none;" class="text-emerald-700"><i class="fa-solid fa-check mr-1"></i>¡Copiada!</span>
                        </button>
                    </div>
                </div>

                <!-- Botones de Envío de Comprobante -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
                    <p class="text-xs text-amber-900/90 leading-relaxed max-w-xl">
                        <i class="fa-solid fa-circle-info mr-1 text-amber-700"></i>
                        {{ $spei['notes'] ?: 'Envía tu comprobante (captura o PDF) para que activemos tu servicio.' }}
                    </p>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        @if($waUrl)
                            <a href="{{ $waUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black shadow-md transition">
                                <i class="fa-brands fa-whatsapp text-base"></i>
                                Enviar comprobante por WhatsApp
                            </a>
                        @endif

                        @if($mailUrl)
                            <a href="{{ $mailUrl }}"
                               class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-800 text-xs font-bold transition">
                                <i class="fa-regular fa-envelope"></i>
                                Enviar por correo
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <!-- Resumen de Cuenta -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Estado</div>
                <div class="text-lg font-black text-slate-900 mt-1 uppercase">
                    {{ match($tenant->subscription_status) {
                        'active'           => 'Activa',
                        'trialing'         => 'En Prueba',
                        'pending_manual'   => 'Pendiente SPEI',
                        'pending_checkout' => 'Pendiente Pago',
                        'past_due'         => 'Pago Vencido',
                        'canceled'         => 'Suspendida',
                        'internal'         => 'Interna',
                        default            => str_replace('_', ' ', (string) $tenant->subscription_status),
                    } }}
                </div>
            </div>
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Plan actual</div>
                <div class="text-lg font-black text-slate-900 mt-1">
                    {{ $tenant->planName() }}
                </div>
            </div>
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Modalidad de cobro</div>
                <div class="text-sm font-bold text-slate-800 mt-2">
                    @if($tenant->billing_mode === 'manual')
                        <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">Manual (SPEI / Transferencia)</span>
                    @elseif($tenant->billing_mode === 'internal')
                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800">Cuenta Interna</span>
                    @else
                        <span class="px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-800">Automático (Stripe)</span>
                    @endif
                </div>
            </div>
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Vigencia</div>
                <div class="text-lg font-black text-slate-900 mt-1">
                    @if($tenant->subscription_status === 'trialing' && $tenant->trial_ends_at)
                        Prueba hasta {{ $tenant->trial_ends_at->format('d/m/Y') }}
                    @elseif($tenant->subscription_ends_at)
                        Vence {{ $tenant->subscription_ends_at->format('d/m/Y') }}
                    @else
                        —
                    @endif
                </div>
            </div>
        </div>

        <!-- Catálogo de Planes disponibles cuando no está activo o quiere cambiar/contratar -->
        @if(!in_array($tenant->subscription_status, ['active', 'trialing', 'internal'], true))
            <div class="space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Elige o cambia tu plan</h2>
                    <p class="text-xs text-slate-500">Puedes pagar en automático con tarjeta (Stripe) o generar solicitud por transferencia SPEI.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach($plans as $code => $plan)
                        @php
                            $stripeOk  = $tenant->canUseStripeBilling($code);
                            $manualOk  = $tenant->canUseManualBilling($code);
                            $isCurrent = $tenant->plan_code === $code;
                        @endphp
                        @if(!$stripeOk && !$manualOk)
                            @continue
                        @endif

                        <div class="bg-white rounded-2xl border {{ $isCurrent ? 'border-2 border-amber-500' : ($code === 'ia_anual' ? 'border-2 border-indigo-600' : 'border-slate-200') }} p-5 shadow-sm flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full {{ !empty($plan['includes_ai']) ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-700' }}">
                                        {{ !empty($plan['includes_ai']) ? 'Con IA incluida' : 'Solo anual · Sin IA' }}
                                    </span>
                                    @if($isCurrent)
                                        <span class="text-[10px] font-black uppercase text-amber-700">Seleccionado</span>
                                    @endif
                                </div>

                                <h3 class="text-lg font-black text-slate-900 mt-2">{{ $plan['name'] }}</h3>
                                <div class="mt-2 flex items-baseline gap-1">
                                    <span class="text-2xl font-black text-slate-900">${{ number_format($plan['price_mxn'], 0) }}</span>
                                    <span class="text-xs font-bold text-slate-500">MXN / {{ $plan['billing_cycle'] === 'annual' ? 'año' : 'mes' }}</span>
                                </div>

                                <ul class="mt-4 space-y-1.5 text-xs text-slate-600">
                                    @if(!empty($plan['includes_ai']))
                                        <li>• ${{ number_format($plan['monthly_ai_grant_mxn'], 0) }} MXN/mes en IA incluidos</li>
                                        @if(($plan['annual_ai_bonus_mxn'] ?? 0) > 0)
                                            <li>• +${{ number_format($plan['annual_ai_bonus_mxn'], 0) }} MXN bono bienvenida IA</li>
                                        @endif
                                        @if(($plan['trial_days'] ?? 0) > 0 && !$tenant->ai_trial_used)
                                            <li>• {{ $plan['trial_days'] }} días gratis hoy + ${{ number_format($plan['trial_ai_grant_mxn'], 0) }} IA</li>
                                        @endif
                                    @else
                                        <li>• Sin IA mensual (puedes comprar Bolsas IA aparte)</li>
                                        <li>• {{ !empty($plan['max_pages']) ? "Hasta {$plan['max_pages']} páginas" : 'Páginas, Blog y Catálogo libres' }}</li>
                                        <li>• Cobro únicamente anual</li>
                                    @endif
                                </ul>
                            </div>

                            <div class="mt-5 space-y-2">
                                @if($stripeOk)
                                    <form method="POST" action="{{ route('admin.billing.subscribe', $code) }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full py-2.5 px-3 rounded-xl {{ $code === 'ia_anual' ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-slate-900 hover:bg-slate-800' }} text-white text-xs font-bold transition">
                                            Pagar automático (Tarjeta)
                                        </button>
                                    </form>
                                @endif

                                @if($manualOk)
                                    <form method="POST" action="{{ route('admin.billing.manual-request', $code) }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full py-2.5 px-3 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-900 text-xs font-bold transition">
                                            <i class="fa-solid fa-building-columns mr-1"></i>
                                            Pagar por transferencia (SPEI)
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Historial de Pagos Manuales -->
        @if($manualPayments->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Historial de Pagos Manuales</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                            <tr>
                                <th class="px-4 py-3 text-left">Fecha</th>
                                <th class="px-4 py-3 text-left">Plan</th>
                                <th class="px-4 py-3 text-left">Método / Ref</th>
                                <th class="px-4 py-3 text-left">Vigencia</th>
                                <th class="px-4 py-3 text-right">Monto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($manualPayments as $pay)
                                <tr>
                                    <td class="px-4 py-3 text-slate-600">{{ $pay->paid_at->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 font-bold text-slate-800">{{ \App\Services\BillingConfigService::plan($pay->plan_code)['name'] ?? $pay->plan_code }}</td>
                                    <td class="px-4 py-3 uppercase text-slate-600">{{ $pay->payment_method }} {{ $pay->reference ? '· ' . $pay->reference : '' }}</td>
                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $pay->period_starts_at?->format('d/m/Y') }} → {{ $pay->period_ends_at?->format('d/m/Y') }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">${{ number_format($pay->amount_mxn, 2) }} MXN</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>