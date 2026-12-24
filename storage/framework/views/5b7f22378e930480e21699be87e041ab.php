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
    <?php
        $currentTenant = \App\Services\TenantContext::current();
        if ($currentTenant && !empty($currentTenant->custom_domain)) {
            $postUrl = 'https://' . $currentTenant->custom_domain . '/blog/' . $post->slug;
        } elseif ($currentTenant && $currentTenant->id !== 1) {
            $postUrl = route('tenant.preview.blog.show', [$currentTenant->slug, $post->slug]);
        } else {
            $postUrl = route('blog.show', $post->slug);
        }
    ?>

     <?php $__env->slot('header', null, []); ?> 
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                <?php echo e(__('Editar Artículo:')); ?> <span class="text-brandLight"><?php echo e($post->title); ?></span>
            </h2>
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <?php if($post->is_published): ?>
                    <a href="<?php echo e($postUrl); ?>" target="_blank" class="text-sm text-brandLight hover:text-brandDark font-medium flex items-center gap-2 whitespace-nowrap">
                        <i class="fa-solid fa-eye"></i> Ver en el sitio
                    </a>
                <?php endif; ?>

                <?php echo $__env->make('admin.posts.partials.post-prompt-modal', [
                    'showTrigger'       => true,
                    'showExpandTrigger' => true,
                    'triggerLabel'      => 'Prompt Blog',
                    'defaultMode'       => 'expand',
                    'post'              => $post,
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                <?php echo $__env->make('admin.partials.ai-generator-modal', ['module' => 'posts'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                <a href="<?php echo e(route('admin.posts.index')); ?>" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold px-4 py-2 rounded-xl transition text-sm whitespace-nowrap">
                    <i class="fas fa-arrow-left mr-2"></i> Volver
                </a>
            </div>
        </div>
     <?php $__env->endSlot(); ?>

    <style>
        .CodeMirror {
            height: 600px;
            font-family: monospace;
            font-size: 14px;
            border-radius: 1rem;
        }
        .CodeMirror-focused { border-color: #9484f7; }
        .bfp-cover-frame {
            aspect-ratio: 16 / 9;
            width: 100%;
            overflow: hidden;
            background: #f1f5f9;
        }
        .bfp-cover-picker-backdrop {
            z-index: 105;
        }
    </style>

    <div class="py-10" x-data="mediaModal()" x-init="init()" @keydown.escape.window="handleEscape()">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            <?php if($errors->any()): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r-xl text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?php echo e(route('admin.posts.update', $post)); ?>" method="POST" class="space-y-8">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>

                <!-- CONTENIDO PRINCIPAL -->
                <div class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-gray-100 space-y-6">
                    <div class="flex flex-wrap justify-between items-center gap-2 border-b pb-2">
                        <h3 class="text-sm font-bold uppercase tracking-widest text-brandDark">Contenido Principal</h3>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="$dispatch('open-post-prompt', { mode: 'snippet', stepTab: 'multimedia' })"
                                    class="inline-flex items-center gap-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold py-1.5 px-3 rounded-lg transition shadow-sm border border-indigo-200"
                                    title="Generar un bloque extra con imágenes, videos, tabla o FAQ para insertar en el artículo">
                                <i class="fa-solid fa-photo-film"></i> + Bloque / Media Prompt
                            </button>

                            <button type="button" @click="openModal('', 'copy')"
                                    class="inline-flex items-center gap-1 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold py-1.5 px-3 rounded-lg transition shadow-sm border border-blue-200">
                                <i class="fas fa-images"></i> Biblioteca
                            </button>

                            <button type="button" @click="$dispatch('format-code')"
                                    class="inline-flex items-center gap-1 bg-purple-50 hover:bg-purple-100 text-purple-700 text-xs font-bold py-1.5 px-3 rounded-lg transition shadow-sm border border-purple-200">
                                <i class="fa-solid fa-wand-magic-sparkles"></i> Ordenar Código
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Título *</label>
                            <input type="text" name="title" value="<?php echo e(old('title', $post->title)); ?>" required class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-2">URL (Slug)</label>
                            <input type="text" name="slug" value="<?php echo e(old('slug', $post->slug)); ?>" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight font-mono text-sm text-gray-600">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-xs font-bold uppercase text-gray-500">Categoría</label>
                                <a href="<?php echo e(route('admin.post-categories.index')); ?>" class="text-[11px] font-bold text-brandLight hover:underline">
                                    + Gestionar
                                </a>
                            </div>
                            <select name="post_category_id" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-sm">
                                <option value="">— Sin categoría —</option>
                                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($category->id); ?>" <?php if(old('post_category_id', $post->post_category_id) == $category->id): echo 'selected'; endif; ?>>
                                        <?php echo e($category->name); ?><?php echo e(!$category->is_active ? ' (Oculta)' : ''); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Resumen (Excerpt)</label>
                        <textarea name="excerpt" rows="2" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight"><?php echo e(old('excerpt', $post->excerpt)); ?></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Cuerpo del Artículo (HTML)</label>
                        <div x-data="codeEditor()" @format-code.window="format()" class="border border-gray-200 rounded-2xl overflow-hidden shadow-sm">
                            <textarea x-ref="textarea" name="content" class="hidden"></textarea>
                            <script type="application/json" x-ref="initialData">
                                <?php echo json_encode(old('content', $post->content ?? '')); ?>

                            </script>
                        </div>
                    </div>
                </div>

                <!-- MULTIMEDIA (CON VISTA PREVIA) Y PUBLICACIÓN -->
                <div class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-gray-100 space-y-6">
                    <h3 class="text-sm font-bold uppercase tracking-widest text-brandDark border-b pb-2">Multimedia y Publicación</h3>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <!-- Imagen de Portada con vista previa visual -->
                        <div class="lg:col-span-7 bg-gray-50 border border-gray-200 rounded-2xl p-4 sm:p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <label class="block text-xs font-black uppercase tracking-wider text-brandDark">
                                        <i class="fa-solid fa-image text-brandLight mr-1"></i> Imagen de Portada
                                    </label>
                                    <p class="text-[11px] text-gray-500">Se muestra en el listado del blog, cabecera del artículo y como respaldo de <code>og:image</code>.</p>
                                </div>
                                <button type="button" x-show="featuredImage.trim()" @click="clearFeaturedImage()"
                                        class="text-[11px] font-bold text-rose-600 hover:underline">
                                    Quitar
                                </button>
                            </div>

                            <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm">
                                <div class="bfp-cover-frame relative flex items-center justify-center">
                                    <template x-if="featuredImage.trim() && !featuredImgError">
                                        <img :src="featuredImage" alt="Vista previa de portada"
                                             x-on:load="featuredImgError = false"
                                             x-on:error="featuredImgError = true"
                                             class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="featuredImage.trim() && featuredImgError">
                                        <div class="text-center p-6 text-rose-500 space-y-1">
                                            <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                                            <p class="text-xs font-bold">No se pudo cargar la vista previa de esta URL</p>
                                            <p class="text-[11px] text-slate-500">Verifica el enlace o elige otra imagen desde la Biblioteca.</p>
                                        </div>
                                    </template>
                                    <template x-if="!featuredImage.trim()">
                                        <div class="text-center p-6 text-slate-400 space-y-1.5">
                                            <i class="fa-regular fa-image text-3xl text-slate-300"></i>
                                            <p class="text-xs font-semibold text-slate-500">Sin imagen de portada seleccionada</p>
                                            <p class="text-[11px]">Recomendada horizontal 16:9 (1200×675 px).</p>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <input type="text" id="featured_image" name="featured_image"
                                       x-model="featuredImage"
                                       @input="featuredImgError = false"
                                       placeholder="https://tusitio.com/storage/media/..."
                                       class="flex-1 min-w-[200px] px-3.5 py-2.5 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-xs font-mono">
                                <button type="button" @click="openModal('featured_image')"
                                        class="bg-brandDark hover:bg-brandLight text-white px-3.5 py-2.5 rounded-xl flex items-center gap-1.5 text-xs font-bold transition shadow-sm whitespace-nowrap">
                                    <i class="fas fa-images"></i> Biblioteca
                                </button>
                                <button type="button" @click="openContentCoverPicker()"
                                        class="bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 px-3 py-2.5 rounded-xl flex items-center gap-1.5 text-xs font-bold transition whitespace-nowrap"
                                        title="Usar una imagen que ya esté insertada dentro del cuerpo del artículo">
                                    <i class="fa-solid fa-layer-group"></i> Del contenido
                                </button>
                            </div>
                        </div>

                        <!-- Programación y Estado -->
                        <div class="lg:col-span-5 space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Fecha de Publicación / Programación (Opcional)</label>
                                <input type="datetime-local" name="published_at" value="<?php echo e(old('published_at', $post->published_at?->format('Y-m-d\TH:i'))); ?>" class="w-full px-4 py-3 bg-gray-50 rounded-xl border border-gray-200 focus:outline-none focus:border-brandLight text-sm">
                                <p class="text-xs text-gray-400 mt-1">Si eliges una fecha futura, quedará programado y se publicará automáticamente al llegar esa hora.</p>
                            </div>

                            <div class="flex items-center gap-3 bg-gray-50 p-5 rounded-2xl border border-gray-200">
                                <input type="checkbox" name="is_published" id="is_published" value="1" class="w-6 h-6 text-brandLight rounded-lg focus:ring-brandLight" <?php echo e(old('is_published', $post->is_published) ? 'checked' : ''); ?>>
                                <label for="is_published" class="font-bold text-gray-700 cursor-pointer text-base">Artículo Publicado</label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- HERRAMIENTA SEO Y REDES SOCIALES (IA INTERNA + PROMPT EXTERNO) -->
                <?php echo $__env->make('admin.posts.partials.post-seo-panel', ['post' => $post], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                <div class="flex flex-wrap justify-end gap-4">
                    <a href="<?php echo e(route('admin.posts.index')); ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold px-6 py-3 rounded-xl transition text-sm">Cancelar</a>
                    <button type="submit" class="bg-brandDark hover:bg-brandLight text-white font-bold px-8 py-3 rounded-xl transition text-sm shadow-md">Actualizar Artículo</button>
                </div>
            </form>
        </div>

        <!-- SUB-MODAL: ELEGIR PORTADA DESDE LAS IMÁGENES DEL CONTENIDO -->
        <div x-show="contentCoverOpen" style="display: none;"
             @click.self="contentCoverOpen = false"
             class="bfp-cover-picker-backdrop fixed inset-0 flex items-center justify-center bg-slate-950/75 backdrop-blur-sm p-3">
            <div @click.stop class="bg-white rounded-2xl sm:rounded-3xl max-w-3xl w-full max-h-[82dvh] flex flex-col overflow-hidden shadow-2xl border border-gray-100">
                <div class="px-5 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-black uppercase text-brandDark">Elegir Portada desde el Contenido</h4>
                        <p class="text-[11px] text-gray-500">Haz clic en cualquier imagen insertada en el cuerpo del artículo.</p>
                    </div>
                    <button type="button" @click="contentCoverOpen = false" class="text-gray-400 hover:text-gray-800 text-xl">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto p-5 bg-gray-50/40">
                    <div x-show="contentCoverImages.length === 0" class="text-center py-10 text-xs text-gray-500">
                        <i class="fa-regular fa-images text-3xl text-gray-300 mb-2"></i>
                        <p>No se encontraron etiquetas <code class="font-mono"><img></code> dentro del cuerpo actual.</p>
                    </div>
                    <div x-show="contentCoverImages.length > 0" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                        <template x-for="(imgUrl, i) in contentCoverImages" :key="imgUrl + '_' + i">
                            <button type="button" @click="pickContentCover(imgUrl)"
                                    class="bg-white rounded-xl border border-gray-200 hover:border-brandLight hover:shadow-md overflow-hidden transition text-left">
                                <div class="aspect-video bg-gray-100 overflow-hidden">
                                    <img :src="imgUrl" class="w-full h-full object-cover">
                                </div>
                                <p class="p-2 text-[10px] font-mono text-gray-600 truncate" x-text="imgUrl"></p>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL BIBLIOTECA DE MEDIOS -->
        <div x-show="isModalOpen" style="display: none;"
             @click.self="isModalOpen = false"
             class="fixed inset-0 z-[100] flex items-center justify-center bg-brandDark/80 backdrop-blur-sm p-2 sm:p-4"
             x-transition>
            <div @click.stop class="bg-white rounded-3xl shadow-2xl w-full max-w-5xl h-[82vh] flex flex-col overflow-hidden">

                <div class="px-4 sm:px-6 py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3 bg-gray-50 shrink-0">
                    <h3 class="font-bold text-brandDark uppercase tracking-widest flex items-center gap-2 text-sm sm:text-base">
                        <i class="fas fa-images"></i> Biblioteca
                        <span x-show="isUploading" class="text-xs text-brandLight normal-case tracking-normal ml-2">
                            <i class="fas fa-spinner fa-spin"></i> Subiendo...
                        </span>
                    </h3>

                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                        <input type="text" x-model="mediaSearch" placeholder="Buscar archivo..."
                               class="w-36 sm:w-48 px-3 py-2 bg-white rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brandLight">

                        <label class="cursor-pointer bg-brandDark hover:bg-brandLight text-white px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold transition shadow-sm whitespace-nowrap">
                            <i class="fas fa-cloud-upload-alt mr-1"></i> Subir Imagen
                            <input type="file" multiple class="hidden" @change="uploadFiles">
                        </label>

                        <button type="button" @click="isModalOpen = false" class="text-gray-400 hover:text-red-500 transition text-2xl leading-none px-1">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-4 sm:p-6 bg-gray-50/50 relative">
                    <div x-show="isLoading" class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-gray-50/80 text-gray-400">
                        <i class="fas fa-spinner fa-spin text-4xl mb-4"></i>
                        <p>Cargando biblioteca...</p>
                    </div>

                    <div x-show="!isLoading && filteredMediaItems.length === 0" class="text-center py-12 text-xs text-gray-400">
                        No se encontraron archivos en tu biblioteca.
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4" x-show="!isLoading && filteredMediaItems.length > 0">
                        <template x-for="item in filteredMediaItems" :key="item.url">
                            <div class="group cursor-pointer bg-white rounded-xl border border-gray-200 overflow-hidden hover:border-brandLight hover:shadow-lg transition relative">

                                <button type="button" @click.stop="deleteFile(item.name)" class="absolute top-2 right-2 z-20 bg-red-500 text-white w-8 h-8 rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 hover:bg-red-600 transition-all shadow-md transform translate-y-2 group-hover:translate-y-0" title="Eliminar archivo">
                                    <i class="fas fa-trash-alt text-xs"></i>
                                </button>

                                <div class="aspect-square bg-gray-50 flex items-center justify-center relative" @click="selectItem(item.url)">
                                    <template x-if="item.is_image">
                                        <img :src="item.url" class="object-cover w-full h-full group-hover:scale-110 transition duration-500">
                                    </template>
                                    <template x-if="!item.is_image">
                                        <i class="fas fa-file text-4xl text-gray-400 group-hover:scale-110 transition duration-500"></i>
                                    </template>

                                    <div class="absolute inset-0 bg-brandDark/50 opacity-0 group-hover:opacity-100 flex items-center justify-center transition">
                                        <span class="bg-white text-brandDark px-3 py-1 rounded-full text-xs font-bold shadow-md" x-text="actionType === 'copy' ? 'Copiar URL' : 'Seleccionar'"></span>
                                    </div>
                                </div>
                                <div class="p-2 text-center border-t border-gray-50">
                                    <p class="text-[10px] text-gray-600 truncate font-semibold" x-text="item.name"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="post-media-init"><?php echo json_encode(['featured_image' => (string) old('featured_image', $post->featured_image ?? '')], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?></script>

    <script>
        function mediaModal() {
            return {
                isModalOpen: false,
                isLoading: false,
                isUploading: false,
                mediaItems: [],
                mediaSearch: '',
                targetInputId: '',
                actionType: 'input',

                featuredImage: '',
                featuredImgError: false,
                contentCoverOpen: false,
                contentCoverImages: [],

                init() {
                    try {
                        const initData = JSON.parse(document.getElementById('post-media-init')?.textContent || '{}');
                        this.featuredImage = initData.featured_image || '';
                    } catch (e) {
                        this.featuredImage = '';
                    }

                    this.$nextTick(() => {
                        const featEl = document.getElementById('featured_image');
                        if (featEl) {
                            const sync = () => {
                                this.featuredImage = featEl.value || '';
                                this.featuredImgError = false;
                            };
                            featEl.addEventListener('change', sync);
                        }
                    });
                },

                handleEscape() {
                    if (this.contentCoverOpen) {
                        this.contentCoverOpen = false;
                    } else if (this.isModalOpen) {
                        this.isModalOpen = false;
                    }
                },

                get filteredMediaItems() {
                    const q = (this.mediaSearch || '').trim().toLowerCase();
                    if (!q) return this.mediaItems;
                    return this.mediaItems.filter(i =>
                        (i.name || '').toLowerCase().includes(q) || (i.url || '').toLowerCase().includes(q)
                    );
                },

                clearFeaturedImage() {
                    this.featuredImage = '';
                    this.featuredImgError = false;
                    const featEl = document.getElementById('featured_image');
                    if (featEl) {
                        featEl.value = '';
                        featEl.dispatchEvent(new Event('input', { bubbles: true }));
                        featEl.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                },

                openContentCoverPicker() {
                    const ta = document.querySelector('textarea[name="content"]');
                    const html = (ta && ta._cmInstance && typeof ta._cmInstance.getValue === 'function')
                        ? ta._cmInstance.getValue()
                        : (window.editor && typeof window.editor.getValue === 'function'
                            ? window.editor.getValue()
                            : (ta ? ta.value || '' : ''));

                    const imgs = [];
                    if (html.trim()) {
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        Array.from(doc.querySelectorAll('img')).forEach((el) => {
                            const src = (el.getAttribute('src') || '').trim();
                            if (!src || src.startsWith('data:') || imgs.includes(src)) return;
                            imgs.push(src);
                        });
                    }
                    this.contentCoverImages = imgs;
                    this.contentCoverOpen = true;
                },

                pickContentCover(url) {
                    this.featuredImage = url;
                    this.featuredImgError = false;
                    const featEl = document.getElementById('featured_image');
                    if (featEl) {
                        featEl.value = url;
                        featEl.dispatchEvent(new Event('input', { bubbles: true }));
                        featEl.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    this.contentCoverOpen = false;
                },

                async openModal(target, action = 'input') {
                    this.targetInputId = target;
                    this.actionType = action;
                    this.mediaSearch = '';
                    this.isModalOpen = true;

                    if (this.mediaItems.length === 0) {
                        await this.fetchMedia();
                    }
                },

                async fetchMedia() {
                    this.isLoading = true;
                    try {
                        let res = await fetch("<?php echo e(route('admin.media.api')); ?>");
                        let data = await res.json();
                        this.mediaItems = Array.isArray(data) ? data : [];
                    } catch (error) {
                        console.error('Error cargando medios:', error);
                    }
                    this.isLoading = false;
                },

                selectItem(url) {
                    if (this.actionType === 'copy') {
                        navigator.clipboard.writeText(url).then(() => {
                            alert('¡URL copiada al portapapeles! Ya puedes pegarla en tu editor.');
                            this.isModalOpen = false;
                        });
                    } else {
                        const input = document.getElementById(this.targetInputId);
                        if (input) {
                            input.value = url;
                            input.dispatchEvent(new Event('input', { bubbles: true }));
                            input.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        if (this.targetInputId === 'featured_image') {
                            this.featuredImage = url;
                            this.featuredImgError = false;
                        }
                        this.isModalOpen = false;
                    }
                },

                async uploadFiles(event) {
                    const files = event.target.files;
                    if (!files.length) return;

                    this.isUploading = true;
                    let formData = new FormData();

                    for (let i = 0; i < files.length; i++) {
                        formData.append('files[]', files[i]);
                    }

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                    try {
                        await fetch("<?php echo e(route('admin.media.store')); ?>", {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: formData
                        });

                        await this.fetchMedia();
                    } catch (error) {
                        console.error("Error al subir:", error);
                        alert("Ocurrió un error al subir el archivo.");
                    }

                    this.isUploading = false;
                    event.target.value = '';
                },

                async deleteFile(filename) {
                    if (!confirm("¿Estás seguro de que deseas eliminar permanentemente este archivo?")) return;

                    this.isLoading = true;
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                    let formData = new FormData();
                    formData.append('_method', 'DELETE');
                    formData.append('filename', filename);

                    try {
                        let res = await fetch("<?php echo e(route('admin.media.destroy')); ?>", {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: formData
                        });

                        if (res.ok) {
                            await this.fetchMedia();
                        } else {
                            let errorData = await res.json().catch(() => ({}));
                            console.error("Error del servidor:", errorData);
                            alert("No se pudo eliminar el archivo. Revisa la consola para más detalles.");
                            this.isLoading = false;
                        }
                    } catch (error) {
                        console.error("Error eliminando:", error);
                        this.isLoading = false;
                    }
                }
            };
        }
    </script>

    <?php echo $__env->make('admin.posts.partials.editor-js', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\laragon\www\nexus-web\resources\views/admin/posts/edit.blade.php ENDPATH**/ ?>