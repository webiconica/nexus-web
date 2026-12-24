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
                <?php echo e(__('Constructor de Menús')); ?>

            </h2>
            <a href="<?php echo e(route('admin.settings.index')); ?>" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                <i class="fa-solid fa-sliders mr-1"></i> Ajustes de Header y Footer
            </a>
        </div>
     <?php $__env->endSlot(); ?>

    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

    <?php
        $headerItems = $menuItems->filter(fn ($i) => ($i->location ?? 'header') === 'header')->values();
        $footerItems = $menuItems->filter(fn ($i) => ($i->location ?? 'header') === 'footer')->values();

        $rootOptions = $menuItems->map(fn ($i) => [
            'id'       => $i->id,
            'title'    => $i->title,
            'location' => $i->location ?? 'header',
        ])->values();
    ?>

    <div class="py-10" x-data="menuManager()" x-init="init()">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <?php if(session('success')): ?>
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 font-semibold text-sm flex items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?php echo e(session('success')); ?></span>
                </div>
            <?php endif; ?>

            <?php if($errors->any()): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Notificación flotante de reordenado -->
            <div x-show="toast.show" x-transition
                 class="fixed bottom-6 right-6 z-50 bg-brandDark text-white px-5 py-3 rounded-2xl shadow-2xl flex items-center gap-3 border border-brandLight/20 text-sm font-semibold"
                 style="display: none;">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
                <span x-text="toast.message"></span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- COLUMNA IZQUIERDA: Accesos rápidos + Formulario -->
                <div class="lg:col-span-4 bg-white p-6 rounded-3xl shadow-sm border border-gray-100 space-y-5">
                    <h3 class="font-bold text-lg text-brandDark border-b pb-3">Añadir al Menú</h3>

                    <!-- Accesos Rápidos del Sistema -->
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-gray-500 mb-2">Accesos Rápidos (1 clic)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="setQuickLink('Inicio', '/')"
                                    class="px-3 py-2 rounded-xl bg-gray-50 hover:bg-indigo-50 border border-gray-200 hover:border-indigo-300 text-xs font-bold text-gray-700 hover:text-indigo-700 transition text-left flex items-center gap-2">
                                <i class="fa-solid fa-house text-indigo-500"></i> Inicio
                            </button>
                            <button type="button" @click="setQuickLink('Catálogo', '/catalogo')"
                                    class="px-3 py-2 rounded-xl bg-gray-50 hover:bg-indigo-50 border border-gray-200 hover:border-indigo-300 text-xs font-bold text-gray-700 hover:text-indigo-700 transition text-left flex items-center gap-2">
                                <i class="fa-solid fa-store text-indigo-500"></i> Catálogo
                            </button>
                            <button type="button" @click="setQuickLink('Blog', '/blog')"
                                    class="px-3 py-2 rounded-xl bg-gray-50 hover:bg-indigo-50 border border-gray-200 hover:border-indigo-300 text-xs font-bold text-gray-700 hover:text-indigo-700 transition text-left flex items-center gap-2">
                                <i class="fa-solid fa-newspaper text-indigo-500"></i> Blog
                            </button>
                            <button type="button" @click="setQuickLink('Mi Pedido', '#carrito')"
                                    class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-xs font-bold text-emerald-800 transition text-left flex items-center gap-2">
                                <i class="fa-solid fa-cart-shopping text-emerald-600"></i> Abrir Carrito
                            </button>
                        </div>
                    </div>

                    <!-- Selectores Rápidos por Módulo -->
                    <div class="space-y-3 pt-1">
                        <?php if($pages->isNotEmpty()): ?>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Vincular Página</label>
                                <select @change="setFromSelect($event)" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:outline-none">
                                    <option value="">-- Seleccionar Página --</option>
                                    <?php $__currentLoopData = $pages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($page->slug === 'inicio' ? '/' : '/' . $page->slug); ?>" data-title="<?php echo e($page->title); ?>">
                                            <?php echo e($page->title); ?> (/<?php echo e($page->slug); ?>)
                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <?php if($productCategories->isNotEmpty()): ?>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Categoría de Catálogo</label>
                                <select @change="setFromSelect($event)" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:outline-none">
                                    <option value="">-- Seleccionar Categoría de Tienda --</option>
                                    <?php $__currentLoopData = $productCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pCat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="/catalogo/categoria/<?php echo e($pCat->slug); ?>" data-title="<?php echo e($pCat->name); ?>">
                                            <?php echo e($pCat->parent_id ? '↳ ' : ''); ?><?php echo e($pCat->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <?php if($products->isNotEmpty()): ?>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Producto del Catálogo</label>
                                <select @change="setFromSelect($event)" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:outline-none">
                                    <option value="">-- Seleccionar Producto --</option>
                                    <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="/catalogo/<?php echo e($prod->slug); ?>" data-title="<?php echo e($prod->name); ?>">
                                            <?php echo e(\Illuminate\Support\Str::limit($prod->name, 38)); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <?php if($postCategories->isNotEmpty()): ?>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Categoría de Blog</label>
                                <select @change="setFromSelect($event)" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:outline-none">
                                    <option value="">-- Seleccionar Categoría de Blog --</option>
                                    <?php $__currentLoopData = $postCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $bCat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="/blog?categoria=<?php echo e($bCat->slug); ?>" data-title="<?php echo e($bCat->name); ?>">
                                            <?php echo e($bCat->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <?php if($posts->isNotEmpty()): ?>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">Artículo de Blog</label>
                                <select @change="setFromSelect($event)" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:outline-none">
                                    <option value="">-- Seleccionar Artículo --</option>
                                    <?php $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="/blog/<?php echo e($post->slug); ?>" data-title="<?php echo e($post->title); ?>">
                                            <?php echo e(\Illuminate\Support\Str::limit($post->title, 38)); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        <?php endif; ?>
                    </div>

                    <hr class="border-gray-100">

                    <!-- Formulario de Creación -->
                    <form action="<?php echo e(route('admin.menu.store')); ?>" method="POST" class="space-y-4">
                        <?php echo csrf_field(); ?>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Ubicación del Botón *</label>
                            <select name="location" x-model="formLocation" @change="formParentId = ''" required
                                    class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none font-semibold text-brandDark">
                                <option value="header">Encabezado (Header)</option>
                                <option value="footer">Pie de página (Footer)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Texto del Enlace *</label>
                            <input type="text" name="title" x-model="formTitle" required placeholder="Ej. Catálogo, Blog o Mi Pedido"
                                   class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">URL / Ruta *</label>
                            <input type="text" name="url" x-model="formUrl" required placeholder="Ej. /catalogo, /blog o #carrito"
                                   class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none font-mono text-xs">
                            <p class="text-[11px] text-gray-400 mt-1">Usa <code class="font-mono text-emerald-700">#carrito</code> para que el enlace abra el drawer del pedido.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Elemento Padre (Submenú de)</label>
                            <select name="parent_id" x-model="formParentId"
                                    class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                                <option value="">-- Ninguno (Botón Principal) --</option>
                                <template x-for="parent in availableParents(formLocation)" :key="parent.id">
                                    <option :value="String(parent.id)" x-text="parent.title"></option>
                                </template>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Destino</label>
                                <select name="target" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none">
                                    <option value="_self">Misma pestaña (_self)</option>
                                    <option value="_blank">Nueva pestaña (_blank)</option>
                                </select>
                            </div>
                            <div class="flex items-center pt-5">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_button" value="1" class="w-4 h-4 rounded text-brandDark border-gray-300">
                                    <span class="text-xs font-bold text-gray-700 uppercase">Es Botón CTA</span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="w-full py-3 bg-brandDark hover:bg-brandLight text-white font-bold rounded-xl transition shadow-md text-sm">
                            + Agregar al Menú
                        </button>
                    </form>
                </div>

                <!-- COLUMNA DERECHA: Pestañas Header / Footer con Drag & Drop Independiente -->
                <div class="lg:col-span-8 bg-white p-6 rounded-3xl shadow-sm border border-gray-100 space-y-6">
                    <div class="flex flex-wrap justify-between items-center gap-3 border-b pb-4">
                        <div>
                            <h3 class="font-bold text-lg text-brandDark">Estructura del Menú</h3>
                            <p class="text-xs text-gray-400">Arrastra desde las barras para reordenar y pulsa el lápiz para editar.</p>
                        </div>

                        <!-- Selector de Pestañas -->
                        <div class="inline-flex bg-gray-100 p-1 rounded-xl">
                            <button type="button" @click="switchTab('header')"
                                    :class="activeTab === 'header' ? 'bg-white text-brandDark shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                                    class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-2">
                                <i class="fa-solid fa-window-maximize"></i>
                                <span>Header (<?php echo e($headerItems->count()); ?>)</span>
                            </button>
                            <button type="button" @click="switchTab('footer')"
                                    :class="activeTab === 'footer' ? 'bg-white text-brandDark shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                                    class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-2">
                                <i class="fa-solid fa-shoe-prints"></i>
                                <span>Footer (<?php echo e($footerItems->count()); ?>)</span>
                            </button>
                        </div>
                    </div>

                    <?php $__currentLoopData = ['header' => $headerItems, 'footer' => $footerItems]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $locKey => $itemsCollection): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div x-show="activeTab === '<?php echo e($locKey); ?>'" style="display: none;">
                            <?php if($itemsCollection->isEmpty()): ?>
                                <div class="p-8 text-center text-gray-400 bg-gray-50 rounded-2xl border border-dashed border-gray-200 text-sm">
                                    No hay enlaces configurados en <strong><?php echo e($locKey === 'header' ? 'Encabezado (Header)' : 'Pie de página (Footer)'); ?></strong>.
                                    <?php if($locKey === 'footer'): ?>
                                        <span class="block text-xs mt-1">Mientras esté vacío, el pie de página mostrará automáticamente los enlaces del Header.</span>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div id="menu-list-<?php echo e($locKey); ?>" class="space-y-3">
                                    <?php $__currentLoopData = $itemsCollection; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $hasChildren = $item->children->isNotEmpty();
                                            $itemData = $item->only(['id', 'location', 'parent_id', 'title', 'url', 'target', 'is_button']);
                                        ?>
                                        <div class="menu-item-row bg-gray-50 border border-gray-200 rounded-2xl p-4 transition-all hover:border-gray-300" data-id="<?php echo e($item->id); ?>">
                                            <div class="flex items-center justify-between gap-4">
                                                <div class="flex items-center gap-3 min-w-0">
                                                    <i class="fa-solid fa-bars drag-handle text-gray-400 hover:text-brandDark cursor-grab active:cursor-grabbing text-base p-1 shrink-0"></i>
                                                    <div class="min-w-0">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="font-bold text-brandDark text-sm"><?php echo e($item->title); ?></span>
                                                            <?php if(trim((string) $item->url) === '#carrito'): ?>
                                                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">
                                                                    <i class="fa-solid fa-cart-shopping mr-0.5"></i> Carrito
                                                                </span>
                                                            <?php endif; ?>
                                                            <?php if($item->is_button): ?>
                                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">CTA</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <span class="text-xs font-mono text-gray-500 truncate block"><?php echo e($item->url); ?></span>
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <button type="button"
                                                            @click="openEdit(<?php echo e(\Illuminate\Support\Js::from($itemData)); ?>, <?php echo e($hasChildren ? 'true' : 'false'); ?>)"
                                                            class="text-indigo-500 hover:text-indigo-700 hover:bg-indigo-50 text-sm p-1.5 rounded-lg transition"
                                                            title="Editar">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </button>
                                                    <form action="<?php echo e(route('admin.menu.destroy', $item)); ?>" method="POST" onsubmit="return confirm('¿Eliminar este elemento y todos sus submenús?')">
                                                        <?php echo csrf_field(); ?>
                                                        <?php echo method_field('DELETE'); ?>
                                                        <button type="submit" class="text-red-400 hover:text-red-600 hover:bg-red-50 text-sm p-1.5 rounded-lg transition" title="Eliminar">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>

                                            <?php if($hasChildren): ?>
                                                <div class="sub-items-list mt-3 pl-6 border-l-2 border-brandLight/40 space-y-2" data-parent-id="<?php echo e($item->id); ?>">
                                                    <?php $__currentLoopData = $item->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <?php
                                                            $childData = $child->only(['id', 'location', 'parent_id', 'title', 'url', 'target', 'is_button']);
                                                        ?>
                                                        <div class="menu-subitem-row flex items-center justify-between bg-white border border-gray-200 rounded-xl p-3 hover:border-gray-300 transition-all" data-id="<?php echo e($child->id); ?>">
                                                            <div class="flex items-center gap-3 min-w-0">
                                                                <i class="fa-solid fa-bars drag-handle-sub text-gray-300 hover:text-brandDark cursor-grab active:cursor-grabbing text-xs p-1 shrink-0"></i>
                                                                <div class="min-w-0">
                                                                    <div class="flex items-center gap-2">
                                                                        <span class="font-semibold text-gray-800 text-xs"><?php echo e($child->title); ?></span>
                                                                        <?php if(trim((string) $child->url) === '#carrito'): ?>
                                                                            <span class="px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[9px] font-bold uppercase">Carrito</span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <span class="block text-[10px] font-mono text-gray-400 truncate"><?php echo e($child->url); ?></span>
                                                                </div>
                                                            </div>
                                                            <div class="flex items-center gap-1 shrink-0">
                                                                <button type="button"
                                                                        @click="openEdit(<?php echo e(\Illuminate\Support\Js::from($childData)); ?>, false)"
                                                                        class="text-indigo-500 hover:text-indigo-700 text-xs p-1.5 rounded-lg transition"
                                                                        title="Editar">
                                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                                </button>
                                                                <form action="<?php echo e(route('admin.menu.destroy', $child)); ?>" method="POST" onsubmit="return confirm('¿Eliminar este submenú?')">
                                                                    <?php echo csrf_field(); ?>
                                                                    <?php echo method_field('DELETE'); ?>
                                                                    <button type="submit" class="text-red-400 hover:text-red-600 text-xs p-1.5 rounded-lg transition" title="Eliminar">
                                                                        <i class="fa-solid fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

            </div>
        </div>

        <!-- MODAL DE EDICIÓN -->
        <div x-show="editOpen" style="display: none;" class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="editOpen = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-5">
                <div class="flex items-center justify-between border-b pb-3">
                    <h3 class="font-black text-brandDark text-base">Editar Elemento del Menú</h3>
                    <button type="button" @click="editOpen = false" class="text-gray-400 hover:text-gray-700 text-xl font-bold">×</button>
                </div>

                <form method="POST" :action="editAction" class="space-y-4">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Ubicación *</label>
                        <select name="location" x-model="editForm.location" @change="editForm.parent_id = ''"
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold text-brandDark">
                            <option value="header">Encabezado (Header)</option>
                            <option value="footer">Pie de página (Footer)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Texto del Enlace *</label>
                        <input type="text" name="title" x-model="editForm.title" required
                               class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">URL / Ruta *</label>
                        <input type="text" name="url" x-model="editForm.url" required
                               class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Elemento Padre (Submenú de)</label>
                        <select name="parent_id" x-model="editForm.parent_id" :disabled="editHasChildren"
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm disabled:opacity-50">
                            <option value="">-- Ninguno (Botón Principal) --</option>
                            <template x-for="parent in availableParents(editForm.location, editForm.id)" :key="parent.id">
                                <option :value="String(parent.id)" x-text="parent.title"></option>
                            </template>
                        </select>
                        <p x-show="editHasChildren" class="text-[11px] text-amber-600 mt-1">
                            Este botón ya tiene submenús y debe mantenerse como elemento principal.
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Destino</label>
                            <select name="target" x-model="editForm.target"
                                    class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                                <option value="_self">Misma pestaña (_self)</option>
                                <option value="_blank">Nueva pestaña (_blank)</option>
                            </select>
                        </div>
                        <div class="flex items-center pt-5">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="is_button" value="1" x-model="editForm.is_button" class="w-4 h-4 rounded text-brandDark border-gray-300">
                                <span class="text-xs font-bold text-gray-700 uppercase">Es Botón CTA</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editOpen = false" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold">
                            Cancelar
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-brandDark hover:bg-brandLight text-white text-xs font-bold shadow">
                            Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    function menuManager() {
        const allRoots = <?php echo json_encode($rootOptions, 15, 512) ?>;

        return {
            activeTab: <?php echo \Illuminate\Support\Js::from(session('active_tab', 'header'))->toHtml() ?>,
            formLocation: <?php echo \Illuminate\Support\Js::from(session('active_tab', 'header'))->toHtml() ?>,
            formParentId: '',
            formTitle: '',
            formUrl: '',
            toast: { show: false, message: '' },

            editOpen: false,
            editAction: '',
            editHasChildren: false,
            editForm: {
                id: null,
                location: 'header',
                parent_id: '',
                title: '',
                url: '',
                target: '_self',
                is_button: false,
            },

            init() {
                this.$nextTick(() => {
                    this.initSortableFor('header');
                    this.initSortableFor('footer');
                });
            },

            switchTab(tab) {
                this.activeTab = tab;
                this.formLocation = tab;
                this.formParentId = '';
            },

            availableParents(location, excludeId = null) {
                return allRoots.filter(r => r.location === location && Number(r.id) !== Number(excludeId));
            },

            setQuickLink(title, url) {
                this.formTitle = title;
                this.formUrl = url;
            },

            setFromSelect(event) {
                const select = event.target;
                if (!select.value) return;
                const opt = select.options[select.selectedIndex];
                this.formUrl = select.value;
                this.formTitle = opt.getAttribute('data-title') || '';
                select.value = '';
            },

            openEdit(item, hasChildren) {
                this.editHasChildren = Boolean(hasChildren);
                this.editForm = {
                    id: item.id,
                    location: item.location || 'header',
                    parent_id: item.parent_id ? String(item.parent_id) : '',
                    title: item.title || '',
                    url: item.url || '',
                    target: item.target || '_self',
                    is_button: Boolean(item.is_button),
                };
                this.editAction = "<?php echo e(url('admin/menu')); ?>/" + item.id;
                this.editOpen = true;
            },

            showToast(msg) {
                this.toast.message = msg;
                this.toast.show = true;
                setTimeout(() => { this.toast.show = false; }, 3000);
            },

            initSortableFor(location) {
                const list = document.getElementById('menu-list-' + location);
                if (!list) return;

                Sortable.create(list, {
                    handle: '.drag-handle',
                    animation: 200,
                    ghostClass: 'opacity-40',
                    chosenClass: 'bg-indigo-50/50',
                    onEnd: () => this.saveOrder(location)
                });

                list.querySelectorAll('.sub-items-list').forEach(subList => {
                    Sortable.create(subList, {
                        handle: '.drag-handle-sub',
                        animation: 200,
                        ghostClass: 'opacity-40',
                        chosenClass: 'bg-indigo-50/50',
                        onEnd: () => this.saveOrder(location)
                    });
                });
            },

            async saveOrder(location) {
                const container = document.getElementById('menu-list-' + location);
                if (!container) return;

                const items = [];
                const parentRows = container.querySelectorAll(':scope > .menu-item-row');

                parentRows.forEach((row, index) => {
                    const parentId = row.dataset.id;
                    items.push({ id: parentId, parent_id: null, sort_order: index });

                    const subRows = row.querySelectorAll('.sub-items-list > .menu-subitem-row');
                    subRows.forEach((subRow, subIndex) => {
                        items.push({ id: subRow.dataset.id, parent_id: parentId, sort_order: subIndex });
                    });
                });

                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
                    const res = await fetch("<?php echo e(route('admin.menu.reorder')); ?>", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ items })
                    });

                    if (res.ok) {
                        this.showToast('Orden guardado correctamente');
                    }
                } catch (e) {
                    console.error('Error guardando el orden:', e);
                }
            }
        };
    }
    </script>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/menu/index.blade.php ENDPATH**/ ?>