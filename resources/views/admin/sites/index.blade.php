@php
    $isSuperAdmin        = $isSuperAdmin ?? (auth()->user()?->isSuperAdmin() ?? false);
    $draftCount          = $draftCount ?? 0;
    $publishedCount      = $publishedCount ?? 0;
    $maxDraftSites       = $maxDraftSites ?? 2;
    $remainingDraftSlots = $remainingDraftSlots ?? ($isSuperAdmin ? null : max(0, $maxDraftSites - $draftCount));
    $selectablePlans     = $selectablePlans ?? ($isSuperAdmin ? \App\Services\BillingConfigService::plans() : \App\Services\BillingConfigService::selfServicePlans());
    $cwpConfigured       = $cwpConfigured ?? false;
    $cwpServerIp         = $cwpServerIp ?? '';
    $defaultPlanCode     = old('plan_code', array_key_first($selectablePlans) ?? 'ia_mensual');
@endphp

<x-app-layout>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <!-- Encabezado y Cupos -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900">Mis Sitios Web</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Construye hasta {{ $maxDraftSites }} sitios de prueba gratis. Al activar y publicar uno, liberas otro espacio; tus sitios publicados son ilimitados.
                </p>
            </div>

            <div class="px-4 py-2.5 rounded-2xl bg-white border border-slate-200 shadow-sm text-left sm:text-right shrink-0">
                @if($isSuperAdmin)
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-indigo-500">Modo Super Admin</span>
                    <span class="text-sm font-black text-indigo-700">
                        {{ $sites->count() }} sitios · Ilimitado
                    </span>
                @else
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Estado de tu cuenta</span>
                    <div class="flex flex-wrap sm:justify-end items-center gap-3 mt-0.5 text-xs font-black">
                        <span class="{{ $canCreate ? 'text-slate-900' : 'text-amber-600' }}">
                            Pruebas: {{ $draftCount }}/{{ $maxDraftSites }}
                        </span>
                        <span class="text-slate-300">|</span>
                        <span class="text-emerald-700">
                            Publicados: {{ $publishedCount }} (Libres)
                        </span>
                    </div>
                @endif
            </div>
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

        <!-- Formulario para crear un nuevo sitio -->
        @if($canCreate)
            <form method="POST"
                  action="{{ route('admin.sites.store') }}"
                  x-data="{
                      selectedPlan: @js($defaultPlanCode),
                      crmOnly: {{ old('crm_only_mode') == '1' ? 'true' : 'false' }},
                      sourceId: @js((string) old('source_tenant_id', ''))
                  }"
                  class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5">
                @csrf

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-base font-black text-slate-900">
                            {{ $isSuperAdmin ? 'Crear Nuevo Sitio Web' : 'Crear Nuevo Sitio de Prueba' }}
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Nacerá con su propia portada, menú, CRM y URL de vista previa lista para editar. Conectarás tu dominio propio cuando actives el plan.
                        </p>
                    </div>
                    @if(!$isSuperAdmin && $remainingDraftSlots !== null)
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 shrink-0">
                            Te {{ $remainingDraftSlots === 1 ? 'queda 1 espacio' : "quedan {$remainingDraftSlots} espacios" }} de prueba
                        </span>
                    @endif
                </div>

                <!-- 1. Nombre y Modalidad -->
                <div class="grid grid-cols-1 {{ $isSuperAdmin ? 'md:grid-cols-2' : '' }} gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nombre del negocio o proyecto *</label>
                        <input type="text"
                               name="name"
                               value="{{ old('name') }}"
                               required
                               placeholder="Ej. Consultorio Dental Norte"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    @if($isSuperAdmin)
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Dominio propio (opcional · solo Super Admin)</label>
                            <input type="text"
                                   name="custom_domain"
                                   value="{{ old('custom_domain') }}"
                                   placeholder="Ej. dentalnorte.com"
                                   class="w-full rounded-xl border-slate-300 text-sm font-mono focus:border-indigo-500 focus:ring-indigo-500">
                            <span class="text-[11px] text-slate-400">
                                Déjalo vacío para usar primero la URL de vista previa.
                            </span>
                        </div>
                    @endif
                </div>

                <!-- 2. Tipo de Sitio (Completo vs Solo Chatbot + CRM) -->
                <div>
                    <span class="block text-xs font-bold text-slate-700 mb-2">¿Qué quieres crear? *</span>
                    <input type="hidden" name="crm_only_mode" :value="crmOnly ? '1' : '0'">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="button"
                                @click="crmOnly = false"
                                :class="!crmOnly ? 'border-indigo-600 bg-indigo-50/70 ring-1 ring-indigo-600' : 'border-slate-200 bg-white hover:bg-slate-50'"
                                class="p-3.5 rounded-xl border text-left transition flex items-start gap-3">
                            <span class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-globe text-xs"></i>
                            </span>
                            <span>
                                <strong class="block text-xs font-black text-slate-900">Sitio Web Completo + Chatbot + CRM</strong>
                                <span class="block text-[11px] text-slate-500 mt-0.5">Páginas, catálogo, blog, chatbot IA y CRM omnicanal.</span>
                            </span>
                        </button>

                        <button type="button"
                                @click="crmOnly = true"
                                :class="crmOnly ? 'border-indigo-600 bg-indigo-50/70 ring-1 ring-indigo-600' : 'border-slate-200 bg-white hover:bg-slate-50'"
                                class="p-3.5 rounded-xl border text-left transition flex items-start gap-3">
                            <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-comments-dollar text-xs"></i>
                            </span>
                            <span>
                                <strong class="block text-xs font-black text-slate-900">Solo Chatbot IA + CRM</strong>
                                <span class="block text-[11px] text-slate-500 mt-0.5">Widget embebible para un sitio externo + embudo CRM.</span>
                            </span>
                        </button>
                    </div>
                </div>

                <!-- 3. Plan del Sitio ($350/mes o $3,500/año para clientes; todos para Super Admin) -->
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="block text-xs font-bold text-slate-700">
                            Elige el plan para este sitio *
                        </span>
                        <span class="text-[11px] text-slate-400">
                            Mismo precio para sitio completo o solo Chatbot + CRM · No se cobra hoy
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 {{ count($selectablePlans) > 2 ? 'lg:grid-cols-4' : '' }} gap-3">
                        @foreach($selectablePlans as $code => $plan)
                            @php
                                $isAnnual = ($plan['billing_cycle'] ?? 'monthly') === 'annual';
                            @endphp
                            <label :class="selectedPlan === '{{ $code }}' ? 'border-indigo-600 bg-indigo-50/70 ring-1 ring-indigo-600' : 'border-slate-200 bg-white hover:bg-slate-50'"
                                   class="p-4 rounded-xl border cursor-pointer transition flex flex-col justify-between gap-2 relative">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <input type="radio"
                                               name="plan_code"
                                               value="{{ $code }}"
                                               x-model="selectedPlan"
                                               required
                                               class="text-indigo-600 focus:ring-indigo-500">
                                        <span class="text-xs font-black text-slate-900">{{ $plan['name'] }}</span>
                                    </div>
                                    @if($code === 'ia_anual')
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black shrink-0">
                                            2 meses gratis
                                        </span>
                                    @endif
                                </div>

                                <div class="pl-6">
                                    <div class="flex items-baseline gap-1">
                                        <span class="text-lg font-black text-slate-900">${{ number_format($plan['price_mxn'], 0) }}</span>
                                        <span class="text-[11px] font-bold text-slate-500">MXN / {{ $isAnnual ? 'año' : 'mes' }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        @if(!empty($plan['includes_ai']))
                                            ${{ number_format($plan['monthly_ai_grant_mxn'], 0) }}/mes en IA incluidos
                                            @if(($plan['annual_ai_bonus_mxn'] ?? 0) > 0)
                                                + ${{ number_format($plan['annual_ai_bonus_mxn'], 0) }} bono IA
                                            @endif
                                        @else
                                            Solo anual · Sin IA mensual (asignación Admin)
                                        @endif
                                    </p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- 4. Duplicar desde un sitio existente (bloque ancho completo) -->
                @if($sites->isNotEmpty())
                    <div class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-200 space-y-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-indigo-950 mb-1.5">
                                <i class="fa-solid fa-clone text-indigo-600 mr-1"></i> Duplicar desde un sitio existente (Opcional)
                            </label>
                            <select name="source_tenant_id"
                                    x-model="sourceId"
                                    class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-indigo-200 text-sm font-semibold text-gray-800 focus:outline-none focus:border-indigo-500">
                                <option value="">-- Crear sitio en blanco (desde cero) --</option>
                                @foreach($sites as $siteOption)
                                    <option value="{{ $siteOption->id }}">
                                        Clonar: {{ $siteOption->name }} {{ $siteOption->custom_domain ? '(' . $siteOption->custom_domain . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-indigo-900/70 mt-1">
                                Copia la estructura elegida al nuevo sitio; después podrás editar cada uno de forma 100% independiente.
                            </p>
                        </div>

                        <div x-show="sourceId !== ''" x-transition style="display: none;" class="space-y-3 pt-2 border-t border-indigo-200/80">
                            <span class="block text-[11px] font-bold uppercase text-indigo-950">¿Qué deseas copiar?</span>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 text-xs">
                                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-white border border-indigo-100 cursor-pointer">
                                    <input type="hidden" name="clone_settings" value="0">
                                    <input type="checkbox" name="clone_settings" value="1" checked class="rounded text-indigo-600">
                                    <span class="font-semibold text-gray-800">Configuración, Diseño y Logos</span>
                                </label>

                                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-white border border-indigo-100 cursor-pointer">
                                    <input type="hidden" name="clone_menus" value="0">
                                    <input type="checkbox" name="clone_menus" value="1" checked class="rounded text-indigo-600">
                                    <span class="font-semibold text-gray-800">Menús (Header y Footer)</span>
                                </label>

                                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-white border border-indigo-100 cursor-pointer">
                                    <input type="hidden" name="clone_pages" value="0">
                                    <input type="checkbox" name="clone_pages" value="1" checked class="rounded text-indigo-600">
                                    <span class="font-semibold text-gray-800">Páginas y Portada</span>
                                </label>

                                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-white border border-indigo-100 cursor-pointer">
                                    <input type="hidden" name="clone_media" value="0">
                                    <input type="checkbox" name="clone_media" value="1" checked class="rounded text-indigo-600">
                                    <span class="font-semibold text-gray-800">Imágenes / Medios</span>
                                </label>

                                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-white border border-indigo-100 cursor-pointer">
                                    <input type="hidden" name="clone_catalog" value="0">
                                    <input type="checkbox" name="clone_catalog" value="1" class="rounded text-indigo-600">
                                    <span class="font-semibold text-gray-800">Catálogo y Categorías</span>
                                </label>

                                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-white border border-indigo-100 cursor-pointer">
                                    <input type="hidden" name="clone_blog" value="0">
                                    <input type="checkbox" name="clone_blog" value="1" class="rounded text-indigo-600">
                                    <span class="font-semibold text-gray-800">Blog y Categorías</span>
                                </label>
                            </div>

                            <label class="flex items-center gap-2 text-[11px] font-semibold text-indigo-900 cursor-pointer pt-1">
                                <input type="hidden" name="clone_replace_brand_name" value="0">
                                <input type="checkbox" name="clone_replace_brand_name" value="1" checked class="rounded text-indigo-600">
                                <span>Reemplazar automáticamente el nombre de marca en descripción, copyright y textos del chatbot</span>
                            </label>
                        </div>
                    </div>
                @endif

                <!-- Pie del formulario -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-slate-100">
                    <p class="text-[11px] text-slate-500">
                        @if(!$isSuperAdmin)
                            <i class="fa-solid fa-circle-info text-indigo-500 mr-1"></i>
                            Se creará en modo prueba sin dominio propio. Cuando quieras publicarlo con tu dominio, activa su plan en <strong>Suscripción & Facturas</strong>.
                        @else
                            <i class="fa-solid fa-shield-halved text-indigo-500 mr-1"></i>
                            Al ser Super Admin, el sitio nacerá activo de inmediato.
                        @endif
                    </p>

                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-brandDark hover:bg-brandLight text-white font-bold text-xs shadow-sm transition shrink-0">
                        <i class="fas fa-plus mr-1.5"></i> Crear Sitio y Comenzar a Editar
                    </button>
                </div>
            </form>
        @else
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <i class="fas fa-lock text-amber-600 mt-1"></i>
                    <div>
                        <h2 class="text-sm font-bold text-amber-900">
                            Tienes {{ $draftCount }} de {{ $maxDraftSites }} sitios en modo prueba
                        </h2>
                        <p class="text-xs text-amber-800 mt-0.5 leading-relaxed">
                            Para crear un nuevo sitio de prueba, primero publica (activa y paga el plan de) uno de los que ya tienes abajo. Al publicarlo se liberará un espacio automáticamente y podrás tener tantos sitios activos como necesites.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <!-- Estado vacío cuando un usuario recién verificado aún no crea sitios -->
        @if($sites->isEmpty())
            <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto mb-3">
                    <i class="fa-solid fa-rocket text-lg"></i>
                </div>
                <h3 class="text-base font-black text-slate-900">Aún no tienes sitios creados</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                    Usa el formulario de arriba para crear tu primer sitio de prueba sin costo y comenzar a diseñar tu sitio web o chatbot IA.
                </p>
            </div>
        @endif

        <!-- Tarjetas de sitios vinculados -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($sites as $site)
                @php
                    $isCurrent   = $currentTenant && $currentTenant->id === $site->id;
                    $isPublished = in_array($site->subscription_status, ['active', 'internal'], true);
                    $canConnect  = ($isPublished || $isSuperAdmin) && $site->id !== 1;
                    $planLabel   = method_exists($site, 'planName') ? $site->planName() : ucfirst((string) $site->plan);
                    $siteUrl     = !empty($site->custom_domain)
                        ? 'https://' . $site->custom_domain
                        : ($site->id === 1 ? url('/') : route('tenant.preview.home', $site->slug));

                    $sslStatus = (string) ($site->cwp_ssl_status ?? 'none');
                    $domStatus = (string) ($site->cwp_domain_status ?? 'none');
                @endphp

                <div x-data="{ openDomain: false, copiedIp: false }"
                     class="bg-white rounded-2xl border {{ $isCurrent ? 'border-indigo-400 ring-2 ring-indigo-100' : 'border-slate-200' }} p-5 shadow-sm flex flex-col justify-between gap-4">

                    <div class="space-y-3">
                        <!-- Título y estado de publicación -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-sm font-black text-slate-900 truncate">{{ $site->name }}</h3>
                                <p class="text-[11px] font-mono text-slate-400 truncate mt-0.5">
                                    {{ $site->custom_domain ?: '/s/' . $site->slug }}
                                </p>
                            </div>

                            <div class="flex flex-col items-end gap-1 shrink-0">
                                @if($isPublished)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        Publicado
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        En prueba
                                    </span>
                                @endif

                                @if($isCurrent)
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-indigo-100 text-indigo-700">
                                        En edición
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Etiquetas de Plan, Modo y SSL -->
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                                {{ $planLabel }}
                            </span>

                            @if($site->crm_only_mode)
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">
                                    Solo Chat + CRM
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-semibold">
                                    Sitio Web + CRM
                                </span>
                            @endif

                            @if(!empty($site->custom_domain))
                                @if($sslStatus === 'active')
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                        <i class="fa-solid fa-lock text-[9px] mr-0.5"></i> SSL Activo
                                    </span>
                                @elseif($domStatus === 'connected')
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                        <i class="fa-solid fa-clock text-[9px] mr-0.5"></i> DNS / SSL pendiente
                                    </span>
                                @endif
                            @endif
                        </div>

                        <!-- Panel desplegable: Conectar Dominio Propio (CWP) y AutoSSL -->
                        @if($canConnect)
                            <div x-show="openDomain" x-transition style="display: none;"
                                 class="mt-2 p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-black text-slate-800 text-[11px] uppercase">
                                        <i class="fa-solid fa-globe text-indigo-600 mr-1"></i> Dominio Propio (CWP)
                                    </span>
                                    <button type="button" @click="openDomain = false" class="text-[11px] text-slate-400 hover:text-slate-700 font-bold">
                                        Cerrar
                                    </button>
                                </div>

                                @if(!$cwpConfigured)
                                    <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-2">
                                        La conexión automática con CWP aún no está configurada en el servidor (<code>CWP_API_URL</code> / <code>CWP_API_KEY</code>).
                                    </p>
                                @endif

                                <form method="POST" action="{{ route('admin.sites.connect-domain', $site) }}" class="space-y-2">
                                    @csrf
                                    <label class="block text-[11px] font-bold text-slate-600">Dominio (sin https ni www)</label>
                                    <div class="flex gap-1.5">
                                        <input type="text"
                                               name="custom_domain"
                                               value="{{ $site->custom_domain }}"
                                               required
                                               placeholder="minegocio.com"
                                               class="w-full rounded-lg border-slate-300 text-xs font-mono py-1.5">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold shrink-0 transition">
                                            Conectar
                                        </button>
                                    </div>
                                </form>

                                @if($cwpServerIp !== '')
                                    <div class="p-2.5 rounded-lg bg-white border border-slate-200 space-y-1.5 text-[11px]">
                                        <div class="font-bold text-slate-700">Configura en tu proveedor DNS:</div>
                                        <div class="flex items-center justify-between gap-2 font-mono text-slate-600">
                                            <span>Tipo <strong>A</strong> · Host <strong>@</strong> → <strong>{{ $cwpServerIp }}</strong></span>
                                            <button type="button"
                                                    @click="navigator.clipboard.writeText(@js($cwpServerIp)); copiedIp = true; setTimeout(() => copiedIp = false, 2000)"
                                                    class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-sans font-bold shrink-0">
                                                <span x-show="!copiedIp">Copiar IP</span>
                                                <span x-show="copiedIp" style="display: none;" class="text-emerald-700">¡Copiada!</span>
                                            </button>
                                        </div>
                                        <div class="font-mono text-slate-600">
                                            Tipo <strong>CNAME</strong> · Host <strong>www</strong> → <strong>{{ $site->custom_domain ?: 'tudominio.com' }}</strong>
                                        </div>
                                    </div>
                                @endif

                                @if(!empty($site->custom_domain) && $sslStatus !== 'active')
                                    <form method="POST" action="{{ route('admin.sites.issue-ssl', $site) }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full py-2 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition">
                                            <i class="fa-solid fa-shield-halved mr-1"></i> Verificar DNS y Activar HTTPS (SSL)
                                        </button>
                                    </form>
                                @endif

                                @if(!empty($site->cwp_last_error))
                                    <p class="text-[10px] text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5">
                                        {{ $site->cwp_last_error }}
                                    </p>
                                @endif
                            </div>
                        @elseif(!$isPublished && $site->id !== 1)
                            <p class="text-[11px] text-slate-500 bg-slate-50 border border-slate-100 rounded-xl px-3 py-2">
                                <i class="fa-solid fa-lock text-amber-500 mr-1"></i>
                                Activa el plan de este sitio para conectar tu dominio propio y liberar un cupo de prueba.
                            </p>
                        @endif
                    </div>

                    <!-- Barra inferior de acciones -->
                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        @unless($site->crm_only_mode)
                            <a href="{{ $siteUrl }}" target="_blank"
                               class="text-xs font-semibold text-indigo-600 hover:text-brandDark inline-flex items-center gap-1">
                                <i class="fas fa-external-link-alt text-[10px]"></i>
                                {{ !empty($site->custom_domain) ? 'Ver sitio' : 'Vista previa' }}
                            </a>
                        @else
                            <span class="text-[11px] text-slate-400">Sin web pública</span>
                        @endunless

                        <div class="flex items-center gap-1.5">
                            @if($canConnect)
                                <button type="button"
                                        @click="openDomain = !openDomain"
                                        class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition">
                                    <i class="fa-solid fa-globe text-[10px] mr-1"></i> Dominio
                                </button>
                            @endif

                            @if(!$isPublished && $isCurrent)
                                <a href="{{ route('admin.billing.index') }}"
                                   class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                                    Activar Plan
                                </a>
                            @elseif($isCurrent)
                                <a href="{{ route('admin.settings.index') }}"
                                   class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition">
                                    Configurar
                                </a>
                            @else
                                <form method="POST" action="{{ route('admin.tenants.switch', $site) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3.5 py-1.5 rounded-xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold transition">
                                        Administrar
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>