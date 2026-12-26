@if(!empty($aiStatusBar))
    @php
        $ai = $aiStatusBar;
        $barColor = $ai['active_bucket'] === 'empty' || $ai['included_pct'] >= 90
            ? 'bg-rose-500'
            : ($ai['included_pct'] >= 75 ? 'bg-amber-500' : 'bg-indigo-600');
    @endphp

    <a href="{{ route('admin.ai-wallet.index') }}"
       class="block mx-3 mb-2 p-3 rounded-xl border transition group
       {{ $ai['active_bucket'] === 'empty'
            ? 'bg-rose-50 border-rose-200 hover:border-rose-300'
            : ($ai['is_low']
                ? 'bg-amber-50/70 border-amber-200 hover:border-amber-300'
                : 'bg-slate-50 border-slate-200 hover:border-indigo-300') }}">

        {{-- Encabezado --}}
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider
                {{ $ai['active_bucket'] === 'empty' ? 'text-rose-700' : 'text-slate-600' }}">
                <i class="fa-solid fa-wand-magic-sparkles text-[10px]
                    {{ !$ai['ai_enabled'] ? 'text-slate-400' : ($ai['active_bucket'] === 'empty' ? 'text-rose-500' : 'text-indigo-600') }}"></i>
                Estado IA
            </span>

            @if(!$ai['ai_enabled'])
                <span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 text-[9px] font-bold uppercase">Apagada</span>
            @elseif($ai['mode'] === 'unlimited')
                <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[9px] font-bold uppercase">
                    <i class="fa-solid fa-infinity mr-0.5"></i> Ilimitado
                </span>
            @elseif($ai['mode'] === 'byok')
                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[9px] font-bold uppercase">
                    <i class="fa-solid fa-key mr-0.5"></i> BYOK
                </span>
            @elseif($ai['active_bucket'] === 'empty')
                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-bold uppercase">Agotado</span>
            @elseif($ai['active_bucket'] === 'topup')
                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[9px] font-bold uppercase">Usando Bolsa</span>
            @else
                <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[9px] font-bold uppercase">Plan Mensual</span>
            @endif
        </div>

        {{-- Cuerpo según modo --}}
        @if(in_array($ai['mode'], ['unlimited', 'byok'], true))
            <div class="flex items-baseline justify-between text-xs tabular-nums">
                <span class="text-slate-500 text-[11px]">Gasto este mes</span>
                <span class="font-black text-slate-900">${{ number_format($ai['spent_month_mxn'], 2) }} <span class="text-[10px] font-semibold text-slate-400">MXN</span></span>
            </div>
        @else
            {{-- Bloque 1: Saldo Mensual Incluido --}}
            <div class="space-y-1">
                <div class="flex items-center justify-between text-[11px] tabular-nums">
                    <span class="text-slate-600 font-medium">
                        Mes · Gastado <strong class="text-slate-900">${{ number_format($ai['included_spent'], 2) }}</strong>
                    </span>
                    <span class="text-[10px] text-slate-400">/ ${{ number_format($ai['included_limit'], 2) }}</span>
                </div>

                <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                    <div class="h-1.5 rounded-full transition-all duration-300 {{ $barColor }}"
                         style="width: {{ $ai['included_pct'] }}%"></div>
                </div>

                <div class="flex items-center justify-between text-[10px] text-slate-400 tabular-nums">
                    <span>Disp. ${{ number_format($ai['included_balance'], 2) }}</span>
                    @if($ai['renews_at'])
                        <span>Reinicia {{ $ai['renews_at'] }}</span>
                    @endif
                </div>
            </div>

            {{-- Bloque 2: Bolsa Extra (no caduca) --}}
            <div class="mt-2 pt-2 border-t border-slate-200/70 flex items-center justify-between text-[11px] tabular-nums">
                <div class="min-w-0">
                    <span class="block text-slate-600 font-medium">
                        Bolsa · <strong class="{{ $ai['topup_balance'] > 0 ? 'text-emerald-700' : 'text-slate-400' }}">${{ number_format($ai['topup_balance'], 2) }}</strong>
                    </span>
                    @if($ai['topup_spent'] > 0)
                        <span class="block text-[10px] text-slate-500">
                            Gastado: ${{ number_format($ai['topup_spent'], 2) }}
                        </span>
                    @endif
                </div>

                <span class="text-[10px] font-bold shrink-0 group-hover:underline
                    {{ $ai['active_bucket'] === 'empty' ? 'text-rose-600' : 'text-indigo-600' }}">
                    {{ $ai['active_bucket'] === 'empty' ? 'Recargar →' : 'Ver saldo →' }}
                </span>
            </div>
        @endif
    </a>
@endif