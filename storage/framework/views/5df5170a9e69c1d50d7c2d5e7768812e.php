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
     <?php $__env->slot('header', null, []); ?> 
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-bold text-2xl text-brandDark uppercase tracking-widest leading-tight">
                Catálogo de Productos
            </h2>
            <div class="flex items-center gap-2">
                <a href="<?php echo e(route('admin.product-categories.index')); ?>" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                    <i class="fa-solid fa-folder-tree mr-1"></i> Categorías
                </a>
                <a href="<?php echo e(route('admin.products.create')); ?>" class="px-4 py-2 bg-brandDark hover:bg-brandLight text-white text-xs font-bold rounded-xl transition shadow-sm">
                    <i class="fa-solid fa-plus mr-1"></i> Nuevo Producto
                </a>
            </div>
        </div>
     <?php $__env->endSlot(); ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <?php if(session('success')): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium"><?php echo e(session('success')); ?></div>
        <?php endif; ?>

        <form method="GET" class="flex gap-2 max-w-md">
            <input type="text" name="q" value="<?php echo e(request('q')); ?>" placeholder="Buscar por nombre o SKU..."
                   class="flex-1 px-4 py-2 rounded-xl border border-slate-300 text-sm">
            <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-xs font-bold rounded-xl">Buscar</button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                    <tr>
                        <th class="px-4 py-3 text-left">Producto</th>
                        <th class="px-4 py-3 text-left">Categoría</th>
                        <th class="px-4 py-3 text-left">Precio</th>
                        <th class="px-4 py-3 text-center">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <?php if($product->image): ?>
                                        <img src="<?php echo e($product->image); ?>" class="w-11 h-11 rounded-lg object-cover border border-slate-200">
                                    <?php else: ?>
                                        <div class="w-11 h-11 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400">
                                            <i class="fa-solid fa-box"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="font-bold text-slate-900"><?php echo e($product->name); ?></div>
                                        <div class="text-[11px] text-slate-400">
                                            <?php echo e($product->sku ? 'SKU: ' . $product->sku . ' · ' : ''); ?>/<?php echo e($product->slug); ?>

                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600"><?php echo e($product->category?->name ?? '—'); ?></td>
                            <td class="px-4 py-3 font-bold text-slate-900"><?php echo e($product->formattedPrice()); ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo e($product->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'); ?>">
                                    <?php echo e($product->is_active ? 'Activo' : 'Oculto'); ?>

                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <a href="<?php echo e(route('admin.products.edit', $product)); ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">
                                    Editar
                                </a>
                                <form method="POST" action="<?php echo e(route('admin.products.destroy', $product)); ?>" class="inline" onsubmit="return confirm('¿Eliminar este producto?');">
                                    <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold">
                                        Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-400">Aún no has agregado productos a tu catálogo.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($products->hasPages()): ?>
            <div><?php echo e($products->links()); ?></div>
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
<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/products/index.blade.php ENDPATH**/ ?>