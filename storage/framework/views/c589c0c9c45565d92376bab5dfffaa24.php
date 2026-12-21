<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo e($post->title ?? $page->meta_title ?? $page->title ?? ($globalSettings['site_name'] ?? 'Mi Empresa')); ?></title>

    <?php if(!empty($post->meta_description) || !empty($page->meta_description) || !empty($globalSettings['site_description'])): ?>
        <meta name="description" content="<?php echo e($post->meta_description ?? $page->meta_description ?? $globalSettings['site_description']); ?>">
    <?php endif; ?>

    <?php if((isset($post) && $post->meta_keywords) || (isset($page) && $page->meta_keywords)): ?>
        <meta name="keywords" content="<?php echo e($post->meta_keywords ?? $page->meta_keywords); ?>">
    <?php endif; ?>

    <link rel="canonical" href="<?php echo e(url()->current()); ?>">

    <link rel="icon" type="image/x-icon" href="<?php echo e((isset($page) && $page->favicon_path) ? $page->favicon_path : (isset($globalSettings['favicon']) ? asset('storage/' . $globalSettings['favicon']) : asset('favicon.ico'))); ?>">

    <meta property="og:type" content="<?php echo e(isset($post) ? 'article' : 'website'); ?>">
    <meta property="og:url" content="<?php echo e(url()->current()); ?>">
    <meta property="og:title" content="<?php echo e($post->title ?? $page->meta_title ?? $page->title ?? ($globalSettings['site_name'] ?? 'Mi Empresa')); ?>">

    <?php if(!empty($post->meta_description) || !empty($page->meta_description) || !empty($globalSettings['site_description'])): ?>
        <meta property="og:description" content="<?php echo e($post->meta_description ?? $page->meta_description ?? $globalSettings['site_description']); ?>">
    <?php endif; ?>

    <?php
        $ogImage = (isset($post) && $post->og_image_path) ? $post->og_image_path
                 : ((isset($post) && $post->featured_image) ? $post->featured_image
                 : ((isset($page) && $page->og_image_path) ? $page->og_image_path : null));
    ?>

    <?php if($ogImage): ?>
        <meta property="og:image" content="<?php echo e($ogImage); ?>">
    <?php endif; ?>

    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <!-- Fuentes y Font Awesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Cloudflare Turnstile & Alpine.js -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

    
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/intersect@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/focus@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/mask@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Tailwind CSS (Motor JIT en navegador para soportar cualquier plantilla) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <?php if(!empty(trim((string) ($globalSettings['tailwind_config_script'] ?? '')))): ?>
        <?php echo $globalSettings['tailwind_config_script']; ?>

    <?php else: ?>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        },
                        colors: {
                            brandDark: '#1A0B5E',
                            brandLight: '#9484F7',
                            brandGray: '#606060',
                            brandBg: '#FBFBFE',
                        }
                    }
                }
            }
        </script>
    <?php endif; ?>

    <style>
        [x-cloak] { display: none !important; }
        .glow-effect { box-shadow: 0 10px 30px -10px rgba(148, 132, 247, 0.45); }
    </style>

    <?php if(!empty(trim((string) ($globalSettings['head_scripts'] ?? '')))): ?><?php echo trim($globalSettings['head_scripts']); ?><?php endif; ?>
    <?php if(isset($page) && !empty(trim((string) ($page->head_scripts ?? '')))): ?><?php echo trim($page->head_scripts); ?><?php endif; ?>
    <?php if(isset($post) && !empty(trim((string) ($post->head_scripts ?? '')))): ?><?php echo trim($post->head_scripts); ?><?php endif; ?>
</head>
<body class="bg-brandBg text-gray-800 font-sans antialiased overflow-x-clip selection:bg-brandDark selection:text-white" x-data="appState">

    <?php if(!empty(trim((string) ($globalSettings['body_start_scripts'] ?? '')))): ?><?php echo trim($globalSettings['body_start_scripts']); ?><?php endif; ?>

    <!-- Notificación Toast Universal -->
    <div x-show="toast.show" x-transition x-cloak
         class="fixed bottom-6 right-20 z-50 bg-gray-900 text-white px-6 py-4 rounded-2xl shadow-2xl flex items-center gap-3 border border-gray-800 text-sm font-semibold"
         style="display: none;">
        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
        <p x-text="toast.message"></p>
    </div>

    
    <?php echo $__env->make('partials.header', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <main class="min-h-screen">
        <?php echo $__env->yieldContent('content'); ?>
        <?php if(isset($slot)): ?>
            <?php echo e($slot); ?>

        <?php endif; ?>
    </main>

    
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <!-- Botón Flotante de WhatsApp -->
    <?php if(!empty($globalSettings['whatsapp_number'])): ?>
        <a href="https://wa.me/<?php echo e(preg_replace('/[^0-9]/', '', $globalSettings['whatsapp_number'])); ?>?text=Hola!%20Me%20gustar%C3%ADa%20solicitar%20informaci%C3%B3n."
           target="_blank"
           rel="noopener noreferrer"
           aria-label="Contactar por WhatsApp"
           class="fixed bottom-6 right-6 z-50 w-14 h-14 rounded-full bg-emerald-500 hover:bg-emerald-400 text-white flex items-center justify-center text-2xl shadow-xl hover:scale-105 transition-all shadow-emerald-500/20">
            <i class="fa-brands fa-whatsapp"></i>
        </a>
    <?php endif; ?>

    
    <?php echo $__env->make('partials.app-scripts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <?php if(!empty(trim((string) ($globalSettings['body_end_scripts'] ?? '')))): ?><?php echo trim($globalSettings['body_end_scripts']); ?><?php endif; ?>
    <?php echo $__env->make('partials.chatbot-widget', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>
</html><?php /**PATH C:\laragon\www\nexus-web\resources\views/layouts/web.blade.php ENDPATH**/ ?>