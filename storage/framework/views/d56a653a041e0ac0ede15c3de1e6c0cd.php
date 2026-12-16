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
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900">Suscripción y Facturación</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Administra tu plan, método de pago, recibos y cambio entre Plan Mensual y Plan Anual.
                </p>
            </div>

            <?php if($tenant && $tenant->stripe_customer_id): ?>
                <form method="POST" action="<?php echo e(route('admin.billing.portal')); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                        Abrir Portal de Facturación (Stripe)
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <?php if(request('checkout') === 'success'): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">
                ¡Suscripción confirmada! Tu cuenta y saldo de IA se activan automáticamente en unos segundos.
            </div>
        <?php endif; ?>
        <?php if(request('checkout') === 'canceled'): ?>
            <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl text-sm font-medium">
                El proceso de pago fue cancelado. Puedes reintentar cuando desees.
            </div>
        <?php endif; ?>
        <?php if(session('error')): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm font-medium"><?php echo e(session('error')); ?></div>
        <?php endif; ?>

        <!-- Estado Actual -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Estado de la cuenta</div>
                <div class="text-lg font-black text-slate-900 mt-1 uppercase">
                    <?php echo e(str_replace('_', ' ', $tenant->subscription_status ?? 'active')); ?>

                </div>
            </div>
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Plan actual</div>
                <div class="text-lg font-black text-slate-900 mt-1">
                    <?php if($tenant->billing_cycle === 'annual'): ?>
                        Plan Anual ($3,500 MXN/año)
                    <?php elseif($tenant->billing_cycle === 'monthly'): ?>
                        Plan Mensual ($350 MXN/mes)
                    <?php else: ?>
                        Sin suscripción vinculada
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Vigencia / Fin de prueba</div>
                <div class="text-lg font-black text-slate-900 mt-1">
                    <?php if($tenant->subscription_status === 'trialing' && $tenant->trial_ends_at): ?>
                        Prueba hasta <?php echo e($tenant->trial_ends_at->format('d/m/Y')); ?>

                    <?php elseif($tenant->subscription_ends_at): ?>
                        Renueva el <?php echo e($tenant->subscription_ends_at->format('d/m/Y')); ?>

                    <?php else: ?>
                        —
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Selección de Plan si aún no tiene suscripción activa/trial -->
        <?php if(!in_array($tenant->subscription_status, ['active', 'trialing', 'internal'], true)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase text-indigo-600">Sin plazos forzosos</span>
                        <h2 class="text-xl font-black text-slate-900 mt-1">Plan Mensual</h2>
                        <div class="mt-3 flex items-baseline gap-1">
                            <span class="text-3xl font-black text-slate-900">$350</span>
                            <span class="text-xs font-bold text-slate-500">MXN / mes</span>
                        </div>
                        <ul class="mt-4 space-y-2 text-xs text-slate-600">
                            <li>• <?php echo e(!$tenant->ai_trial_used ? '30 días gratis hoy + $10 MXN de IA para probar' : 'Activación inmediata'); ?></li>
                            <li>• $50 MXN mensuales de saldo IA incluidos al renovar</li>
                            <li>• CMS IA, CRM, ChatBot, Catálogo WhatsApp y Blog</li>
                        </ul>
                    </div>
                    <form method="POST" action="<?php echo e(route('admin.billing.subscribe', 'monthly')); ?>" class="mt-6">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                            <?php echo e(!$tenant->ai_trial_used ? 'Empezar 30 días gratis (Mensual)' : 'Contratar Plan Mensual'); ?>

                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl border-2 border-indigo-600 p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">2 meses gratis + $150 MXN bono IA</span>
                        <h2 class="text-xl font-black text-slate-900 mt-2">Plan Anual</h2>
                        <div class="mt-3 flex items-baseline gap-1">
                            <span class="text-3xl font-black text-slate-900">$3,500</span>
                            <span class="text-xs font-bold text-slate-500">MXN / año ($291.66/mes)</span>
                        </div>
                        <ul class="mt-4 space-y-2 text-xs text-slate-600">
                            <li>• <?php echo e(!$tenant->ai_trial_used ? '30 días gratis hoy + $10 MXN de IA para probar' : 'Ahorro directo de $700 MXN al año'); ?></li>
                            <li>• $50 MXN de saldo IA cada mes (12 ciclos)</li>
                            <li>• +$150 MXN de bono de bienvenida que nunca caduca</li>
                        </ul>
                    </div>
                    <form method="POST" action="<?php echo e(route('admin.billing.subscribe', 'annual')); ?>" class="mt-6">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                            <?php echo e(!$tenant->ai_trial_used ? 'Empezar 30 días gratis (Anual)' : 'Contratar Plan Anual'); ?>

                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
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
<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/billing/index.blade.php ENDPATH**/ ?>