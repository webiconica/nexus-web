<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900">Mis Sitios Web</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Administra todos los sitios vinculados a tu cuenta y cambia entre ellos sin cerrar sesión.
                </p>
            </div>

            <div class="px-4 py-2.5 rounded-2xl bg-white border border-slate-200 shadow-sm text-right shrink-0">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Cupo de tu cuenta</span>
                <?php if($maxSites === null): ?>
                    <span class="text-sm font-black text-indigo-600">
                        <?php echo e($sites->count()); ?> sitios · Ilimitado
                    </span>
                <?php else: ?>
                    <span class="text-sm font-black <?php echo e($canCreate ? 'text-slate-900' : 'text-amber-600'); ?>">
                        <?php echo e($sites->count()); ?> de <?php echo e($maxSites); ?> sitios usados
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <?php if(session('success')): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">
                <?php echo e(session('success')); ?>

            </div>
        <?php endif; ?>
        <?php if(session('error')): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm font-medium">
                <?php echo e(session('error')); ?>

            </div>
        <?php endif; ?>
        <?php if($errors->any()): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
                <ul class="list-disc list-inside space-y-1">
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Formulario para crear un nuevo sitio -->
        <?php if($canCreate): ?>
            <form method="POST" action="<?php echo e(route('admin.sites.store')); ?>" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <?php echo csrf_field(); ?>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Crear Nuevo Sitio Web</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Nacerá con su propia portada, menú, biblioteca multimedia, CRM y URL de vista previa lista para usar.
                        </p>
                    </div>
                    <?php if($remainingSlots !== null): ?>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 shrink-0">
                            Te quedan <?php echo e($remainingSlots); ?> disponible(s)
                        </span>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nombre del negocio o proyecto *</label>
                        <input type="text" name="name" value="<?php echo e(old('name')); ?>" required
                               placeholder="Ej. Consultorio Dental Norte"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Dominio propio (opcional)</label>
                        <input type="text" name="custom_domain" value="<?php echo e(old('custom_domain')); ?>"
                               placeholder="Ej. dentalnorte.com"
                               class="w-full rounded-xl border-slate-300 text-sm font-mono">
                        <span class="text-[11px] text-slate-400">
                            Si aún no tienes dominio, déjalo vacío y usa tu enlace de vista previa automático.
                        </span>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="hidden" name="crm_only_mode" value="0">
                        <input type="checkbox" name="crm_only_mode" value="1" <?php echo e(old('crm_only_mode') == '1' ? 'checked' : ''); ?> class="rounded text-indigo-600">
                        Crear solo como «Chat + CRM» (sin páginas ni blog)
                    </label>

                    <?php if($sites->isNotEmpty()): ?>
    <div x-data="{ sourceId: '' }" class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-200 space-y-4">
        <div>
            <label class="block text-xs font-bold uppercase text-indigo-950 mb-1.5">
                <i class="fa-solid fa-clone text-indigo-600 mr-1"></i> Duplicar desde un sitio existente (Opcional)
            </label>
            <select name="source_tenant_id" x-model="sourceId"
                    class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-indigo-200 text-sm font-semibold text-gray-800 focus:outline-none focus:border-indigo-500">
                <option value="">-- Crear sitio en blanco (desde cero) --</option>
                <?php $__currentLoopData = $sites; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $siteOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($siteOption->id); ?>">
                        Clonar: <?php echo e($siteOption->name); ?> <?php echo e($siteOption->custom_domain ? '(' . $siteOption->custom_domain . ')' : ''); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <p class="text-[11px] text-indigo-900/70 mt-1">
                Copia la estructura elegida al nuevo sitio; después podrás editar cada uno de forma 100% independiente.
            </p>
        </div>

        <div x-show="sourceId !== ''" x-transition style="display: none;" class="space-y-3 pt-2 border-t border-indigo-200/80">
            <span class="block text-[11px] font-bold uppercase text-indigo-950">¿Qué deseas copiar?</span>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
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
<?php endif; ?>

                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-brandDark hover:bg-brandLight text-white font-bold text-xs shadow-sm transition shrink-0">
                        <i class="fas fa-plus mr-1.5"></i> Crear Sitio y Comenzar a Editar
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <i class="fas fa-lock text-amber-600 mt-1"></i>
                    <div>
                        <h2 class="text-sm font-bold text-amber-900">Límite de sitios alcanzado (<?php echo e($sites->count()); ?>/<?php echo e($maxSites); ?>)</h2>
                        <p class="text-xs text-amber-800 mt-0.5">
                            Tu cuenta actual incluye hasta <?php echo e($maxSites); ?> sitio(s). Si necesitas lanzar otro negocio o landing page en esta misma cuenta, solicita ampliar tu cupo.
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Tarjetas de sitios vinculados -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php $__currentLoopData = $sites; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $site): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $isCurrent = $currentTenant && $currentTenant->id === $site->id;
                    $siteUrl = !empty($site->custom_domain)
                        ? 'https://' . $site->custom_domain
                        : ($site->id === 1 ? url('/') : route('tenant.preview.home', $site->slug));
                ?>

                <div class="bg-white rounded-2xl border <?php echo e($isCurrent ? 'border-indigo-400 ring-2 ring-indigo-100' : 'border-slate-200'); ?> p-5 shadow-sm flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-sm font-black text-slate-900 truncate"><?php echo e($site->name); ?></h3>
                                <p class="text-[11px] font-mono text-slate-400 truncate">
                                    <?php echo e($site->custom_domain ?: '/s/' . $site->slug); ?>

                                </p>
                            </div>

                            <?php if($isCurrent): ?>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700 shrink-0">
                                    Activo
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">
                                Plan <?php echo e($site->plan); ?>

                            </span>
                            <?php if($site->crm_only_mode): ?>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">
                                    Solo Chat + CRM
                                </span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-semibold">
                                    Sitio Web + CRM
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <?php if (! ($site->crm_only_mode)): ?>
                            <a href="<?php echo e($siteUrl); ?>" target="_blank"
                               class="text-xs font-semibold text-indigo-600 hover:text-brandDark inline-flex items-center gap-1">
                                <i class="fas fa-external-link-alt text-[10px]"></i> Ver sitio
                            </a>
                        <?php else: ?>
                            <span class="text-[11px] text-slate-400">Sin web pública</span>
                        <?php endif; ?>

                        <?php if($isCurrent): ?>
                            <a href="<?php echo e(route('admin.settings.index')); ?>"
                               class="px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition">
                                Configurar
                            </a>
                        <?php else: ?>
                            <form method="POST" action="<?php echo e(route('admin.tenants.switch', $site)); ?>">
                                <?php echo csrf_field(); ?>
                                <button type="submit"
                                        class="px-3.5 py-1.5 rounded-xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold transition">
                                    Administrar
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/sites/index.blade.php ENDPATH**/ ?>