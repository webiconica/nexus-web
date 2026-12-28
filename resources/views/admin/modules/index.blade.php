<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 tracking-tight">
                    <i class="fa-solid fa-puzzle-piece text-indigo-600 mr-2"></i>
                    Módulos y Herramientas
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Activa u oculta botones del menú para mantener limpio tu panel, o agrega soluciones especializadas para <strong>{{ $tenant->name }}</strong>.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2">
                <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}
            </div>
        @endif

        {{-- SECCIÓN 1: MÓDULOS BASE (ENCENDER / OCULTAR) --}}
        <section class="space-y-4">
            <div>
                <h3 class="text-lg font-bold text-gray-900">Módulos del Sitio</h3>
                <p class="text-xs text-gray-500">Si ocultas un módulo, tus datos no se borran; simplemente desaparece del menú y de las rutas públicas hasta que vuelvas a encenderlo.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach($coreModules as $mod)
                    <div class="bg-white rounded-2xl border {{ $mod['is_enabled'] ? 'border-indigo-200 shadow-sm' : 'border-gray-200 opacity-85' }} p-5 flex items-start justify-between gap-4 transition">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 {{ $mod['is_enabled'] ? 'bg-indigo-50 text-indigo-600' : 'bg-gray-100 text-gray-400' }}">
                                <i class="{{ $mod['icon'] }} text-xl"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h4 class="font-bold text-gray-900 text-base">{{ $mod['name'] }}</h4>
                                    @if($mod['locked_by_plan'])
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-amber-100 text-amber-800">
                                            Requiere Upgrade
                                        </span>
                                    @elseif($mod['is_enabled'])
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-emerald-100 text-emerald-700">
                                            Activo
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-gray-100 text-gray-600">
                                            Oculto
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-500 mt-1 leading-relaxed">{{ $mod['description'] }}</p>
                            </div>
                        </div>

                        <div class="shrink-0">
                            @if($mod['locked_by_plan'])
                                <a href="{{ route('admin.billing.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition">
                                    <i class="fa-solid fa-crown"></i> Mejorar Plan
                                </a>
                            @else
                                <form method="POST" action="{{ route('admin.modules.toggle', $mod['key']) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="enabled" value="{{ $mod['is_enabled'] ? '0' : '1' }}">
                                    <button type="submit"
                                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition border {{ $mod['is_enabled'] ? 'bg-white hover:bg-red-50 text-gray-700 hover:text-red-700 border-gray-300' : 'bg-indigo-600 hover:bg-indigo-700 text-white border-indigo-600' }}">
                                        {{ $mod['is_enabled'] ? 'Ocultar' : 'Activar' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- SECCIÓN 2: TIENDA DE HERRAMIENTAS VERTICALES (ADD-ONS) --}}
        <section class="space-y-4">
            <div>
                <h3 class="text-lg font-bold text-gray-900">Tienda de Herramientas Verticales</h3>
                <p class="text-xs text-gray-500">Soluciones especializadas por giro de negocio. Solo se cargan en los sitios que las contratan.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach($addons as $addon)
                    <div class="bg-white rounded-2xl border border-gray-200 p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="w-11 h-11 rounded-xl bg-slate-900 text-white flex items-center justify-center">
                                    <i class="{{ $addon['icon'] }} text-lg"></i>
                                </div>
                                @if($addon['is_purchased'])
                                    <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-full bg-emerald-100 text-emerald-700">
                                        Licencia Activa
                                    </span>
                                @elseif(!empty($addon['coming_soon']))
                                    <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded-full bg-indigo-50 text-indigo-700">
                                        Próximamente
                                    </span>
                                @endif
                            </div>

                            <div>
                                <h4 class="font-bold text-gray-900">{{ $addon['name'] }}</h4>
                                <p class="text-xs text-gray-500 mt-1 leading-relaxed">{{ $addon['description'] }}</p>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-gray-900">{{ $addon['price_label'] ?? 'Bajo cotización' }}</span>

                            <div class="flex items-center gap-2">
                                @if($addon['is_purchased'])
                                    <form method="POST" action="{{ route('admin.modules.toggle', $addon['key']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="enabled" value="{{ $addon['is_enabled'] ? '0' : '1' }}">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-xl text-xs font-bold border {{ $addon['is_enabled'] ? 'border-gray-300 text-gray-700 hover:bg-gray-50' : 'bg-indigo-600 text-white border-indigo-600' }}">
                                            {{ $addon['is_enabled'] ? 'Ocultar' : 'Mostrar' }}
                                        </button>
                                    </form>
                                @else
                                    <a href="https://wa.me/{{ preg_replace('/\D/', '', env('SUPPORT_WHATSAPP_NUMBER', '')) }}?text={{ urlencode('Hola, me interesa activar la herramienta ' . $addon['name'] . ' para mi sitio ' . $tenant->name) }}"
                                       target="_blank"
                                       class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                                        Solicitar
                                    </a>
                                @endif

                                {{-- Control exclusivo Super Admin para activar/revocar licencia manual --}}
                                @role('Super Admin')
                                    <form method="POST" action="{{ route('admin.modules.grant', $addon['key']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="purchased" value="{{ $addon['is_purchased'] ? '0' : '1' }}">
                                        <button type="submit"
                                                title="Control Super Admin: otorgar o revocar licencia"
                                                class="px-2.5 py-1.5 rounded-xl text-[11px] font-bold border {{ $addon['is_purchased'] ? 'border-red-200 text-red-600 hover:bg-red-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                                            {{ $addon['is_purchased'] ? 'Revocar' : 'Activar (SA)' }}
                                        </button>
                                    </form>
                                @endrole
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

    </div>
</x-app-layout>