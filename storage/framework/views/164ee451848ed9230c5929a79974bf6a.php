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
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6"
         x-data="{
            handoverOpen: false,
            handoverTenantId: null,
            handoverTenantName: '',
            handoverMode: 'existing',
            selectedEmail: '',
            actionTemplate: '<?php echo e(route('admin.tenants.handover', ['tenant' => '__TENANT_ID__'])); ?>',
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

        <div>
            <h1 class="text-2xl font-black text-slate-900">Clientes & Cuentas Multi-Tenant</h1>
            <p class="text-sm text-slate-500 mt-1">Crea cuentas aisladas con su propia API Key, dominio personalizado, saldo de IA incluido, permiso BYOK y modo Solo Chat + CRM.</p>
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

        <!-- Alta de Nuevo Cliente -->
        <form method="POST" action="<?php echo e(route('admin.tenants.store')); ?>" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <?php echo csrf_field(); ?>
            <h2 class="text-base font-bold text-slate-900">Dar de Alta Nuevo Cliente</h2>

            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nombre del Negocio *</label>
                    <input type="text" name="name" value="<?php echo e(old('name')); ?>" required placeholder="Ej. Clínica Bella" class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Dominio Propio (Opcional)</label>
                    <input type="text" name="custom_domain" value="<?php echo e(old('custom_domain')); ?>" placeholder="Ej. clinicabella.com" class="w-full rounded-xl border-slate-300 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Plan Contratado *</label>
                    <select name="plan" class="w-full rounded-xl border-slate-300 text-sm font-bold">
                        <option value="emprendedor" <?php echo e(old('plan') === 'emprendedor' ? 'selected' : ''); ?>>Emprendedor ($499/mes · 350 chats)</option>
                        <option value="negocio" <?php echo e(old('plan', 'negocio') === 'negocio' ? 'selected' : ''); ?>>Negocio ($990/mes · 1,000 chats)</option>
                        <option value="pro" <?php echo e(old('plan') === 'pro' ? 'selected' : ''); ?>>Pro Omnicanal ($1,790/mes · 2,500 chats)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Límite Mensual Chats *</label>
                    <input type="number" name="monthly_chat_limit" value="<?php echo e(old('monthly_chat_limit', 1000)); ?>" required class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Saldo IA Inicial (MXN)</label>
                    <input type="number" step="0.01" min="0" name="ai_credit_limit_mxn" value="<?php echo e(old('ai_credit_limit_mxn', '20.00')); ?>" placeholder="Vacío = Ilimitado" class="w-full rounded-xl border-slate-300 text-sm">
                    <span class="text-[10px] text-slate-400">Vacío = Ilimitado · 0 = Sin bolsa</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nombre Administrador Cliente *</label>
                    <input type="text" name="admin_name" value="<?php echo e(old('admin_name')); ?>" required class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Correo Acceso Panel *</label>
                    <input type="email" name="admin_email" value="<?php echo e(old('admin_email')); ?>" required class="w-full rounded-xl border-slate-300 text-sm">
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
                        <input type="checkbox" name="crm_only_mode" value="1" <?php echo e(old('crm_only_mode') == '1' ? 'checked' : ''); ?> class="rounded text-indigo-600">
                        Activar «Modo Solo Chat + CRM»
                    </label>

                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="hidden" name="ai_allow_byok" value="0">
                        <input type="checkbox" name="ai_allow_byok" value="1" <?php echo e(old('ai_allow_byok', '1') == '1' ? 'checked' : ''); ?> class="rounded text-emerald-600">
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
                    <?php $__currentLoopData = $tenants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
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
                            $siteOwners    = ($ownersByTenant ?? collect())->get($t->id, collect());
                        ?>

                        <tbody x-data="{ editing: false }" class="divide-y divide-slate-100 border-b border-slate-100">
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-4 py-3 font-bold text-slate-900">
                                    #<?php echo e($t->id); ?> — <?php echo e($t->name); ?>

                                    <span class="block text-[10px] font-mono font-normal text-slate-400"><?php echo e($t->slug); ?></span>

                                    <?php if($siteOwners->isNotEmpty()): ?>
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            <?php $__currentLoopData = $siteOwners; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $owner): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-medium">
                                                    <i class="fa-regular fa-user text-[9px] text-slate-400"></i> <?php echo e($owner->email); ?>

                                                </span>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td class="px-4 py-3">
                                    <?php if(!empty($t->custom_domain)): ?>
                                        <a href="<?php echo e($siteUrl); ?>" target="_blank" class="inline-flex items-center gap-1.5 font-mono font-bold text-indigo-600 hover:underline">
                                            <?php echo e($t->custom_domain); ?> <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?php echo e($siteUrl); ?>" target="_blank" class="inline-flex items-center gap-1.5 text-slate-500 hover:text-indigo-600 hover:underline">
                                            <span>Sin dominio propio (Vista previa)</span> <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>

                                <td class="px-4 py-3">
                                    <span class="uppercase font-bold text-indigo-700"><?php echo e($t->plan); ?></span>
                                    <span class="text-slate-500">(<?php echo e(number_format($t->monthly_chat_limit)); ?>/mes)</span>
                                    <div class="mt-1">
                                        <?php if($t->crm_only_mode): ?>
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">Solo CRM</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">Web + CRM</span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td class="px-4 py-3 min-w-[190px]">
                                    <?php if($usingByok): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                                            <i class="fa-solid fa-key"></i> Usando llave propia (BYOK)
                                        </span>
                                        <span class="block text-[10px] text-slate-500 mt-1">
                                            Bolsa plat.: <?php echo e($isUnlimited ? 'Ilimitada' : '$' . number_format($remainingMxn, 2) . ' MXN'); ?>

                                        </span>
                                    <?php elseif($isUnlimited): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 font-bold text-[10px]">
                                            <i class="fa-solid fa-infinity"></i> Ilimitado (Plataforma)
                                        </span>
                                        <span class="block text-[10px] text-slate-500 mt-1">
                                            Gastado: $<?php echo e(number_format($spentMxn, 2)); ?> MXN · <?php echo e(number_format($totalTokens)); ?> tok
                                        </span>
                                    <?php else: ?>
                                        <div class="flex items-center justify-between text-[11px] font-bold">
                                            <span class="<?php echo e($isExhausted ? 'text-rose-600' : 'text-slate-800'); ?>">
                                                $<?php echo e(number_format($remainingMxn, 2)); ?> disp.
                                            </span>
                                            <span class="text-slate-400 font-normal">
                                                de $<?php echo e(number_format($limitMxn, 2)); ?>

                                            </span>
                                        </div>
                                        <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1 overflow-hidden">
                                            <div class="h-1.5 rounded-full"
                                                 style="width: <?php echo e($percentUsed); ?>%; background-color: <?php echo e(($isExhausted || $percentUsed >= 85) ? '#e11d48' : '#10b981'); ?>;"></div>
                                        </div>
                                        <div class="flex items-center justify-between text-[10px] text-slate-500 mt-1">
                                            <span>Gastado: $<?php echo e(number_format($spentMxn, 2)); ?></span>
                                            <?php if($t->ai_allow_byok): ?>
                                                <span class="text-emerald-700 font-semibold">BYOK: Sí</span>
                                            <?php else: ?>
                                                <span class="text-slate-400 font-semibold">BYOK: No</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td class="px-4 py-3 font-mono text-[11px] select-all text-slate-600"><?php echo e($t->api_key); ?></td>

                                <td class="px-4 py-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full font-bold <?php echo e($t->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'); ?>">
                                        <?php echo e($t->is_active ? 'Activo' : 'Suspendido'); ?>

                                    </span>
                                </td>

                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <?php if($t->id !== 1): ?>
                                            <button type="button"
                                                    @click="openHandover(<?php echo e($t->id); ?>, <?php echo \Illuminate\Support\Js::from($t->name)->toHtml() ?>)"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold transition"
                                                    title="Ceder este sitio a la cuenta de un cliente">
                                                <i class="fa-solid fa-share-from-square"></i> Ceder
                                            </button>
                                        <?php endif; ?>

                                        <button type="button" @click="editing = !editing"
                                                class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold transition">
                                            <i class="fa-solid fa-pen-to-square mr-1"></i>
                                            <span x-text="editing ? 'Cerrar' : 'Editar'"></span>
                                        </button>

                                        <?php if($t->id !== 1): ?>
                                            <form method="POST" action="<?php echo e(route('admin.tenants.toggle', $t)); ?>">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('PATCH'); ?>
                                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 font-semibold text-slate-700 transition">
                                                    <?php echo e($t->is_active ? 'Suspender' : 'Activar'); ?>

                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <!-- Fila Desplegable de Edición y Recarga de Saldo IA -->
                            <tr x-show="editing" x-transition style="display: none;" class="bg-slate-50/90">
                                <td colspan="7" class="px-6 py-5 space-y-5">
                                    <form method="POST" action="<?php echo e(route('admin.tenants.update', $t)); ?>" class="space-y-4">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PUT'); ?>

                                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Nombre del Negocio *</label>
                                                <input type="text" name="name" value="<?php echo e($t->name); ?>" required class="w-full rounded-xl border-slate-300 text-xs">
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Dominio Personalizado</label>
                                                <input type="text" name="custom_domain" value="<?php echo e($t->custom_domain); ?>" placeholder="Ej. cliente.com" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Plan Contratado *</label>
                                                <select name="plan" class="w-full rounded-xl border-slate-300 text-xs font-bold">
                                                    <option value="emprendedor" <?php echo e($t->plan === 'emprendedor' ? 'selected' : ''); ?>>Emprendedor</option>
                                                    <option value="negocio" <?php echo e($t->plan === 'negocio' ? 'selected' : ''); ?>>Negocio</option>
                                                    <option value="pro" <?php echo e($t->plan === 'pro' ? 'selected' : ''); ?>>Pro Omnicanal</option>
                                                </select>
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Límite Mensual Chats *</label>
                                                <input type="number" name="monthly_chat_limit" value="<?php echo e($t->monthly_chat_limit); ?>" required class="w-full rounded-xl border-slate-300 text-xs">
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Tope Saldo IA (MXN)</label>
                                                <input type="number" step="0.01" min="0" name="ai_credit_limit_mxn"
                                                       value="<?php echo e($t->ai_credit_limit_mxn !== null ? number_format((float) $t->ai_credit_limit_mxn, 2, '.', '') : ''); ?>"
                                                       placeholder="Vacío = Ilimitado"
                                                       class="w-full rounded-xl border-slate-300 text-xs">
                                            </div>
                                        </div>

                                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-1">
                                            <div class="flex flex-wrap items-center gap-5">
                                                <?php if($t->id !== 1): ?>
                                                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                                                        <input type="hidden" name="crm_only_mode" value="0">
                                                        <input type="checkbox" name="crm_only_mode" value="1" <?php echo e($t->crm_only_mode ? 'checked' : ''); ?> class="rounded text-indigo-600">
                                                        Modo Solo Chat + CRM
                                                    </label>
                                                <?php else: ?>
                                                    <span class="text-[11px] text-slate-500">El Tenant principal conserva siempre acceso completo a todos los módulos.</span>
                                                <?php endif; ?>

                                                <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                                                    <input type="hidden" name="ai_allow_byok" value="0">
                                                    <input type="checkbox" name="ai_allow_byok" value="1" <?php echo e($t->ai_allow_byok ? 'checked' : ''); ?> class="rounded text-emerald-600">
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

                                            <?php if(!$isUnlimited): ?>
                                                <?php $__currentLoopData = [20, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $preset): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <form method="POST" action="<?php echo e(route('admin.tenants.ai-topup', $t)); ?>" class="inline">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="amount_mxn" value="<?php echo e($preset); ?>">
                                                        <button type="submit"
                                                                class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 font-bold text-xs transition">
                                                            +$<?php echo e($preset); ?> MXN
                                                        </button>
                                                    </form>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                                                <form method="POST" action="<?php echo e(route('admin.tenants.ai-topup', $t)); ?>" class="inline-flex items-center gap-1.5">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="number" step="1" min="1" name="amount_mxn" required placeholder="Otro monto"
                                                           class="w-28 rounded-lg border-slate-300 text-xs py-1">
                                                    <button type="submit"
                                                            class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition">
                                                        Acreditar
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-500">Este cliente opera en modo Ilimitado. Define un tope arriba si deseas asignarle bolsa.</span>
                                            <?php endif; ?>
                                        </div>

                                        <form method="POST" action="<?php echo e(route('admin.tenants.ai-reset', $t)); ?>"
                                              onsubmit="return confirm('¿Reiniciar a $0.00 MXN el consumo de IA en plataforma de <?php echo e(addslashes($t->name)); ?>?');">
                                            <?php echo csrf_field(); ?>
                                            <button type="submit"
                                                    class="px-3.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs transition">
                                                <i class="fa-solid fa-rotate-left mr-1"></i> Reiniciar Consumo Plataforma ($<?php echo e(number_format($spentMxn, 2)); ?>)
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </table>
            </div>
        </div>

        
        <?php $availableClients = $clientUsers ?? collect(); ?>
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
                    <?php echo csrf_field(); ?>

                    <p class="text-xs text-slate-600 leading-relaxed">
                        El cliente podrá administrar este sitio desde su propia cuenta en el selector <strong>Sitio Activo</strong>. Tú conservarás acceso como Super Admin.
                    </p>

                    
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
                                <?php $__currentLoopData = $availableClients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cUser): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($cUser->email); ?>">
                                        <?php echo e($cUser->name); ?> (<?php echo e($cUser->email); ?>)
                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <?php if($availableClients->isEmpty()): ?>
                                <p class="text-[11px] text-amber-600 mt-1">
                                    Aún no hay cuentas de clientes registradas. Usa la pestaña «Crear cuenta nueva».
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    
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
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/tenants/index.blade.php ENDPATH**/ ?>