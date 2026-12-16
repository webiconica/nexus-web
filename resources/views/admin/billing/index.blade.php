<x-app-layout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900">Suscripción y Facturación</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Administra tu plan, método de pago, recibos y cambio entre Plan Mensual y Plan Anual.
                </p>
            </div>

            @if($tenant && $tenant->stripe_customer_id)
                <form method="POST" action="{{ route('admin.billing.portal') }}">
                    @csrf
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                        Abrir Portal de Facturación (Stripe)
                    </button>
                </form>
            @endif
        </div>

        @if(request('checkout') === 'success')
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">
                ¡Suscripción confirmada! Tu cuenta y saldo de IA se activan automáticamente en unos segundos.
            </div>
        @endif
        @if(request('checkout') === 'canceled')
            <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl text-sm font-medium">
                El proceso de pago fue cancelado. Puedes reintentar cuando desees.
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm font-medium">{{ session('error') }}</div>
        @endif

        <!-- Estado Actual -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Estado de la cuenta</div>
                <div class="text-lg font-black text-slate-900 mt-1 uppercase">
                    {{ str_replace('_', ' ', $tenant->subscription_status ?? 'active') }}
                </div>
            </div>
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Plan actual</div>
                <div class="text-lg font-black text-slate-900 mt-1">
                    @if($tenant->billing_cycle === 'annual')
                        Plan Anual ($3,500 MXN/año)
                    @elseif($tenant->billing_cycle === 'monthly')
                        Plan Mensual ($350 MXN/mes)
                    @else
                        Sin suscripción vinculada
                    @endif
                </div>
            </div>
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Vigencia / Fin de prueba</div>
                <div class="text-lg font-black text-slate-900 mt-1">
                    @if($tenant->subscription_status === 'trialing' && $tenant->trial_ends_at)
                        Prueba hasta {{ $tenant->trial_ends_at->format('d/m/Y') }}
                    @elseif($tenant->subscription_ends_at)
                        Renueva el {{ $tenant->subscription_ends_at->format('d/m/Y') }}
                    @else
                        —
                    @endif
                </div>
            </div>
        </div>

        <!-- Selección de Plan si aún no tiene suscripción activa/trial -->
        @if(!in_array($tenant->subscription_status, ['active', 'trialing', 'internal'], true))
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase text-indigo-600">Sin plazos forzosos</span>
                        <h2 class="text-xl font-black text-slate-900 mt-1">Plan Mensual</h2>
                        <div class="mt-3 flex items-baseline gap-1">
                            <span class="text-3xl font-black text-slate-900">$350</span>
                            <span class="text-xs font-bold text-slate-500">MXN / mes</span>
                        </div>
                        <ul class="mt-4 space-y-2 text-xs text-slate-600">
                            <li>• {{ !$tenant->ai_trial_used ? '30 días gratis hoy + $10 MXN de IA para probar' : 'Activación inmediata' }}</li>
                            <li>• $50 MXN mensuales de saldo IA incluidos al renovar</li>
                            <li>• CMS IA, CRM, ChatBot, Catálogo WhatsApp y Blog</li>
                        </ul>
                    </div>
                    <form method="POST" action="{{ route('admin.billing.subscribe', 'monthly') }}" class="mt-6">
                        @csrf
                        <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                            {{ !$tenant->ai_trial_used ? 'Empezar 30 días gratis (Mensual)' : 'Contratar Plan Mensual' }}
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl border-2 border-indigo-600 p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">2 meses gratis + $150 MXN bono IA</span>
                        <h2 class="text-xl font-black text-slate-900 mt-2">Plan Anual</h2>
                        <div class="mt-3 flex items-baseline gap-1">
                            <span class="text-3xl font-black text-slate-900">$3,500</span>
                            <span class="text-xs font-bold text-slate-500">MXN / año ($291.66/mes)</span>
                        </div>
                        <ul class="mt-4 space-y-2 text-xs text-slate-600">
                            <li>• {{ !$tenant->ai_trial_used ? '30 días gratis hoy + $10 MXN de IA para probar' : 'Ahorro directo de $700 MXN al año' }}</li>
                            <li>• $50 MXN de saldo IA cada mes (12 ciclos)</li>
                            <li>• +$150 MXN de bono de bienvenida que nunca caduca</li>
                        </ul>
                    </div>
                    <form method="POST" action="{{ route('admin.billing.subscribe', 'annual') }}" class="mt-6">
                        @csrf
                        <button type="submit" class="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                            {{ !$tenant->ai_trial_used ? 'Empezar 30 días gratis (Anual)' : 'Contratar Plan Anual' }}
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>