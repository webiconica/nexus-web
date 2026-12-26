@php
    $plans           = $plans ?? \App\Services\BillingConfigService::plans();
    $billingSettings = $billingSettings ?? \App\Services\BillingConfigService::settings();
@endphp

<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6"
         x-data="{
            handoverOpen: false,
            handoverTenantId: null,
            handoverTenantName: '',
            handoverMode: 'existing',
            selectedEmail: '',
            actionTemplate: '{{ route('admin.tenants.handover', ['tenant' => '__TENANT_ID__']) }}',
            openHandover(id, name) {
                this.handoverTenantId = id;
                this.handoverTenantName = name;
                this.handoverMode = 'existing';
                this.selectedEmail = '';
                this.handoverOpen = true;
            },
            get handoverAction() {
                return this.actionTemplate.replace('__TENANT_ID__', this.handoverTenantId || '');
            }
         }">

        <!-- Encabezado -->
        <div>
            <h1 class="text-2xl font-black text-slate-900">Clientes & Cuentas Multi-Tenant</h1>
            <p class="text-sm text-slate-500 mt-1">
                Administra planes, modalidades de cobro (Stripe / Manual), cuentas aisladas con su API Key, dominio personalizado, saldo de IA, permiso BYOK y modo Solo Chat + CRM.
            </p>
        </div>

        <!-- Alertas -->
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Control Global y por Plan de Modalidades de Cobro -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <form method="POST" action="{{ route('admin.tenants.billing-settings') }}" class="space-y-4">
                @csrf
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-black text-slate-900">Control de Modalidades de Cobro</h2>
                        <p class="text-xs text-slate-500">
                            Activa o desactiva Stripe y Cobro Manual de forma global o individual por plan. Los planes sin IA ($649 y $999) operan únicamente en ciclo anual.
                        </p>
                    </div>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition shrink-0">
                        Guardar interruptores
                    </button>
                </div>

                <div class="flex flex-wrap gap-6 pt-3 border-t border-slate-100 text-xs font-bold text-slate-700">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox"
                               name="stripe_enabled"
                               value="1"
                               @checked($billingSettings['stripe_enabled'] ?? true)
                               class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        Cobro Automático con Stripe (Global)
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox"
                               name="manual_enabled"
                               value="1"
                               @checked($billingSettings['manual_enabled'] ?? true)
                               class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                        Cobro Manual / SPEI (Global)
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 pt-2">
                    @foreach($plans as $code => $plan)
                        @php
                            $pm = $billingSettings['plans'][$code] ?? ['stripe' => true, 'manual' => true];
                        @endphp
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black text-slate-900">{{ $plan['name'] }}</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ !empty($plan['includes_ai']) ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-200 text-slate-700' }}">
                                    {{ !empty($plan['includes_ai']) ? 'Con IA' : 'Sin IA' }}
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500">
                                ${{ number_format($plan['price_mxn'], 0) }} MXN / {{ $plan['billing_cycle'] === 'annual' ? 'año' : 'mes' }}
                            </div>
                            <div class="flex items-center gap-4 pt-1 text-[11px] font-semibold text-slate-700">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox"
                                           name="plan_methods[{{ $code }}][stripe]"
                                           value="1"
                                           @checked(!empty($pm['stripe']))
                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    Stripe
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox"
                                           name="plan_methods[{{ $code }}][manual]"
                                           value="1"
                                           @checked(!empty($pm['manual']))
                                           class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                                    Manual
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </form>
        </div>

        <!-- Alta de Nuevo Cliente -->
        <form method="POST" action="{{ route('admin.tenants.store') }}" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            @csrf
            <h2 class="text-base font-bold text-slate-900">Dar de Alta Nuevo Cliente</h2>

            <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nombre del Negocio *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Ej. Clínica Bella" class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Dominio Propio (Opcional)</label>
                    <input type="text" name="custom_domain" value="{{ old('custom_domain') }}" placeholder="Ej. clinicabella.com" class="w-full rounded-xl border-slate-300 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Plan Contratado *</label>
                    <select name="plan_code" required class="w-full rounded-xl border-slate-300 text-sm font-bold">
                        @foreach($plans as $code => $plan)
                            <option value="{{ $code }}" @selected(old('plan_code', 'presencia_anual') === $code)>
                                {{ $plan['name'] }} (${{ number_format($plan['price_mxn'], 0) }}/{{ $plan['billing_cycle'] === 'annual' ? 'año' : 'mes' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Modalidad de Cobro *</label>
                    <select name="billing_mode" required class="w-full rounded-xl border-slate-300 text-sm font-bold">
                        <option value="manual" @selected(old('billing_mode', 'manual') === 'manual')>Manual (Activar ahora)</option>
                        <option value="stripe" @selected(old('billing_mode') === 'stripe')>Stripe (Pendiente pago)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Límite Mensual Chats *</label>
                    <input type="number" name="monthly_chat_limit" value="{{ old('monthly_chat_limit', 1000) }}" required class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Saldo IA Inicial (MXN)</label>
                    <input type="number" step="0.01" min="0" name="ai_credit_limit_mxn" value="{{ old('ai_credit_limit_mxn', '0.00') }}" placeholder="Vacío = Ilimitado" class="w-full rounded-xl border-slate-300 text-sm">
                    <span class="text-[10px] text-slate-400">Vacío = Ilimitado · 0 = Sin bolsa</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nombre Administrador Cliente *</label>
                    <input type="text" name="admin_name" value="{{ old('admin_name') }}" required class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Correo Acceso Panel *</label>
                    <input type="email" name="admin_email" value="{{ old('admin_email') }}" required class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Contraseña Inicial *</label>
                    <input type="text" name="admin_password" required class="w-full rounded-xl border-slate-300 text-sm">
                </div>
            </div>

            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pt-2">
                <div class="flex flex-wrap items-center gap-5">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="hidden" name="crm_only_mode" value="0">
                        <input type="checkbox" name="crm_only_mode" value="1" {{ old('crm_only_mode') == '1' ? 'checked' : '' }} class="rounded text-indigo-600">
                        Activar «Modo Solo Chat + CRM»
                    </label>

                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="hidden" name="ai_allow_byok" value="0">
                        <input type="checkbox" name="ai_allow_byok" value="1" {{ old('ai_allow_byok', '1') == '1' ? 'checked' : '' }} class="rounded text-emerald-600">
                        Permitir llave propia de Gemini (BYOK)
                    </label>
                </div>

                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-sm transition shrink-0">
                    Crear Cliente y Generar API Key
                </button>
            </div>
        </form>

        <!-- Listado y Edición Rápida de Clientes -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 uppercase font-bold text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">ID / Negocio</th>
                            <th class="px-4 py-3 text-left">Dominio / Vista Previa</th>
                            <th class="px-4 py-3 text-left">Plan & Cobro</th>
                            <th class="px-4 py-3 text-left">Saldo IA / BYOK</th>
                            <th class="px-4 py-3 text-left">API Key</th>
                            <th class="px-4 py-3 text-center">Estado</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>

                    @foreach($tenants as $t)
                        @php
                            $siteUrl = !empty($t->custom_domain)
                                ? 'https://' . $t->custom_domain
                                : ($t->id === 1 ? url('/') : route('tenant.preview.home', $t->slug));

                            $usageRow      = $platformUsageByTenant[$t->id] ?? null;
                            $spentMxn      = (float) ($usageRow->spent_mxn ?? 0);
                            $totalTokens   = (int) ($usageRow->total_tokens ?? 0);
                            $isUnlimited   = (bool) $t->ai_unlimited;
                            $walletTotal   = method_exists($t, 'aiTotalBalanceMxn') ? (float) $t->aiTotalBalanceMxn() : 0.0;
                            $limitMxn      = $isUnlimited ? null : (float) ($t->ai_credit_limit_mxn ?? 0);
                            $remainingMxn  = $isUnlimited ? null : max(0, $limitMxn - $spentMxn);
                            $percentUsed   = (!$isUnlimited && $limitMxn > 0) ? min(100, round(($spentMxn / $limitMxn) * 100, 1)) : ($isUnlimited ? 0 : 100);
                            $isExhausted   = !$isUnlimited && $walletTotal <= 0 && $remainingMxn <= 0;
                            $hasOwnKey     = isset($tenantsWithOwnKey[$t->id]);
                            $usingByok     = (bool) $t->ai_allow_byok && $hasOwnKey;
                            $siteOwners    = ($ownersByTenant ?? collect())->get($t->id, collect());
                            $billingMode   = $t->billing_mode ?: ($t->id === 1 ? 'internal' : 'stripe');
                            $planLabel     = !empty($t->plan_code) ? $t->planName() : ucfirst((string) $t->plan);
                        @endphp

                        <tbody x-data="{ editing: false, openPay: false, openBilling: false }" class="divide-y divide-slate-100 border-b border-slate-100">
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-4 py-3 font-bold text-slate-900">
                                    #{{ $t->id }} — {{ $t->name }}
                                    <span class="block text-[10px] font-mono font-normal text-slate-400">{{ $t->slug }}</span>

                                    @if($siteOwners->isNotEmpty())
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @foreach($siteOwners as $owner)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-medium">
                                                    <i class="fa-regular fa-user text-[9px] text-slate-400"></i> {{ $owner->email }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>

                                <td class="px-4 py-3">
                                    @if(!empty($t->custom_domain))
                                        <a href="{{ $siteUrl }}" target="_blank" class="inline-flex items-center gap-1.5 font-mono font-bold text-indigo-600 hover:underline">
                                            {{ $t->custom_domain }} <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                        </a>
                                    @else
                                        <a href="{{ $siteUrl }}" target="_blank" class="inline-flex items-center gap-1.5 text-slate-500 hover:text-indigo-600 hover:underline">
                                            <span>Sin dominio propio (Vista previa)</span> <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                        </a>
                                    @endif
                                </td>

                                <td class="px-4 py-3 min-w-[190px]">
                                    <div class="font-bold text-indigo-700 leading-tight">{{ $planLabel }}</div>
                                    <div class="text-[10px] text-slate-500 mt-0.5">
                                        {{ number_format($t->monthly_chat_limit) }} chats/mes
                                        @if($t->subscription_ends_at)
                                            · Vence {{ $t->subscription_ends_at->format('d/m/Y') }}
                                        @elseif($t->subscription_status === 'trialing' && $t->trial_ends_at)
                                            · Prueba hasta {{ $t->trial_ends_at->format('d/m/Y') }}
                                        @endif
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                        @if($billingMode === 'manual')
                                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Manual</span>
                                        @elseif($billingMode === 'internal')
                                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">Interna</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 text-[10px] font-bold">Stripe</span>
                                        @endif

                                        @if($t->crm_only_mode)
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">Solo CRM</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-semibold">Web + CRM</span>
                                        @endif

                                        @if($t->subscription_status === 'past_due')
                                            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Pago vencido</span>
                                        @elseif($t->subscription_status === 'pending_checkout')
                                            <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-bold">Pendiente pago</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3 min-w-[200px]">
                                    @if($usingByok)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                                            <i class="fa-solid fa-key"></i> Usando llave propia (BYOK)
                                        </span>
                                        <span class="block text-[10px] text-slate-500 mt-1">
                                            Billetera: {{ $isUnlimited ? 'Ilimitada' : '$' . number_format($walletTotal, 2) . ' MXN' }}
                                        </span>
                                    @elseif($isUnlimited)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 font-bold text-[10px]">
                                            <i class="fa-solid fa-infinity"></i> Ilimitado (Plataforma)
                                        </span>
                                        <span class="block text-[10px] text-slate-500 mt-1">
                                            Gastado: ${{ number_format($spentMxn, 2) }} MXN · {{ number_format($totalTokens) }} tok
                                        </span>
                                    @else
                                        <div class="flex items-center justify-between text-[11px] font-bold">
                                            <span class="{{ $isExhausted ? 'text-rose-600' : 'text-emerald-700' }}">
                                                Billetera: ${{ number_format($walletTotal, 2) }}
                                            </span>
                                            @if($limitMxn > 0)
                                                <span class="text-slate-400 font-normal">
                                                    Tope ${{ number_format($limitMxn, 2) }}
                                                </span>
                                            @endif
                                        </div>
                                        @if($limitMxn > 0)
                                            <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1 overflow-hidden">
                                                <div class="h-1.5 rounded-full"
                                                     style="width: {{ $percentUsed }}%; background-color: {{ ($isExhausted || $percentUsed >= 85) ? '#e11d48' : '#10b981' }};"></div>
                                            </div>
                                        @endif
                                        <div class="flex items-center justify-between text-[10px] text-slate-500 mt-1">
                                            <span>Gastado: ${{ number_format($spentMxn, 2) }}</span>
                                            @if($t->ai_allow_byok)
                                                <span class="text-emerald-700 font-semibold">BYOK: Sí</span>
                                            @else
                                                <span class="text-slate-400 font-semibold">BYOK: No</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <td class="px-4 py-3 font-mono text-[11px] select-all text-slate-600">{{ $t->api_key }}</td>

                                <td class="px-4 py-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full font-bold {{ $t->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $t->is_active ? 'Activo' : 'Suspendido' }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @if($t->id !== 1)
                                            <button type="button"
                                                    @click="openPay = !openPay; openBilling = false; editing = false"
                                                    class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition"
                                                    title="Registrar pago manual (+1 mes o +1 año)">
                                                + Pago
                                            </button>

                                            <button type="button"
                                                    @click="openBilling = !openBilling; openPay = false; editing = false"
                                                    class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-[11px] transition"
                                                    title="Cambiar plan, modo de cobro y permisos Stripe/Manual">
                                                Cobro
                                            </button>

                                            <button type="button"
                                                    @click="openHandover({{ $t->id }}, @js($t->name))"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[11px] transition"
                                                    title="Ceder este sitio a la cuenta de un cliente">
                                                <i class="fa-solid fa-share-from-square"></i> Ceder
                                            </button>
                                        @endif

                                        <button type="button"
                                                @click="editing = !editing; openPay = false; openBilling = false"
                                                class="px-2.5 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px] transition">
                                            <i class="fa-solid fa-pen-to-square mr-1"></i>
                                            <span x-text="editing ? 'Cerrar' : 'Editar'"></span>
                                        </button>

                                        @if($t->id !== 1)
                                            <form method="POST" action="{{ route('admin.tenants.toggle', $t) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 font-semibold text-slate-700 text-[11px] transition">
                                                    {{ $t->is_active ? 'Suspender' : 'Activar' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            @if($t->id !== 1)
                                <!-- Fila Desplegable: Registrar Pago Manual -->
                                <tr x-show="openPay" x-transition style="display: none;" class="bg-emerald-50/70">
                                    <td colspan="7" class="px-6 py-4">
                                        <form method="POST" action="{{ route('admin.tenants.manual-payment', $t) }}" class="space-y-3">
                                            @csrf
                                            <div class="flex items-center justify-between">
                                                <div>
                                                    <h3 class="text-xs font-black text-emerald-900 uppercase">
                                                        Registrar Pago Manual — {{ $t->name }}
                                                    </h3>
                                                    <p class="text-[11px] text-emerald-700">
                                                        Extiende automáticamente +1 mes o +1 año según el plan seleccionado y activa la cuenta.
                                                    </p>
                                                </div>
                                                <button type="button" @click="openPay = false" class="text-emerald-700 hover:text-emerald-900 text-xs font-bold">
                                                    Cerrar
                                                </button>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-6 gap-2.5">
                                                <select name="plan_code" class="sm:col-span-2 rounded-xl border-emerald-300 bg-white text-xs font-semibold">
                                                    @foreach($plans as $code => $plan)
                                                        <option value="{{ $code }}" @selected($t->plan_code === $code)>
                                                            {{ $plan['name'] }} (${{ number_format($plan['price_mxn'], 0) }}/{{ $plan['billing_cycle'] === 'annual' ? 'año' : 'mes' }})
                                                        </option>
                                                    @endforeach
                                                </select>

                                                <input type="number"
                                                       step="0.01"
                                                       min="0"
                                                       name="amount_mxn"
                                                       placeholder="Monto (vacío = precio plan)"
                                                       class="rounded-xl border-emerald-300 bg-white text-xs">

                                                <select name="payment_method" class="rounded-xl border-emerald-300 bg-white text-xs">
                                                    <option value="spei">SPEI</option>
                                                    <option value="transferencia">Transferencia</option>
                                                    <option value="deposito">Depósito</option>
                                                    <option value="efectivo">Efectivo</option>
                                                    <option value="otro">Otro</option>
                                                </select>

                                                <input type="text"
                                                       name="reference"
                                                       placeholder="Folio / Referencia"
                                                       class="rounded-xl border-emerald-300 bg-white text-xs">

                                                <button type="submit"
                                                        class="rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs px-3 py-2 shadow-sm transition">
                                                    Aplicar y Activar
                                                </button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Fila Desplegable: Plan Comercial y Permisos de Cobro -->
                                <tr x-show="openBilling" x-transition style="display: none;" class="bg-amber-50/60">
                                    <td colspan="7" class="px-6 py-4">
                                        <form method="POST" action="{{ route('admin.tenants.billing-config', $t) }}" class="space-y-3">
                                            @csrf
                                            @method('PATCH')
                                            <div class="flex items-center justify-between">
                                                <div>
                                                    <h3 class="text-xs font-black text-amber-900 uppercase">
                                                        Plan Comercial y Modalidad de Cobro — {{ $t->name }}
                                                    </h3>
                                                    <p class="text-[11px] text-amber-800">
                                                        Define su plan activo, si cobra por Stripe o Manual, y excepciones individuales sobre los interruptores globales.
                                                    </p>
                                                </div>
                                                <button type="button" @click="openBilling = false" class="text-amber-800 hover:text-amber-950 text-xs font-bold">
                                                    Cerrar
                                                </button>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-6 gap-2.5">
                                                <select name="plan_code" class="sm:col-span-2 rounded-xl border-amber-300 bg-white text-xs font-semibold">
                                                    @foreach($plans as $code => $plan)
                                                        <option value="{{ $code }}" @selected($t->plan_code === $code)>
                                                            {{ $plan['name'] }} (${{ number_format($plan['price_mxn'], 0) }}/{{ $plan['billing_cycle'] === 'annual' ? 'año' : 'mes' }})
                                                        </option>
                                                    @endforeach
                                                </select>

                                                <select name="billing_mode" class="rounded-xl border-amber-300 bg-white text-xs">
                                                    <option value="stripe" @selected($t->billing_mode === 'stripe')>Modo: Stripe</option>
                                                    <option value="manual" @selected($t->billing_mode === 'manual')>Modo: Manual</option>
                                                </select>

                                                <select name="allow_stripe_billing" class="rounded-xl border-amber-300 bg-white text-xs" title="Permitir Stripe">
                                                    <option value="inherit" @selected($t->allow_stripe_billing === null)>Stripe: Heredar</option>
                                                    <option value="1" @selected($t->allow_stripe_billing === true)>Stripe: Forzar ON</option>
                                                    <option value="0" @selected($t->allow_stripe_billing === false)>Stripe: Forzar OFF</option>
                                                </select>

                                                <select name="allow_manual_billing" class="rounded-xl border-amber-300 bg-white text-xs" title="Permitir Manual">
                                                    <option value="inherit" @selected($t->allow_manual_billing === null)>Manual: Heredar</option>
                                                    <option value="1" @selected($t->allow_manual_billing === true)>Manual: Forzar ON</option>
                                                    <option value="0" @selected($t->allow_manual_billing === false)>Manual: Forzar OFF</option>
                                                </select>

                                                <button type="submit"
                                                        class="rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-3 py-2 shadow-sm transition">
                                                    Guardar Cobro
                                                </button>
                                            </div>

                                            <div>
                                                <input type="text"
                                                       name="manual_billing_notes"
                                                       value="{{ $t->manual_billing_notes }}"
                                                       placeholder="Notas internas de facturación / acuerdos con el cliente (opcional)"
                                                       class="w-full rounded-xl border-amber-200 bg-white text-xs">
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif

                            <!-- Fila Desplegable de Edición y Recarga de Saldo IA -->
                            <tr x-show="editing" x-transition style="display: none;" class="bg-slate-50/90">
                                <td colspan="7" class="px-6 py-5 space-y-5">
                                    <form method="POST" action="{{ route('admin.tenants.update', $t) }}" class="space-y-4">
                                        @csrf
                                        @method('PUT')

                                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Nombre del Negocio *</label>
                                                <input type="text" name="name" value="{{ $t->name }}" required class="w-full rounded-xl border-slate-300 text-xs">
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Dominio Personalizado</label>
                                                <input type="text" name="custom_domain" value="{{ $t->custom_domain }}" placeholder="Ej. cliente.com" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Plan Contratado *</label>
                                                @if($t->id === 1)
                                                    <input type="text" value="Cuenta Interna" disabled class="w-full rounded-xl border-slate-200 bg-slate-100 text-slate-500 text-xs font-bold">
                                                @else
                                                    <select name="plan_code" required class="w-full rounded-xl border-slate-300 text-xs font-bold">
                                                        @foreach($plans as $code => $plan)
                                                            <option value="{{ $code }}" @selected($t->plan_code === $code)>
                                                                {{ $plan['name'] }} (${{ number_format($plan['price_mxn'], 0) }}/{{ $plan['billing_cycle'] === 'annual' ? 'año' : 'mes' }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Límite Mensual Chats *</label>
                                                <input type="number" name="monthly_chat_limit" value="{{ $t->monthly_chat_limit }}" required class="w-full rounded-xl border-slate-300 text-xs">
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Tope Saldo IA (MXN)</label>
                                                <input type="number" step="0.01" min="0" name="ai_credit_limit_mxn"
                                                       value="{{ $t->ai_credit_limit_mxn !== null ? number_format((float) $t->ai_credit_limit_mxn, 2, '.', '') : '' }}"
                                                       placeholder="Vacío = Ilimitado"
                                                       class="w-full rounded-xl border-slate-300 text-xs">
                                            </div>
                                        </div>

                                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-1">
                                            <div class="flex flex-wrap items-center gap-5">
                                                @if($t->id !== 1)
                                                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                                                        <input type="hidden" name="crm_only_mode" value="0">
                                                        <input type="checkbox" name="crm_only_mode" value="1" {{ $t->crm_only_mode ? 'checked' : '' }} class="rounded text-indigo-600">
                                                        Modo Solo Chat + CRM
                                                    </label>
                                                @else
                                                    <span class="text-[11px] text-slate-500">El Tenant principal conserva siempre acceso completo a todos los módulos.</span>
                                                @endif

                                                <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                                                    <input type="hidden" name="ai_allow_byok" value="0">
                                                    <input type="checkbox" name="ai_allow_byok" value="1" {{ $t->ai_allow_byok ? 'checked' : '' }} class="rounded text-emerald-600">
                                                    Permitir llave propia de Gemini (BYOK)
                                                </label>
                                            </div>

                                            <div class="flex items-center gap-2">
                                                <button type="button" @click="editing = false" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs">
                                                    Cancelar
                                                </button>
                                                <button type="submit" class="px-5 py-2 rounded-xl bg-brandDark hover:bg-brandLight text-white font-bold text-xs shadow-sm transition">
                                                    Guardar Cambios
                                                </button>
                                            </div>
                                        </div>
                                    </form>

                                    <!-- Barra Independiente de Recarga Rápida y Reinicio de Consumo -->
                                    <div class="pt-4 border-t border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-[11px] font-bold uppercase text-slate-600 mr-1">
                                                <i class="fa-solid fa-bolt text-amber-500 mr-1"></i> Recarga Rápida de Saldo IA:
                                            </span>

                                            @if(!$isUnlimited)
                                                @foreach([20, 50, 100] as $preset)
                                                    <form method="POST" action="{{ route('admin.tenants.ai-topup', $t) }}" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="amount_mxn" value="{{ $preset }}">
                                                        <button type="submit"
                                                                class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 font-bold text-xs transition">
                                                            +${{ $preset }} MXN
                                                        </button>
                                                    </form>
                                                @endforeach

                                                <form method="POST" action="{{ route('admin.tenants.ai-topup', $t) }}" class="inline-flex items-center gap-1.5">
                                                    @csrf
                                                    <input type="number" step="1" min="1" name="amount_mxn" required placeholder="Otro monto"
                                                           class="w-28 rounded-lg border-slate-300 text-xs py-1">
                                                    <button type="submit"
                                                            class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition">
                                                        Acreditar
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs text-slate-500">Este cliente opera en modo Ilimitado. Define un tope arriba si deseas asignarle bolsa.</span>
                                            @endif
                                        </div>

                                        <form method="POST" action="{{ route('admin.tenants.ai-reset', $t) }}"
                                              onsubmit="return confirm('¿Reiniciar a $0.00 MXN el consumo de IA en plataforma de {{ addslashes($t->name) }}?');">
                                            @csrf
                                            <button type="submit"
                                                    class="px-3.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs transition">
                                                <i class="fa-solid fa-rotate-left mr-1"></i> Reiniciar Consumo Plataforma (${{ number_format($spentMxn, 2) }})
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    @endforeach
                </table>
            </div>
        </div>

        {{-- MODAL: CEDER SITIO A CLIENTE --}}
        @php $availableClients = $clientUsers ?? collect(); @endphp
        <div x-show="handoverOpen"
             x-transition.opacity
             style="display: none;"
             @click.self="handoverOpen = false"
             @keydown.escape.window="handoverOpen = false"
             class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/70 backdrop-blur-sm p-4">

            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden border border-slate-100">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <span class="block text-[10px] font-bold uppercase tracking-widest text-indigo-600">
                            Transferencia de Control
                        </span>
                        <h3 class="text-base font-bold text-slate-900">
                            Ceder sitio: <span x-text="handoverTenantName" class="text-indigo-700"></span>
                        </h3>
                    </div>
                    <button type="button" @click="handoverOpen = false"
                            class="text-slate-400 hover:text-rose-500 transition text-xl px-1">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form method="POST" :action="handoverAction" class="p-6 space-y-5">
                    @csrf

                    <p class="text-xs text-slate-600 leading-relaxed">
                        El cliente podrá administrar este sitio desde su propia cuenta en el selector <strong>Sitio Activo</strong>. Tú conservarás acceso como Super Admin.
                    </p>

                    {{-- Selector de modo --}}
                    <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl">
                        <button type="button"
                                @click="handoverMode = 'existing'"
                                :class="handoverMode === 'existing' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                class="py-2 px-3 rounded-lg text-xs font-bold transition">
                            <i class="fa-solid fa-user-check mr-1"></i> Cliente existente
                        </button>
                        <button type="button"
                                @click="handoverMode = 'new'; selectedEmail = ''"
                                :class="handoverMode === 'new' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                class="py-2 px-3 rounded-lg text-xs font-bold transition">
                            <i class="fa-solid fa-user-plus mr-1"></i> Crear cuenta nueva
                        </button>
                    </div>

                    {{-- MODO 1: Cliente existente --}}
                    <div x-show="handoverMode === 'existing'" class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1.5">
                                Selecciona la cuenta del cliente *
                            </label>
                            <select name="client_email"
                                    x-model="selectedEmail"
                                    :disabled="handoverMode !== 'existing'"
                                    :required="handoverMode === 'existing'"
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">-- Elige un cliente registrado --</option>
                                @foreach($availableClients as $cUser)
                                    <option value="{{ $cUser->email }}">
                                        {{ $cUser->name }} ({{ $cUser->email }})
                                    </option>
                                @endforeach
                            </select>
                            @if($availableClients->isEmpty())
                                <p class="text-[11px] text-amber-600 mt-1">
                                    Aún no hay cuentas de clientes registradas. Usa la pestaña «Crear cuenta nueva».
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- MODO 2: Crear cuenta nueva --}}
                    <div x-show="handoverMode === 'new'" style="display: none;" class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">
                                Nombre del cliente *
                            </label>
                            <input type="text" name="client_name"
                                   :disabled="handoverMode !== 'new'"
                                   :required="handoverMode === 'new'"
                                   placeholder="Ej. María López"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">
                                Correo de acceso *
                            </label>
                            <input type="email" name="client_email"
                                   :disabled="handoverMode !== 'new'"
                                   :required="handoverMode === 'new'"
                                   placeholder="cliente@negocio.com"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">
                                Contraseña inicial (mín. 8 caracteres) *
                            </label>
                            <input type="password" name="client_password"
                                   minlength="8"
                                   :disabled="handoverMode !== 'new'"
                                   :required="handoverMode === 'new'"
                                   placeholder="••••••••"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                        <input type="hidden" name="set_as_primary" value="0">
                        <input type="checkbox" name="set_as_primary" value="1" checked
                               class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500">
                        <span class="text-xs text-slate-700 leading-snug">
                            <strong>Marcar como sitio principal del cliente</strong>
                            <span class="block text-[11px] text-slate-500">
                                Al iniciar sesión abrirá directamente este sitio por defecto.
                            </span>
                        </span>
                    </label>

                    <div class="pt-2 flex items-center justify-end gap-3 border-t border-slate-100">
                        <button type="button" @click="handoverOpen = false"
                                class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold shadow-md transition flex items-center gap-1.5">
                            <i class="fa-solid fa-paper-plane"></i> Ceder Sitio
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>