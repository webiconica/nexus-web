<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900">Billetera de IA & Bolsas de Tokens</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Se consume primero tu saldo mensual incluido y, al agotarse, se utiliza automáticamente tu saldo de bolsas compradas (que nunca caduca).
                </p>
            </div>
            @if($tenant && $tenant->ai_cycle_renews_at && !$summary['is_unlimited'])
                <div class="px-4 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600">
                    Próximo reinicio mensual:
                    <strong class="text-slate-900">{{ $tenant->ai_cycle_renews_at->format('d/m/Y') }}</strong>
                </div>
            @endif
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">{{ session('success') }}</div>
        @endif
        @if(session('info'))
            <div class="bg-indigo-50 border border-indigo-200 text-indigo-800 px-4 py-3 rounded-xl text-sm font-medium">{{ session('info') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm font-medium">{{ session('error') }}</div>
        @endif

        <!-- Medidores de Saldo -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-slate-900 text-white p-6 rounded-2xl shadow-sm flex flex-col justify-between">
                <div class="text-xs uppercase font-bold tracking-wider text-slate-400">Saldo Total Disponible</div>
                @if($summary['is_unlimited'])
                    <div class="text-3xl font-black text-emerald-400 mt-2">Ilimitado</div>
                    <p class="text-xs text-slate-400 mt-2">Cuenta interna con consumo abierto.</p>
                @elseif($summary['key_source'] === 'byok')
                    <div class="text-3xl font-black text-emerald-400 mt-2">Llave Propia (BYOK)</div>
                    <p class="text-xs text-slate-400 mt-2">Consumo directo a tu API Key de Google.</p>
                @else
                    <div class="text-3xl font-black mt-2 {{ $summary['low_balance'] ? 'text-amber-400' : 'text-white' }}">
                        ${{ number_format($summary['total_balance_mxn'], 2) }} <span class="text-sm font-semibold text-slate-400">MXN</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-2">
                        @if($summary['total_balance_mxn'] <= 0)
                            Saldo agotado. Tu sitio web y CRM siguen activos; recarga una bolsa para reactivar la IA.
                        @else
                            Motor IA activo para ChatBot, Páginas, Blog y Catálogo.
                        @endif
                    </p>
                @endif
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs uppercase font-bold text-slate-500">Saldo Mensual Incluido</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700">1° en consumirse</span>
                </div>
                <div class="text-2xl font-black text-slate-900 mt-2">
                    ${{ number_format($summary['included_balance_mxn'], 2) }} <span class="text-xs font-semibold text-slate-400">MXN</span>
                </div>
                <p class="text-xs text-slate-500 mt-2">Se restablece cada ciclo de suscripción (no acumulable).</p>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs uppercase font-bold text-slate-500">Bolsas Acumuladas</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">No caduca</span>
                </div>
                <div class="text-2xl font-black text-emerald-700 mt-2">
                    ${{ number_format($summary['topup_balance_mxn'], 2) }} <span class="text-xs font-semibold text-slate-400">MXN</span>
                </div>
                <p class="text-xs text-slate-500 mt-2">Saldo de recargas únicas y bonos de bienvenida.</p>
            </div>
        </div>

        <!-- Bolsas de Recarga -->
        <div class="space-y-4">
            <h2 class="text-base font-bold text-slate-900">Recargar Bolsas de Tokens (Pago Único)</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach($packs as $pack)
                    <div class="bg-white rounded-2xl p-6 border {{ !empty($pack['featured']) ? 'border-indigo-500 ring-2 ring-indigo-100' : 'border-slate-200' }} shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-base font-black text-slate-900">{{ $pack['name'] }}</h3>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ !empty($pack['featured']) ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $pack['badge'] }}
                                </span>
                            </div>
                            <div class="mt-4 flex items-baseline gap-2">
                                <span class="text-3xl font-black text-slate-900">${{ number_format($pack['price_mxn'], 0) }}</span>
                                <span class="text-xs font-bold text-slate-500">MXN</span>
                            </div>
                            <div class="text-xs font-bold text-emerald-700 mt-1">
                                Recibes ${{ number_format($pack['credit_mxn'], 2) }} MXN en saldo IA
                            </div>
                            <p class="text-xs text-slate-500 mt-3">{{ $pack['description'] }}</p>
                        </div>

                        <form method="POST" action="{{ route('admin.ai-wallet.checkout', $pack['code']) }}" class="mt-6">
                            @csrf
                            <button type="submit"
                                    class="w-full py-2.5 px-4 rounded-xl font-bold text-xs transition {{ !empty($pack['featured']) ? 'bg-indigo-600 hover:bg-indigo-700 text-white' : 'bg-slate-900 hover:bg-slate-800 text-white' }}">
                                Comprar {{ $pack['name'] }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Consumo por Módulo (últimos 30 días) + Libro Contable -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <h2 class="text-sm font-bold text-slate-900">Consumo por Módulo (30 días)</h2>
                @forelse($usageByModule as $row)
                    <div class="flex items-center justify-between py-2 border-b border-slate-100 last:border-0 text-xs">
                        <div>
                            <div class="font-bold uppercase text-slate-800">{{ $row->module }}</div>
                            <div class="text-[11px] text-slate-400">{{ number_format($row->calls) }} llamadas · {{ number_format($row->total_tokens) }} tokens</div>
                        </div>
                        <div class="font-mono font-bold text-slate-900">${{ number_format($row->total_mxn, 2) }}</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Aún no hay consumo registrado en los últimos 30 días.</p>
                @endforelse
            </div>

            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Movimientos Recientes (Libro Contable)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                            <tr>
                                <th class="px-4 py-3 text-left">Fecha</th>
                                <th class="px-4 py-3 text-left">Movimiento</th>
                                <th class="px-4 py-3 text-left">Módulo</th>
                                <th class="px-4 py-3 text-right">Tokens</th>
                                <th class="px-4 py-3 text-right">Importe</th>
                                <th class="px-4 py-3 text-right">Saldo Final</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($transactions as $tx)
                                <tr>
                                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="font-bold text-slate-800">{{ $tx->description }}</span>
                                        <span class="block text-[10px] text-slate-400 uppercase">{{ $tx->type }} · {{ $tx->bucket }}</span>
                                    </td>
                                    <td class="px-4 py-3 uppercase text-slate-600">{{ $tx->module }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-slate-500">{{ number_format($tx->tokens_used) }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-bold {{ $tx->amount_mxn >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $tx->amount_mxn >= 0 ? '+' : '' }}${{ number_format($tx->amount_mxn, 4) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono text-slate-700">${{ number_format($tx->balance_after_mxn, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-slate-400">Sin movimientos registrados todavía.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($transactions->hasPages())
                    <div class="px-6 py-3 border-t border-slate-100">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>