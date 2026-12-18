<!-- resources/views/partials/header.blade.php -->
<?php
    $activeTenant = class_exists(\App\Services\TenantContext::class)
        ? \App\Services\TenantContext::current()
        : null;
    $isPreviewSubpath = request()->is('s/*') && $activeTenant && !empty($activeTenant->slug);
    $homeUrl = $isPreviewSubpath ? url('/s/' . $activeTenant->slug) : url('/');

    $siteName           = $globalSettings['site_name'] ?? 'Mi Sitio Web';
    $headerVariant      = $globalSettings['header_variant'] ?? 'default';
    $headerLogo         = $globalSettings['header_logo'] ?? '';
    $headerLogoSize     = $globalSettings['header_logo_size'] ?? 'h-10';
    $headerLogoCont     = $globalSettings['header_logo_container'] ?? 'none';
    $headerLogoScale    = $globalSettings['header_logo_scale'] ?? 'scale-100';
    $headerShowText     = ($globalSettings['header_show_brand_text'] ?? '0') === '1';
    $headerLogoOverflow = ($globalSettings['header_logo_overflow'] ?? '0') === '1';
    $headerBrandTitle   = trim((string) ($globalSettings['header_brand_title'] ?? '')) ?: $siteName;
    $headerBrandSub     = trim((string) ($globalSettings['header_brand_subtitle'] ?? ''));

    $headerBg           = $globalSettings['header_bg'] ?? 'glass';
    $headerSticky       = ($globalSettings['header_sticky'] ?? '1') === '1';
    $topbarEnabled      = ($globalSettings['header_topbar_enabled'] ?? '0') === '1';
    $topbarText         = trim((string) ($globalSettings['header_topbar_text'] ?? ''));
    $showCta            = ($globalSettings['header_show_cta'] ?? '1') === '1';
    $ctaText            = trim((string) ($globalSettings['header_cta_text'] ?? 'Cotizar por WhatsApp')) ?: 'Cotizar por WhatsApp';
    $ctaCustomUrl       = trim((string) ($globalSettings['header_cta_url'] ?? ''));
    $ctaStyle           = $globalSettings['header_cta_style'] ?? 'brand_dark';

    $rawWhatsapp        = (string) ($globalSettings['whatsapp_number'] ?? '');
    $whaDigits          = preg_replace('/\D+/', '', $rawWhatsapp);

    // Enlace del botón CTA (URL personalizada o WhatsApp automático)
    $isWhatsappCta = false;
    if ($ctaCustomUrl !== '') {
        $ctaHref   = $ctaCustomUrl;
        $ctaTarget = str_starts_with($ctaCustomUrl, 'http') ? '_blank' : '_self';
    } elseif ($whaDigits !== '') {
        $ctaHref       = 'https://wa.me/' . $whaDigits . '?text=' . rawurlencode("¡Hola! Vengo desde {$siteName} y me gustaría solicitar información.");
        $ctaTarget     = '_blank';
        $isWhatsappCta = true;
    } else {
        $ctaHref   = $homeUrl . '#contacto';
        $ctaTarget = '_self';
    }

    // Clases de fondo y contraste del header
    $isDarkHeader = ($headerBg === 'brand_dark');
    $headerBgClasses = match ($headerBg) {
        'white'      => 'bg-white border-b border-gray-200',
        'brand_dark' => 'bg-brandDark border-b border-white/10',
        'brand_bg'   => 'bg-brandBg border-b border-black/5',
        default      => 'bg-white/90 backdrop-blur-md border-b border-gray-100',
    };

    $navLinkClass    = $isDarkHeader ? 'text-white/85 hover:text-brandLight' : 'text-brandGray hover:text-brandDark';
    $brandTextClass  = $isDarkHeader ? 'text-white' : 'text-brandDark';
    $brandSubClass   = $isDarkHeader ? 'text-white/70' : 'text-brandGray';
    $dividerBorder   = $isDarkHeader ? 'border-white/10' : 'border-gray-100';
    $mobilePanelCls  = $isDarkHeader ? 'bg-brandDark text-white border-white/10' : 'bg-white text-brandDark border-gray-100';
    $mobileSubCls    = $isDarkHeader ? 'text-white/80 hover:text-brandLight' : 'text-brandGray hover:text-brandDark';

    // Clases de botón CTA con contraste automático
    $ctaBtnClasses = match ($ctaStyle) {
        'whatsapp'    => 'bg-emerald-600 hover:bg-emerald-500 text-white',
        'brand_light' => 'bg-brandLight hover:opacity-90 text-white',
        default       => $isDarkHeader
            ? 'bg-white text-brandDark hover:bg-brandLight hover:text-white'
            : 'bg-brandDark text-white hover:bg-brandLight',
    };

    // Escala segura para compensar margen blanco
    $safeLogoScale = in_array($headerLogoScale, ['scale-100', 'scale-110', 'scale-125'], true)
        ? $headerLogoScale
        : 'scale-100';

    // Tamaños responsivos del logo (en móvil no aplastan el botón hamburguesa)
    $logoHeightClass = match ($headerLogoSize) {
        'h-14'  => 'h-12 sm:h-14',
        'h-20'  => 'h-14 sm:h-20',
        'h-24'  => 'h-16 sm:h-24',
        'h-28'  => 'h-20 sm:h-28',
        default => 'h-9 sm:h-10',
    };

    $circleBoxClass = match ($headerLogoSize) {
        'h-14'  => 'h-12 w-12 sm:h-14 sm:w-14',
        'h-20'  => 'h-14 w-14 sm:h-20 sm:w-20',
        'h-24'  => 'h-16 w-16 sm:h-24 sm:w-24',
        'h-28'  => 'h-20 w-20 sm:h-28 sm:w-28',
        default => 'h-10 w-10 sm:h-12 sm:w-12',
    };

    // Modo Sello Sobresaliente (solo en variantes horizontales para no tapar el menú en centered)
    $applyOverflow = $headerLogoOverflow && $headerVariant !== 'centered';
    $overflowShiftClass = '';
    if ($applyOverflow) {
        $shift = match ($headerLogoSize) {
            'h-28'  => 'translate-y-3 sm:translate-y-5',
            'h-24'  => 'translate-y-3 sm:translate-y-4',
            default => 'translate-y-2 sm:translate-y-3',
        };
        $overflowShadow = in_array($headerLogoCont, ['circle_white', 'rounded_white'], true)
            ? 'shadow-xl'
            : 'drop-shadow-lg';
        $overflowShiftClass = "relative z-50 {$shift} {$overflowShadow}";
    }

    // Contenedor e imagen del logo
    $logoWrapperClass = match ($headerLogoCont) {
        'circle_white'  => "{$circleBoxClass} bg-white rounded-full p-1.5 shadow-md ring-1 ring-black/5 overflow-hidden inline-flex items-center justify-center shrink-0",
        'rounded_white' => 'bg-white rounded-xl px-2.5 py-1.5 shadow-sm ring-1 ring-black/5 overflow-hidden inline-flex items-center justify-center shrink-0',
        default         => 'inline-flex items-center justify-center overflow-hidden shrink-0',
    };

    $logoImgClass = $headerLogoCont === 'circle_white'
        ? "w-full h-full object-contain transition-transform {$safeLogoScale}"
        : trim("{$logoHeightClass} w-auto object-contain transition-transform {$safeLogoScale} " . ($headerLogoCont === 'invert_white' ? 'brightness-0 invert' : ''));

    // Altura de la barra según variante, tamaño de logo y overflow
    $isLargeNoOverflow = !$applyOverflow && in_array($headerLogoSize, ['h-20', 'h-24', 'h-28'], true);
    $barPaddingClass = match ($headerVariant) {
        'tall'     => 'py-4 min-h-[6.5rem]',
        'centered' => 'py-4',
        default    => $isLargeNoOverflow ? 'min-h-[5rem] py-2.5' : 'h-20',
    };
?>

<header x-data="{ mobileMenuOpen: false }"
        class="<?php echo e($headerSticky ? 'sticky top-0' : 'relative'); ?> w-full z-50 transition-all duration-300 <?php echo e($headerBgClasses); ?>">

    
    <?php if($topbarEnabled): ?>
        <div class="bg-brandDark text-white border-b border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex items-center justify-between gap-4 text-xs font-medium">
                <p class="truncate">
                    <?php echo e($topbarText !== '' ? $topbarText : 'Atención personalizada · Cotiza hoy mismo'); ?>

                </p>
                <?php if($whaDigits !== ''): ?>
                    <a href="https://wa.me/<?php echo e($whaDigits); ?>" target="_blank" rel="noopener noreferrer"
                       class="hidden sm:inline-flex items-center gap-1.5 text-white/90 hover:text-brandLight transition shrink-0 font-semibold">
                        <i class="fa-brands fa-whatsapp text-emerald-400"></i>
                        <span><?php echo e($rawWhatsapp); ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 <?php echo e($barPaddingClass); ?>">

        <?php if($headerVariant === 'centered'): ?>
            
            <div class="flex flex-col items-center gap-3">
                <div class="w-full flex items-center justify-between lg:justify-center">
                    <a href="<?php echo e($homeUrl); ?>" class="flex items-center gap-3 shrink-0 transition-transform duration-300 hover:scale-[1.02]">
                        <?php if($headerLogo !== ''): ?>
                            <span class="<?php echo e($logoWrapperClass); ?>">
                                <img src="<?php echo e(asset('storage/' . $headerLogo)); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($logoImgClass); ?>">
                            </span>

                            <?php if($headerShowText): ?>
                                <span class="flex flex-col leading-tight text-left">
                                    <span class="font-black text-lg sm:text-xl tracking-tight <?php echo e($brandTextClass); ?>">
                                        <?php echo e($headerBrandTitle); ?>

                                    </span>
                                    <?php if($headerBrandSub !== ''): ?>
                                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.16em] <?php echo e($brandSubClass); ?>">
                                            <?php echo e($headerBrandSub); ?>

                                        </span>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="font-black text-2xl tracking-tight <?php echo e($brandTextClass); ?>"><?php echo e($siteName); ?></span>
                        <?php endif; ?>
                    </a>

                    <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" aria-label="Abrir menú" class="lg:hidden p-2 <?php echo e($brandTextClass); ?>">
                        <i class="fa-solid text-2xl" :class="mobileMenuOpen ? 'fa-xmark' : 'fa-bars'"></i>
                    </button>
                </div>

                <div class="hidden lg:flex flex-wrap items-center justify-center gap-7 pt-3 border-t w-full <?php echo e($dividerBorder); ?>">
                    <nav class="flex items-center space-x-7 font-semibold text-sm">
                        <?php $__currentLoopData = $headerMenu ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(empty($item['children'])): ?>
                                <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                                   class="<?php echo e(!empty($item['is_button']) ? $ctaBtnClasses . ' px-5 py-2 rounded-full font-bold text-xs uppercase tracking-wider shadow-md' : $navLinkClass); ?> transition-all">
                                    <?php echo e($item['title']); ?>

                                </a>
                            <?php else: ?>
                                <div x-data="{ openDropdown: false }" @mouseenter="openDropdown = true" @mouseleave="openDropdown = false" class="relative py-1">
                                    <a href="<?php echo e($item['url']); ?>" class="<?php echo e($navLinkClass); ?> transition-colors inline-flex items-center gap-1.5">
                                        <?php echo e($item['title']); ?>

                                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200" :class="openDropdown ? 'rotate-180 text-brandLight' : ''"></i>
                                    </a>
                                    <div x-show="openDropdown" x-transition
                                         class="absolute left-1/2 -translate-x-1/2 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-gray-100 py-2 z-50" style="display: none;">
                                        <?php $__currentLoopData = $item['children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <a href="<?php echo e($subItem['url']); ?>" target="<?php echo e($subItem['target'] ?? '_self'); ?>"
                                               class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-brandDark font-medium transition">
                                                <?php echo e($subItem['title']); ?>

                                            </a>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </nav>

                    <?php if($showCta): ?>
                        <a href="<?php echo e($ctaHref); ?>" target="<?php echo e($ctaTarget); ?>" <?php if($ctaTarget === '_blank'): ?> rel="noopener noreferrer" <?php endif; ?>
                           class="<?php echo e($ctaBtnClasses); ?> px-5 py-2.5 rounded-full font-bold text-xs uppercase tracking-wider transition-all duration-300 shadow-md inline-flex items-center gap-2">
                            <?php if($isWhatsappCta || $ctaStyle === 'whatsapp'): ?>
                                <i class="fa-brands fa-whatsapp text-sm"></i>
                            <?php endif; ?>
                            <span><?php echo e($ctaText); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            
            <div class="h-full flex items-center justify-between gap-4">
                <!-- Logo Dinámico (+ Texto Opcional / Sello Sobresaliente) -->
                <a href="<?php echo e($homeUrl); ?>" class="flex items-center gap-3 shrink-0 transition-transform duration-300 hover:scale-[1.02]">
                    <?php if($headerLogo !== ''): ?>
                        <span class="<?php echo e($logoWrapperClass); ?> <?php echo e($overflowShiftClass); ?>">
                            <img src="<?php echo e(asset('storage/' . $headerLogo)); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($logoImgClass); ?>">
                        </span>

                        <?php if($headerShowText): ?>
                            <span class="flex flex-col leading-tight">
                                <span class="font-black text-base sm:text-xl tracking-tight <?php echo e($brandTextClass); ?>">
                                    <?php echo e($headerBrandTitle); ?>

                                </span>
                                <?php if($headerBrandSub !== ''): ?>
                                    <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.16em] <?php echo e($brandSubClass); ?>">
                                        <?php echo e($headerBrandSub); ?>

                                    </span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="font-black text-2xl tracking-tight <?php echo e($brandTextClass); ?>"><?php echo e($siteName); ?></span>
                    <?php endif; ?>
                </a>

                <!-- Navegación Desktop -->
                <nav class="hidden lg:flex items-center space-x-8 font-semibold text-sm">
                    <?php $__currentLoopData = $headerMenu ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if(empty($item['children'])): ?>
                            <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                               class="<?php echo e(!empty($item['is_button']) ? $ctaBtnClasses . ' px-5 py-2.5 rounded-full font-bold text-xs uppercase tracking-wider shadow-md' : $navLinkClass); ?> transition-all">
                                <?php echo e($item['title']); ?>

                            </a>
                        <?php else: ?>
                            <div x-data="{ openDropdown: false }" @mouseenter="openDropdown = true" @mouseleave="openDropdown = false" class="relative py-2">
                                <a href="<?php echo e($item['url']); ?>" class="<?php echo e($navLinkClass); ?> transition-colors inline-flex items-center gap-1.5">
                                    <?php echo e($item['title']); ?>

                                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200" :class="openDropdown ? 'rotate-180 text-brandLight' : ''"></i>
                                </a>
                                <div x-show="openDropdown" x-transition
                                     class="absolute left-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-gray-100 py-2 z-50" style="display: none;">
                                    <?php $__currentLoopData = $item['children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <a href="<?php echo e($subItem['url']); ?>" target="<?php echo e($subItem['target'] ?? '_self'); ?>"
                                           class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-brandDark font-medium transition">
                                            <?php echo e($subItem['title']); ?>

                                        </a>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </nav>

                <!-- CTA + Botón Menú Móvil -->
                <div class="flex items-center gap-3 shrink-0">
                    <?php if($showCta): ?>
                        <a href="<?php echo e($ctaHref); ?>" target="<?php echo e($ctaTarget); ?>" <?php if($ctaTarget === '_blank'): ?> rel="noopener noreferrer" <?php endif; ?>
                           class="hidden md:inline-flex <?php echo e($ctaBtnClasses); ?> px-6 py-3 rounded-full font-bold text-xs uppercase tracking-wider transition-all duration-300 shadow-lg items-center gap-2">
                            <?php if($isWhatsappCta || $ctaStyle === 'whatsapp'): ?>
                                <i class="fa-brands fa-whatsapp text-base"></i>
                            <?php endif; ?>
                            <span><?php echo e($ctaText); ?></span>
                        </a>
                    <?php endif; ?>

                    <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" aria-label="Abrir menú" class="lg:hidden p-2 <?php echo e($brandTextClass); ?>">
                        <i class="fa-solid text-2xl" :class="mobileMenuOpen ? 'fa-xmark' : 'fa-bars'"></i>
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>

    
    <div x-show="mobileMenuOpen" x-transition
         class="lg:hidden px-6 py-6 space-y-3 shadow-xl border-t <?php echo e($mobilePanelCls); ?>" style="display: none;">
        <?php $__currentLoopData = $headerMenu ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if(empty($item['children'])): ?>
                <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>" @click="mobileMenuOpen = false"
                   class="block font-semibold py-1.5 <?php echo e($brandTextClass); ?>">
                    <?php echo e($item['title']); ?>

                </a>
            <?php else: ?>
                <div x-data="{ subOpen: false }" class="space-y-2">
                    <button type="button" @click="subOpen = !subOpen" class="w-full flex justify-between items-center font-semibold py-1.5 <?php echo e($brandTextClass); ?>">
                        <span><?php echo e($item['title']); ?></span>
                        <i class="fa-solid fa-chevron-down text-xs transition-transform" :class="subOpen ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="subOpen" x-transition class="pl-4 border-l-2 border-brandLight/40 space-y-2">
                        <?php $__currentLoopData = $item['children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e($subItem['url']); ?>" target="<?php echo e($subItem['target'] ?? '_self'); ?>" @click="mobileMenuOpen = false"
                               class="block text-sm font-medium py-1 <?php echo e($mobileSubCls); ?>">
                                <?php echo e($subItem['title']); ?>

                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <?php if($showCta): ?>
            <div class="pt-3 border-t <?php echo e($dividerBorder); ?>">
                <a href="<?php echo e($ctaHref); ?>" target="<?php echo e($ctaTarget); ?>" <?php if($ctaTarget === '_blank'): ?> rel="noopener noreferrer" <?php endif; ?>
                   class="w-full justify-center <?php echo e($ctaBtnClasses); ?> px-5 py-3 rounded-xl font-bold text-xs uppercase tracking-wider shadow-md inline-flex items-center gap-2">
                    <?php if($isWhatsappCta || $ctaStyle === 'whatsapp'): ?>
                        <i class="fa-brands fa-whatsapp text-base"></i>
                    <?php endif; ?>
                    <span><?php echo e($ctaText); ?></span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</header><?php /**PATH C:\laragon\www\nexus-web\resources\views/partials/header.blade.php ENDPATH**/ ?>