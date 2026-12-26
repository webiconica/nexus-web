<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Webicónica CMS') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet" />

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/codemirror.min.css">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-brandBg text-gray-800">
        @php
            $authUser          = auth()->user();
            $currentTenant     = \App\Services\TenantContext::current();
            $crmOnly           = (bool) ($currentTenant?->crm_only_mode ?? false);
            $isSuperAdmin      = $authUser && $authUser->hasRole('Super Admin');
            $accessibleTenants = $authUser ? $authUser->accessibleTenants() : collect();

            $canUseBlog    = !$currentTenant || !method_exists($currentTenant, 'hasPlanFeature') || $currentTenant->hasPlanFeature('blog');
            $canUseCatalog = !$currentTenant || !method_exists($currentTenant, 'hasPlanFeature') || $currentTenant->hasPlanFeature('catalog');
            $planLabel     = ($currentTenant && method_exists($currentTenant, 'planName'))
                ? $currentTenant->planName()
                : null;

            $activeSiteUrl = ($currentTenant && !empty($currentTenant->custom_domain))
                ? 'https://' . $currentTenant->custom_domain
                : (($currentTenant && $currentTenant->id !== 1)
                    ? route('tenant.preview.home', $currentTenant->slug)
                    : url('/'));

            $navBase     = 'flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl font-semibold transition-all duration-200';
            $navActive   = 'bg-brandDark text-white shadow-md';
            $navIdle     = 'text-gray-600 hover:bg-gray-50 hover:text-brandDark';
            $navLocked   = 'text-gray-400 hover:bg-gray-50 hover:text-gray-600';
        @endphp

        <div class="min-h-screen bg-gray-50 flex">

            <!-- BARRA LATERAL FIJA -->
            <aside class="w-64 bg-white shadow-lg h-screen fixed top-0 left-0 flex flex-col z-50 border-r border-gray-100">
                <!-- Marca -->
                <div class="h-16 flex items-center justify-center border-b border-gray-100 px-4 shrink-0">
                    <span class="text-xl font-bold text-brandDark tracking-widest uppercase">
                        {{ $crmOnly ? 'Webicónica Flow' : 'Webicónica' }}
                    </span>
                </div>

                <!-- Selector de Sitio Activo -->
                @if($currentTenant)
                    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/70 shrink-0"
                         x-data="{ openSwitcher: false }"
                         @click.outside="openSwitcher = false"
                         @keydown.escape.window="openSwitcher = false">
                        @if($accessibleTenants->count() > 1)
                            <button type="button"
                                    @click="openSwitcher = !openSwitcher"
                                    class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white border border-gray-200 hover:border-brandDark/40 shadow-sm transition text-left">
                                <div class="min-w-0">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                        Sitio Activo
                                    </span>
                                    <span class="block text-xs font-bold text-brandDark truncate">
                                        {{ $currentTenant->name }}
                                    </span>
                                    <span class="block text-[10px] font-mono text-gray-400 truncate">
                                        {{ $currentTenant->custom_domain ?: '/s/' . $currentTenant->slug }}
                                    </span>
                                </div>
                                <i class="fas fa-chevron-down text-xs text-gray-400 transition-transform duration-200 shrink-0"
                                   :class="openSwitcher ? 'rotate-180 text-brandDark' : ''"></i>
                            </button>

                            <div x-show="openSwitcher"
                                 x-transition
                                 style="display: none;"
                                 class="mt-2 bg-white rounded-xl border border-gray-200 shadow-lg overflow-hidden max-h-64 overflow-y-auto divide-y divide-gray-100">
                                @foreach($accessibleTenants as $site)
                                    @php $isCurrent = $site->id === $currentTenant->id; @endphp
                                    <form method="POST" action="{{ route('admin.tenants.switch', $site) }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full px-3 py-2.5 text-left flex items-center justify-between gap-2 transition {{ $isCurrent ? 'bg-indigo-50/80 text-brandDark' : 'hover:bg-gray-50 text-gray-700' }}">
                                            <div class="min-w-0">
                                                <span class="block text-xs font-bold truncate">
                                                    #{{ $site->id }} {{ $site->name }}
                                                </span>
                                                <span class="block text-[10px] font-mono text-gray-400 truncate">
                                                    {{ $site->custom_domain ?: $site->slug }}
                                                </span>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                @if(!$site->is_active)
                                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-bold">Off</span>
                                                @endif
                                                @if($isCurrent)
                                                    <i class="fas fa-check text-xs text-indigo-600"></i>
                                                @endif
                                            </div>
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @else
                            <div class="px-1">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Sitio Activo</span>
                                <span class="block text-xs font-bold text-brandDark truncate">{{ $currentTenant->name }}</span>
                            </div>
                        @endif

                        @if($planLabel)
                            <div class="mt-2 px-1">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-bold truncate max-w-full">
                                    <i class="fas fa-layer-group text-[9px]"></i> {{ $planLabel }}
                                </span>
                            </div>
                        @endif

                        <div class="mt-2 flex items-center justify-between gap-2 px-1">
                            @unless($crmOnly)
                                <a href="{{ $activeSiteUrl }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-indigo-600 hover:text-brandDark transition">
                                    <i class="fas fa-external-link-alt text-[10px]"></i> Ver sitio
                                </a>
                            @else
                                <span></span>
                            @endunless

                            <a href="{{ route('admin.sites.index') }}"
                               class="inline-flex items-center gap-1 text-[11px] font-bold text-gray-600 hover:text-brandDark transition">
                                <i class="fas fa-globe text-[10px]"></i>
                                {{ $authUser && $authUser->canCreateMoreSites() ? '+ Nuevo sitio' : 'Mis sitios' }}
                            </a>
                        </div>
                    </div>
                @endif

                <!-- MENÚ DE NAVEGACIÓN -->
                <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm">

                    <!-- 1. OPERACIÓN & VENTAS -->
                    <div class="px-3.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                        Principal
                    </div>

                    <a href="{{ route('dashboard') }}"
                       class="{{ $navBase }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <i class="fas fa-chart-pie w-5 text-center shrink-0"></i>
                            <span class="truncate">Dashboard / Leads</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.crm.index') }}"
                       class="{{ $navBase }} {{ request()->routeIs('admin.crm.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <i class="fas fa-comments-dollar w-5 text-center shrink-0"></i>
                            <span class="truncate">CRM & Chatbot</span>
                        </span>
                    </a>

                    <!-- 2. SITIO WEB & CONTENIDO -->
                    @unless($crmOnly)
                        <div class="pt-4 pb-1 px-3.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                            Sitio Web
                        </div>

                        <a href="{{ route('admin.pages.index') }}"
                           class="{{ $navBase }} {{ request()->routeIs('admin.pages.*') ? $navActive : $navIdle }}">
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fas fa-file-lines w-5 text-center shrink-0"></i>
                                <span class="truncate">Páginas</span>
                            </span>
                        </a>

                        <a href="{{ $canUseCatalog ? route('admin.products.index') : route('admin.billing.index') }}"
                           title="{{ $canUseCatalog ? 'Gestionar catálogo y productos' : 'Disponible desde Plan Comercial ($999/año)' }}"
                           class="{{ $navBase }} {{ !$canUseCatalog ? $navLocked : (request()->routeIs('admin.products.*', 'admin.product-categories.*') ? $navActive : $navIdle) }}">
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fas fa-box-open w-5 text-center shrink-0"></i>
                                <span class="truncate">Catálogo / Productos</span>
                            </span>
                            @unless($canUseCatalog)
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-bold shrink-0">
                                    <i class="fas fa-lock"></i>
                                </span>
                            @endunless
                        </a>

                        <a href="{{ $canUseBlog ? route('admin.posts.index') : route('admin.billing.index') }}"
                           title="{{ $canUseBlog ? 'Gestionar blog y artículos' : 'Disponible desde Plan Comercial ($999/año)' }}"
                           class="{{ $navBase }} {{ !$canUseBlog ? $navLocked : (request()->routeIs('admin.posts.*', 'admin.post-categories.*') ? $navActive : $navIdle) }}">
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fas fa-pen-nib w-5 text-center shrink-0"></i>
                                <span class="truncate">Blog / Entradas</span>
                            </span>
                            @unless($canUseBlog)
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-bold shrink-0">
                                    <i class="fas fa-lock"></i>
                                </span>
                            @endunless
                        </a>

                        <a href="{{ route('admin.menu.index') }}"
                           class="{{ $navBase }} {{ request()->routeIs('admin.menu.*') ? $navActive : $navIdle }}">
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fas fa-bars w-5 text-center shrink-0"></i>
                                <span class="truncate">Menú Principal</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.media.index') }}"
                           class="{{ $navBase }} {{ request()->routeIs('admin.media.*') ? $navActive : $navIdle }}">
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fas fa-images w-5 text-center shrink-0"></i>
                                <span class="truncate">Multimedia</span>
                            </span>
                        </a>
                    @endunless

                    <!-- 3. CUENTA, IA & FACTURACIÓN -->
                    <div class="pt-4 pb-1 px-3.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                        Cuenta & IA
                    </div>

                    <a href="{{ route('admin.ai-wallet.index') }}"
                       class="{{ $navBase }} {{ request()->routeIs('admin.ai-wallet.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <i class="fas fa-wallet w-5 text-center shrink-0"></i>
                            <span class="truncate">Saldo IA & Bolsas</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.billing.index') }}"
                       class="{{ $navBase }} {{ request()->routeIs('admin.billing.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <i class="fas fa-credit-card w-5 text-center shrink-0"></i>
                            <span class="truncate">Suscripción & Facturas</span>
                        </span>
                    </a>

                    <!-- 4. AJUSTES & CONEXIONES -->
                    <div class="pt-4 pb-1 px-3.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                        Configuración
                    </div>

                    <a href="{{ route('admin.settings.index') }}"
                       class="{{ $navBase }} {{ request()->routeIs('admin.settings.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <i class="fas fa-cogs w-5 text-center shrink-0"></i>
                            <span class="truncate">Configuración Global</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.integrations.index') }}"
                       class="{{ $navBase }} {{ request()->routeIs('admin.integrations.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <i class="fas fa-plug w-5 text-center shrink-0"></i>
                            <span class="truncate">Integraciones & API</span>
                        </span>
                    </a>

                    <!-- 5. ADMINISTRACIÓN PLATAFORMA (SOLO SUPER ADMIN) -->
                    @if($isSuperAdmin)
                        <div class="pt-4 pb-1 px-3.5 text-[10px] font-bold uppercase tracking-wider text-indigo-500">
                            Super Admin
                        </div>

                        <a href="{{ route('admin.tenants.index') }}"
                           class="{{ $navBase }} {{ request()->routeIs('admin.tenants.*') ? $navActive : 'text-indigo-700 bg-indigo-50/50 hover:bg-indigo-50' }}">
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fas fa-building w-5 text-center shrink-0"></i>
                                <span class="truncate">Clientes Multi-Tenant</span>
                            </span>
                        </a>
                    @endif
                </nav>

                <!-- PIE DE BARRA LATERAL: PERFIL Y CERRAR SESIÓN -->
                <div class="p-3.5 border-t border-gray-100 space-y-2 shrink-0 bg-white">
                    @if($authUser)
                        <a href="{{ route('profile.edit') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-50 hover:text-brandDark transition">
                            <i class="fas fa-user-circle text-base text-gray-400 shrink-0"></i>
                            <span class="truncate">{{ $authUser->name }}</span>
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="w-full flex items-center justify-center gap-2 px-4 py-2 text-xs text-red-500 font-bold hover:bg-red-50 rounded-xl transition">
                            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                        </button>
                    </form>
                </div>
            </aside>

            <!-- ÁREA DE CONTENIDO PRINCIPAL -->
            <div class="flex-1 ml-64 flex flex-col min-h-screen">
                @include('admin.partials.ai-status-bar')

                @isset($header)
                    <header class="bg-white shadow-sm border-b border-gray-100">
                        <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main class="flex-1 p-6">
                    @yield('content')
                    @isset($slot)
                        {{ $slot }}
                    @endisset
                </main>
            </div>

        </div>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/codemirror.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/mode/xml/xml.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/mode/css/css.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/mode/javascript/javascript.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/mode/htmlmixed/htmlmixed.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/js-beautify/1.14.7/beautify-html.min.js"></script>

        <script>
        function codeEditor() {
            return {
                editor: null,
                init() {
                    let rawContent = '';
                    try {
                        if (this.$refs.initialData) {
                            rawContent = JSON.parse(this.$refs.initialData.textContent) ?? '';
                        } else {
                            rawContent = this.$refs.textarea.value || '';
                        }
                    } catch (e) {
                        console.error('Error al desempaquetar el contenido:', e);
                        rawContent = this.$refs.textarea.value || '';
                    }

                    this.$refs.textarea.value = rawContent;

                    this.editor = CodeMirror.fromTextArea(this.$refs.textarea, {
                        lineNumbers: true,
                        mode: 'htmlmixed',
                        theme: 'default',
                        tabSize: 4,
                        indentUnit: 4,
                        lineWrapping: false
                    });

                    const parentForm = this.$refs.textarea.form;
                    if (parentForm) {
                        parentForm.addEventListener('submit', () => {
                            this.editor.save();
                        });
                    }

                    this.editor.on('change', (instance) => {
                        this.$refs.textarea.value = instance.getValue();
                    });
                },
                format() {
                    if (!this.editor || typeof html_beautify !== 'function') return;
                    const unformattedCode = this.editor.getValue();

                    const formattedCode = html_beautify(unformattedCode, {
                        indent_size: 4,
                        indent_char: ' ',
                        max_preserve_newlines: 2,
                        preserve_newlines: true,
                        unformatted: ['script', 'style', 'code', 'span', 'a', 'textarea'],
                        wrap_line_length: 0
                    });

                    const cursor = this.editor.getCursor();
                    this.editor.setValue(formattedCode);
                    this.editor.setCursor(cursor);
                }
            }
        }
        </script>

        @auth
            @include('admin.partials.help-chatbot')
        @endauth
    </body>
</html>