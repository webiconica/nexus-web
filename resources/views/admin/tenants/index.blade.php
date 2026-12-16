<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <div>
            <h1 class="text-2xl font-black text-slate-900">Clientes & Cuentas Multi-Tenant</h1>
            <p class="text-sm text-slate-500 mt-1">Crea cuentas aisladas con su propia API Key, dominio personalizado, saldo de IA incluido, permiso BYOK y modo Solo Chat + CRM.</p>
        </div>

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

        <!-- Alta de Nuevo Cliente -->
        <form method="POST" action="{{ route('admin.tenants.store') }}" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            @csrf
            <h2 class="text-base font-bold text-slate-900">Dar de Alta Nuevo Cliente</h2>

            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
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
                    <select name="plan" class="w-full rounded-xl border-slate-300 text-sm font-bold">
                        <option value="emprendedor" {{ old('plan') === 'emprendedor' ? 'selected' : '' }}>Emprendedor ($499/mes · 350 chats)</option>
                        <option value="negocio" {{ old('plan', 'negocio') === 'negocio' ? 'selected' : '' }}>Negocio ($990/mes · 1,000 chats)</option>
                        <option value="pro" {{ old('plan') === 'pro' ? 'selected' : '' }}>Pro Omnicanal ($1,790/mes · 2,500 chats)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Límite Mensual Chats *</label>
                    <input type="number" name="monthly_chat_limit" value="{{ old('monthly_chat_limit', 1000) }}" required class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Saldo IA Inicial (MXN)</label>
                    <input type="number" step="0.01" min="0" name="ai_credit_limit_mxn" value="{{ old('ai_credit_limit_mxn', '20.00') }}" placeholder="Vacío = Ilimitado" class="w-full rounded-xl border-slate-300 text-sm">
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
                            <th class="px-4 py-3 text-left">Plan & Modo</th>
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
                            $isUnlimited   = $t->ai_credit_limit_mxn === null;
                            $limitMxn      = $isUnlimited ? null : (float) $t->ai_credit_limit_mxn;
                            $remainingMxn  = $isUnlimited ? null : max(0, $limitMxn - $spentMxn);
                            $percentUsed   = (!$isUnlimited && $limitMxn > 0) ? min(100, round(($spentMxn / $limitMxn) * 100, 1)) : ($isUnlimited ? 0 : 100);
                            $isExhausted   = !$isUnlimited && $remainingMxn <= 0;
                            $hasOwnKey     = isset($tenantsWithOwnKey[$t->id]);
                            $usingByok     = (bool) $t->ai_allow_byok && $hasOwnKey;
                        @endphp

                        <tbody x-data="{ editing: false }" class="divide-y divide-slate-100 border-b border-slate-100">
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-4 py-3 font-bold text-slate-900">
                                    #{{ $t->id }} — {{ $t->name }}
                                    <span class="block text-[10px] font-mono font-normal text-slate-400">{{ $t->slug }}</span>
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

                                <td class="px-4 py-3">
                                    <span class="uppercase font-bold text-indigo-700">{{ $t->plan }}</span>
                                    <span class="text-slate-500">({{ number_format($t->monthly_chat_limit) }}/mes)</span>
                                    <div class="mt-1">
                                        @if($t->crm_only_mode)
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">Solo CRM</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">Web + CRM</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3 min-w-[190px]">
                                    @if($usingByok)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                                            <i class="fa-solid fa-key"></i> Usando llave propia (BYOK)
                                        </span>
                                        <span class="block text-[10px] text-slate-500 mt-1">
                                            Bolsa plat.: {{ $isUnlimited ? 'Ilimitada' : '$' . number_format($remainingMxn, 2) . ' MXN' }}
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
                                            <span class="{{ $isExhausted ? 'text-rose-600' : 'text-slate-800' }}">
                                                ${{ number_format($remainingMxn, 2) }} disp.
                                            </span>
                                            <span class="text-slate-400 font-normal">
                                                de ${{ number_format($limitMxn, 2) }}
                                            </span>
                                        </div>
                                        <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1 overflow-hidden">
                                            <div class="h-1.5 rounded-full"
                                                 style="width: {{ $percentUsed }}%; background-color: {{ ($isExhausted || $percentUsed >= 85) ? '#e11d48' : '#10b981' }};"></div>
                                        </div>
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
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button type="button" @click="editing = !editing"
                                                class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold transition">
                                            <i class="fa-solid fa-pen-to-square mr-1"></i>
                                            <span x-text="editing ? 'Cerrar' : 'Editar'"></span>
                                        </button>

                                        @if($t->id !== 1)
                                            <form method="POST" action="{{ route('admin.tenants.toggle', $t) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 font-semibold text-slate-700 transition">
                                                    {{ $t->is_active ? 'Suspender' : 'Activar' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>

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
                                                <select name="plan" class="w-full rounded-xl border-slate-300 text-xs font-bold">
                                                    <option value="emprendedor" {{ $t->plan === 'emprendedor' ? 'selected' : '' }}>Emprendedor</option>
                                                    <option value="negocio" {{ $t->plan === 'negocio' ? 'selected' : '' }}>Negocio</option>
                                                    <option value="pro" {{ $t->plan === 'pro' ? 'selected' : '' }}>Pro Omnicanal</option>
                                                </select>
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
    </div>
</x-app-layout>