<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

        <title><?php echo e(config('app.name', 'Webicónica CMS')); ?></title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet" />

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/codemirror.min.css">

        <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    </head>
    <body class="font-sans antialiased bg-brandBg text-gray-800">
        <?php
            $authUser          = auth()->user();
            $currentTenant     = \App\Services\TenantContext::current();
            $crmOnly           = $currentTenant?->crm_only_mode ?? false;
            $isSuperAdmin      = $authUser && $authUser->hasRole('Super Admin');
            $accessibleTenants = $authUser ? $authUser->accessibleTenants() : collect();

            $activeSiteUrl = ($currentTenant && !empty($currentTenant->custom_domain))
                ? 'https://' . $currentTenant->custom_domain
                : (($currentTenant && $currentTenant->id !== 1)
                    ? route('tenant.preview.home', $currentTenant->slug)
                    : url('/'));
        ?>

        <div class="min-h-screen bg-gray-50 flex">

            <!-- BARRA LATERAL FIJA -->
            <aside class="w-64 bg-white shadow-lg h-screen fixed top-0 left-0 flex flex-col z-50">
                <div class="h-16 flex items-center justify-center border-b border-gray-100 px-4 shrink-0">
                    <span class="text-2xl font-bold text-brandDark tracking-widest uppercase">
                        <?php echo e($crmOnly ? 'Webicónica Flow' : 'Webicónica'); ?>

                    </span>
                </div>

                <?php if($currentTenant): ?>
                    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/70 shrink-0"
                         x-data="{ openSwitcher: false }"
                         @click.outside="openSwitcher = false"
                         @keydown.escape.window="openSwitcher = false">
                        <?php if($accessibleTenants->count() > 1): ?>
                            <button type="button"
                                    @click="openSwitcher = !openSwitcher"
                                    class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white border border-gray-200 hover:border-brandDark/40 shadow-sm transition text-left">
                                <div class="min-w-0">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                        Sitio Activo
                                    </span>
                                    <span class="block text-xs font-bold text-brandDark truncate">
                                        <?php echo e($currentTenant->name); ?>

                                    </span>
                                    <span class="block text-[10px] font-mono text-gray-400 truncate">
                                        <?php echo e($currentTenant->custom_domain ?: '/s/' . $currentTenant->slug); ?>

                                    </span>
                                </div>
                                <i class="fas fa-chevron-down text-xs text-gray-400 transition-transform duration-200 shrink-0"
                                   :class="openSwitcher ? 'rotate-180 text-brandDark' : ''"></i>
                            </button>

                            <div x-show="openSwitcher"
                                 x-transition
                                 style="display: none;"
                                 class="mt-2 bg-white rounded-xl border border-gray-200 shadow-lg overflow-hidden max-h-64 overflow-y-auto divide-y divide-gray-100">
                                <?php $__currentLoopData = $accessibleTenants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $site): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php $isCurrent = $site->id === $currentTenant->id; ?>
                                    <form method="POST" action="<?php echo e(route('admin.tenants.switch', $site)); ?>">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit"
                                                class="w-full px-3 py-2.5 text-left flex items-center justify-between gap-2 transition <?php echo e($isCurrent ? 'bg-indigo-50/80 text-brandDark' : 'hover:bg-gray-50 text-gray-700'); ?>">
                                            <div class="min-w-0">
                                                <span class="block text-xs font-bold truncate">
                                                    #<?php echo e($site->id); ?> <?php echo e($site->name); ?>

                                                </span>
                                                <span class="block text-[10px] font-mono text-gray-400 truncate">
                                                    <?php echo e($site->custom_domain ?: $site->slug); ?>

                                                </span>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <?php if(!$site->is_active): ?>
                                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-bold">Off</span>
                                                <?php endif; ?>
                                                <?php if($isCurrent): ?>
                                                    <i class="fas fa-check text-xs text-indigo-600"></i>
                                                <?php endif; ?>
                                            </div>
                                        </button>
                                    </form>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php else: ?>
                            <div class="px-1">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Sitio Activo</span>
                                <span class="block text-xs font-bold text-brandDark truncate"><?php echo e($currentTenant->name); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="mt-2 flex items-center justify-between gap-2 px-1">
                            <?php if (! ($crmOnly)): ?>
                                <a href="<?php echo e($activeSiteUrl); ?>" target="_blank"
                                   class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-indigo-600 hover:text-brandDark transition">
                                    <i class="fas fa-external-link-alt text-[10px]"></i> Ver sitio
                                </a>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>

                            <a href="<?php echo e(route('admin.sites.index')); ?>"
                               class="inline-flex items-center gap-1 text-[11px] font-bold text-gray-600 hover:text-brandDark transition">
                                <i class="fas fa-layer-group text-[10px]"></i>
                                <?php echo e($authUser && $authUser->canCreateMoreSites() ? '+ Nuevo sitio' : 'Mis sitios'); ?>

                            </a>
                        </div>

                        
                    </div>
                <?php endif; ?>

                <!-- MENÚ DE NAVEGACIÓN -->
                <nav class="flex-1 px-4 py-5 space-y-1.5 overflow-y-auto text-sm">
                    <a href="<?php echo e(route('dashboard')); ?>"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-semibold transition-all duration-200 <?php echo e(request()->routeIs('dashboard') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                        <i class="fas fa-chart-pie w-5 text-center"></i>
                        Dashboard / Leads
                    </a>

                    <a href="<?php echo e(route('admin.crm.index')); ?>"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-semibold transition-all duration-200 <?php echo e(request()->routeIs('admin.crm.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                        <i class="fas fa-comments-dollar w-5 text-center"></i>
                        CRM & Chatbot
                    </a>

                    <a href="<?php echo e(route('admin.integrations.index')); ?>"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-semibold transition-all duration-200 <?php echo e(request()->routeIs('admin.integrations.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                        <i class="fas fa-plug w-5 text-center"></i>
                        Integraciones & API
                    </a>

                    <?php if (! ($crmOnly)): ?>
                        <div class="pt-3 pb-1 px-4 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                            Sitio Web
                        </div>

                        <a href="<?php echo e(route('admin.pages.index')); ?>"
                           class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-semibold transition-all duration-200 <?php echo e(request()->routeIs('admin.pages.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                            <i class="fas fa-file-lines w-5 text-center"></i>
                            Páginas
                        </a>

                        <a href="<?php echo e(route('admin.menu.index')); ?>"
                           class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-semibold transition-all duration-200 <?php echo e(request()->routeIs('admin.menu.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                            <i class="fas fa-bars w-5 text-center"></i>
                            Menú Principal
                        </a>

                        <a href="<?php echo e(route('admin.posts.index')); ?>"
                           class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-semibold transition-all duration-200 <?php echo e(request()->routeIs('admin.posts.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                            <i class="fas fa-pen-nib w-5 text-center"></i>
                            Blog / Entradas
                        </a>

                        <a href="<?php echo e(route('admin.media.index')); ?>"
                           class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-semibold transition-all duration-200 <?php echo e(request()->routeIs('admin.media.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                            <i class="fas fa-images w-5 text-center"></i>
                            Multimedia
                        </a>
                    <?php endif; ?>

                    <div class="pt-3 pb-1 px-4 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                        Sistema
                    </div>

                    <a href="<?php echo e(route('admin.settings.index')); ?>"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-semibold transition-all duration-200 <?php echo e(request()->routeIs('admin.settings.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                        <i class="fas fa-cogs w-5 text-center"></i>
                        Configuración Global
                    </a>

                    <?php if($isSuperAdmin): ?>
                        <a href="<?php echo e(route('admin.tenants.index')); ?>"
                           class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-semibold transition-all duration-200 <?php echo e(request()->routeIs('admin.tenants.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                            <i class="fas fa-building w-5 text-center"></i>
                            Clientes Multi-Tenant
                        </a>
                    <?php endif; ?>

                    <a href="<?php echo e(route('admin.products.index')); ?>"
                    class="flex items-center gap-3 px-4 py-3 rounded-xl font-semibold transition-all duration-300 <?php echo e(request()->routeIs('admin.products.*') || request()->routeIs('admin.product-categories.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                        <i class="fas fa-box-open w-5 text-center"></i> Catálogo / Productos
                    </a>

                    <a href="<?php echo e(route('admin.ai-wallet.index')); ?>"
                       class="flex items-center gap-3 px-4 py-3 rounded-xl font-semibold transition-all duration-300 <?php echo e(request()->routeIs('admin.ai-wallet.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                        <i class="fas fa-wallet w-5 text-center"></i> Saldo IA & Bolsas
                    </a>
                    <a href="<?php echo e(route('admin.billing.index')); ?>"
                       class="flex items-center gap-3 px-4 py-3 rounded-xl font-semibold transition-all duration-300 <?php echo e(request()->routeIs('admin.billing.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                        <i class="fas fa-credit-card w-5 text-center"></i> Suscripción & Facturas
                    </a>

                    <a href="<?php echo e(route('admin.manual.index')); ?>"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-semibold transition-all duration-200 <?php echo e(request()->routeIs('admin.manual.*') ? 'bg-brandDark text-white shadow-md' : 'text-gray-500 hover:bg-gray-50 hover:text-brandDark'); ?>">
                        <i class="fas fa-book-open w-5 text-center"></i>
                        Manual del CMS
                    </a>
                </nav>

                <!-- PIE DE BARRA LATERAL: PERFIL Y CERRAR SESIÓN -->
                <div class="p-4 border-t border-gray-100 space-y-2 shrink-0">
                    <?php if($authUser): ?>
                        <a href="<?php echo e(route('profile.edit')); ?>"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-50 hover:text-brandDark transition">
                            <i class="fas fa-user-circle text-base text-gray-400"></i>
                            <span class="truncate"><?php echo e($authUser->name); ?></span>
                        </a>
                    <?php endif; ?>

                    <form method="POST" action="<?php echo e(route('logout')); ?>">
                        <?php echo csrf_field(); ?>
                        <button type="submit"
                                class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm text-red-500 font-bold hover:bg-red-50 rounded-xl transition">
                            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                        </button>
                    </form>
                </div>
            </aside>

            <!-- ÁREA DE CONTENIDO PRINCIPAL -->
            <div class="flex-1 ml-64 flex flex-col min-h-screen">
                <?php if(isset($header)): ?>
                    <header class="bg-white shadow-sm border-b border-gray-100">
                        <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                            <?php echo e($header); ?>

                        </div>
                    </header>
                <?php endif; ?>

                <main class="flex-1 p-6">
                    <?php echo $__env->yieldContent('content'); ?>
                    <?php if(isset($slot)): ?>
                        <?php echo e($slot); ?>

                    <?php endif; ?>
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
    </body>
</html><?php /**PATH C:\laragon\www\nexus-web\resources\views/layouts/app.blade.php ENDPATH**/ ?>