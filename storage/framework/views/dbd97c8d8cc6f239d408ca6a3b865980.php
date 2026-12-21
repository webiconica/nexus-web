<?php
    $activeTenant = class_exists(\App\Services\TenantContext::class)
        ? \App\Services\TenantContext::current()
        : null;
    $cartTenantId = $activeTenant?->id ?? ($globalSettings['tenant_id'] ?? 1);
    $previewSlug = request()->route('tenantSlug')
        ?? (request()->is('s/*') ? request()->segment(2) : null);

    $basePrefix     = $previewSlug ? url('/s/' . $previewSlug) : url('');
    $homeUrl        = $previewSlug ? url('/s/' . $previewSlug) : url('/');
    $catalogBaseUrl = rtrim($basePrefix, '/') . '/catalogo';
    $blogBaseUrl    = rtrim($basePrefix, '/') . '/blog';

    $siteName        = $globalSettings['site_name'] ?? 'Mi Sitio Web';
    $headerVariant   = $globalSettings['header_variant'] ?? 'default';
    $headerBg        = $globalSettings['header_bg'] ?? 'glass';
    $headerLogo      = $globalSettings['header_logo'] ?? '';
    $headerLogoSize  = $globalSettings['header_logo_size'] ?? 'h-10';
    $logoContainer   = $globalSettings['header_logo_container'] ?? 'none';
    $logoScale       = $globalSettings['header_logo_scale'] ?? 'scale-100';
    $showBrandText   = ($globalSettings['header_show_brand_text'] ?? '0') === '1';
    $logoOverflow    = ($globalSettings['header_logo_overflow'] ?? '0') === '1' && $headerVariant !== 'centered';
    $brandTitle      = trim((string) ($globalSettings['header_brand_title'] ?? '')) ?: $siteName;
    $brandSubtitle   = trim((string) ($globalSettings['header_brand_subtitle'] ?? ''));

    $headerSticky    = ($globalSettings['header_sticky'] ?? '1') === '1';
    $topbarEnabled   = ($globalSettings['header_topbar_enabled'] ?? '0') === '1';
    $topbarText      = trim((string) ($globalSettings['header_topbar_text'] ?? ''));

    $showCta         = ($globalSettings['header_show_cta'] ?? '1') === '1';
    $ctaText         = trim((string) ($globalSettings['header_cta_text'] ?? '')) ?: 'Cotizar por WhatsApp';
    $ctaUrlCustom    = trim((string) ($globalSettings['header_cta_url'] ?? ''));
    $ctaStyle        = $globalSettings['header_cta_style'] ?? 'brand_dark';

    // Módulos independientes de Tienda y Blog
    $showCartBtn     = ($globalSettings['header_show_cart'] ?? '0') === '1';
    $searchMode      = $globalSettings['header_search_mode'] ?? 'none';
    $subbarMode      = $globalSettings['header_subbar_mode'] ?? 'none';

    $rawWhatsapp     = preg_replace('/[^0-9]/', '', (string) ($globalSettings['whatsapp_number'] ?? ''));
    $ctaHref         = $ctaUrlCustom !== ''
        ? $ctaUrlCustom
        : ($rawWhatsapp !== '' ? 'https://wa.me/' . $rawWhatsapp : $homeUrl . '#contacto');
    $ctaTarget       = ($ctaUrlCustom === '' && $rawWhatsapp !== '') ? '_blank' : '_self';

    $isDarkHeader = $headerBg === 'brand_dark';

    $headerWrapperClass = match ($headerBg) {
        'brand_dark' => 'bg-brandDark text-white border-b border-white/10',
        'brand_bg'   => 'bg-brandBg text-brandDark border-b border-black/5',
        'white'      => 'bg-white text-brandDark border-b border-gray-200',
        default      => 'bg-white/90 backdrop-blur-md text-brandDark border-b border-gray-100',
    };

    $navLinkClass   = $isDarkHeader ? 'text-white/85 hover:text-white' : 'text-brandGray hover:text-brandDark';
    $brandTextClass = $isDarkHeader ? 'text-white' : 'text-brandDark';
    $subtitleClass  = $isDarkHeader ? 'text-white/70' : 'text-brandGray';
    $iconBtnClass   = $isDarkHeader
        ? 'bg-white/10 hover:bg-white/20 text-white border-white/15'
        : 'bg-gray-100 hover:bg-gray-200 text-brandDark border-gray-200';

    $ctaBtnClass = match ($ctaStyle) {
        'whatsapp'    => 'bg-emerald-600 hover:bg-emerald-500 text-white',
        'brand_light' => 'bg-brandLight hover:opacity-90 text-white',
        default       => $isDarkHeader
            ? 'bg-brandLight hover:opacity-90 text-white'
            : 'bg-brandDark hover:bg-brandLight text-white',
    };

    $safeScale = in_array($logoScale, ['scale-100', 'scale-110', 'scale-125'], true) ? $logoScale : 'scale-100';
    $logoHeightClass = match ($headerLogoSize) {
        'h-14'  => 'h-12 sm:h-14',
        'h-20'  => 'h-14 sm:h-20',
        'h-24'  => 'h-16 sm:h-24',
        'h-28'  => 'h-20 sm:h-28',
        default => 'h-10',
    };
    $circleBoxClass = match ($headerLogoSize) {
        'h-14'  => 'h-14 w-14',
        'h-20'  => 'h-16 w-16 sm:h-20 sm:w-20',
        'h-24'  => 'h-20 w-20 sm:h-24 sm:w-24',
        'h-28'  => 'h-24 w-24 sm:h-28 sm:w-28',
        default => 'h-12 w-12',
    };

    $logoWrapperClass = match ($logoContainer) {
        'circle_white'  => "{$circleBoxClass} bg-white rounded-full p-1.5 shadow-md ring-1 ring-black/5 overflow-hidden inline-flex items-center justify-center shrink-0",
        'rounded_white' => 'bg-white rounded-xl px-2.5 py-1.5 shadow-sm ring-1 ring-black/5 overflow-hidden inline-flex items-center justify-center shrink-0',
        default         => 'inline-flex items-center justify-center overflow-hidden shrink-0',
    };

    $logoImgClass = $logoContainer === 'circle_white'
        ? "w-full h-full object-contain transition-transform {$safeScale}"
        : trim("{$logoHeightClass} w-auto object-contain transition-transform {$safeScale} " . ($logoContainer === 'invert_white' ? 'brightness-0 invert' : ''));

    $overflowClass = $logoOverflow ? 'relative z-50 -mb-6 md:-mb-10 mt-1 shadow-xl' : '';
    $barPaddingClass = match ($headerVariant) {
        'tall'     => 'py-4 md:py-5',
        'centered' => 'py-4',
        default    => 'py-3',
    };

    $searchAction = $searchMode === 'blog' ? $blogBaseUrl : $catalogBaseUrl;
    $searchPlaceholder = $searchMode === 'blog' ? 'Buscar artículos...' : 'Buscar productos...';

    $subbarItems = collect();
    if ($subbarMode === 'products' && isset($navStoreCategories) && $navStoreCategories->isNotEmpty()) {
        $subbarItems = $navStoreCategories->map(fn ($c) => [
            'name' => $c->name,
            'url'  => $catalogBaseUrl . '/categoria/' . $c->slug,
        ]);
    } elseif ($subbarMode === 'blog' && isset($navBlogCategories) && $navBlogCategories->isNotEmpty()) {
        $subbarItems = $navBlogCategories->map(fn ($c) => [
            'name' => $c->name,
            'url'  => $blogBaseUrl . '?categoria=' . urlencode($c->slug),
        ]);
    }
?>

<header x-data="{
            mobileOpen: false,
            searchOpen: false,
            cartCount: 0,
            refreshCart() {
                try {
                    const raw = JSON.parse(localStorage.getItem('wk_catalog_cart_<?php echo e((int) $cartTenantId); ?>') || '[]');
                    this.cartCount = Array.isArray(raw) ? raw.reduce((s, i) => s + (Number(i.qty) || 1), 0) : 0;
                } catch (e) { this.cartCount = 0; }
            }
        }"
        x-init="refreshCart()"
        @cart-updated.window="cartCount = $event.detail.totalQty ?? 0"
        @storage.window="refreshCart()"
        class="<?php echo e($headerSticky ? 'sticky top-0 z-40' : 'relative z-40'); ?> w-full transition-all duration-300 <?php echo e($headerWrapperClass); ?>">

    
    <?php if($topbarEnabled && $topbarText !== ''): ?>
        <div class="bg-brandDark text-white text-xs font-semibold border-b border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex items-center justify-between gap-4">
                <p class="truncate"><?php echo e($topbarText); ?></p>
                <?php if($rawWhatsapp !== ''): ?>
                    <a href="https://wa.me/<?php echo e($rawWhatsapp); ?>" target="_blank" rel="noopener noreferrer"
                       class="hidden sm:inline-flex items-center gap-1.5 text-white/90 hover:text-white shrink-0">
                        <i class="fa-brands fa-whatsapp"></i>
                        <span><?php echo e($globalSettings['whatsapp_number']); ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 <?php echo e($barPaddingClass); ?>">
        <?php if($headerVariant === 'centered'): ?>
            <div class="flex flex-col items-center gap-3">
                <div class="w-full flex items-center justify-between lg:justify-center relative">
                    <a href="<?php echo e($homeUrl); ?>" class="inline-flex items-center gap-3 group">
                        <?php if($headerLogo !== ''): ?>
                            <span class="<?php echo e($logoWrapperClass); ?>">
                                <img src="<?php echo e(asset('storage/' . $headerLogo)); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($logoImgClass); ?>">
                            </span>
                            <?php if($showBrandText): ?>
                                <span class="flex flex-col leading-tight text-left">
                                    <span class="font-black text-lg md:text-xl tracking-tight <?php echo e($brandTextClass); ?>"><?php echo e($brandTitle); ?></span>
                                    <?php if($brandSubtitle !== ''): ?>
                                        <span class="text-[10px] font-bold uppercase tracking-[0.16em] <?php echo e($subtitleClass); ?>"><?php echo e($brandSubtitle); ?></span>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="font-black text-2xl tracking-tight <?php echo e($brandTextClass); ?>"><?php echo e($siteName); ?></span>
                        <?php endif; ?>
                    </a>

                    <div class="flex items-center gap-2 lg:absolute lg:right-0">
                        <?php if($searchMode !== 'none'): ?>
                            <button type="button" @click="searchOpen = !searchOpen" aria-label="Buscar"
                                    class="w-9 h-9 rounded-xl border flex items-center justify-center transition <?php echo e($iconBtnClass); ?>">
                                <i class="fa-solid fa-magnifying-glass text-xs"></i>
                            </button>
                        <?php endif; ?>

                        <?php if($showCartBtn): ?>
                            <button type="button" @click="$dispatch('open-cart')" aria-label="Abrir carrito"
                                    class="relative w-9 h-9 rounded-xl border flex items-center justify-center transition <?php echo e($iconBtnClass); ?>">
                                <i class="fa-solid fa-cart-shopping text-xs"></i>
                                <span x-show="cartCount > 0" style="display: none;" x-text="cartCount"
                                      class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-emerald-600 text-white text-[10px] font-black flex items-center justify-center"></span>
                            </button>
                        <?php endif; ?>

                        <button type="button" @click="mobileOpen = !mobileOpen" aria-label="Menú"
                                class="lg:hidden w-9 h-9 rounded-xl border flex items-center justify-center transition <?php echo e($iconBtnClass); ?>">
                            <i class="fa-solid text-base" :class="mobileOpen ? 'fa-xmark' : 'fa-bars'"></i>
                        </button>
                    </div>
                </div>

                <div class="hidden lg:flex flex-wrap items-center justify-center gap-6 pt-2 border-t w-full <?php echo e($isDarkHeader ? 'border-white/10' : 'border-gray-100'); ?>">
                    <?php $__currentLoopData = $headerMenu ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php $isCartLink = trim((string) ($item['url'] ?? '')) === '#carrito'; ?>
                        <?php if(!empty($item['children'])): ?>
                            <div x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" class="relative">
                                <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                                   class="inline-flex items-center gap-1.5 text-sm font-semibold <?php echo e($navLinkClass); ?> transition">
                                    <span><?php echo e($item['title']); ?></span>
                                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                </a>
                                <div x-show="open" x-transition style="display: none;"
                                     class="absolute left-0 top-full pt-2 min-w-[200px] z-50">
                                    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 py-2">
                                        <?php $__currentLoopData = $item['children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <?php $isChildCart = trim((string) ($child['url'] ?? '')) === '#carrito'; ?>
                                            <a href="<?php echo e($child['url']); ?>" target="<?php echo e($child['target'] ?? '_self'); ?>"
                                               <?php if($isChildCart): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                                               class="block px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 hover:text-brandDark transition">
                                                <?php echo e($child['title']); ?>

                                            </a>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                               <?php if($isCartLink): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                               class="text-sm font-semibold <?php echo e(!empty($item['is_button']) ? 'px-4 py-2 rounded-full ' . $ctaBtnClass : $navLinkClass); ?> transition">
                                <?php echo e($item['title']); ?>

                            </a>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                    <?php if($showCta): ?>
                        <a href="<?php echo e($ctaHref); ?>" target="<?php echo e($ctaTarget); ?>"
                           class="px-5 py-2 rounded-full text-xs font-bold shadow-sm inline-flex items-center gap-2 transition <?php echo e($ctaBtnClass); ?>">
                            <?php if($ctaStyle === 'whatsapp' || $ctaUrlCustom === ''): ?>
                                <i class="fa-brands fa-whatsapp text-sm"></i>
                            <?php endif; ?>
                            <span><?php echo e($ctaText); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            
            <div class="flex items-center justify-between gap-4">
                <a href="<?php echo e($homeUrl); ?>" class="flex items-center gap-3 shrink-0 group <?php echo e($logoOverflow ? 'items-start md:items-center' : ''); ?>">
                    <?php if($headerLogo !== ''): ?>
                        <span class="<?php echo e($logoWrapperClass); ?> <?php echo e($overflowClass); ?>">
                            <img src="<?php echo e(asset('storage/' . $headerLogo)); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($logoImgClass); ?>">
                        </span>
                        <?php if($showBrandText): ?>
                            <div class="flex flex-col leading-tight">
                                <span class="font-black text-lg md:text-xl tracking-tight <?php echo e($brandTextClass); ?>"><?php echo e($brandTitle); ?></span>
                                <?php if($brandSubtitle !== ''): ?>
                                    <span class="text-[10px] md:text-[11px] font-bold uppercase tracking-[0.16em] <?php echo e($subtitleClass); ?>"><?php echo e($brandSubtitle); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="font-black text-2xl tracking-tight <?php echo e($brandTextClass); ?>"><?php echo e($siteName); ?></span>
                    <?php endif; ?>
                </a>

                
                <nav class="hidden lg:flex items-center gap-6">
                    <?php $__currentLoopData = $headerMenu ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php $isCartLink = trim((string) ($item['url'] ?? '')) === '#carrito'; ?>
                        <?php if(!empty($item['children'])): ?>
                            <div x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" class="relative">
                                <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                                   class="inline-flex items-center gap-1.5 text-sm font-semibold <?php echo e($navLinkClass); ?> transition">
                                    <span><?php echo e($item['title']); ?></span>
                                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                </a>
                                <div x-show="open" x-transition style="display: none;"
                                     class="absolute left-0 top-full pt-2 min-w-[200px] z-50">
                                    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 py-2">
                                        <?php $__currentLoopData = $item['children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <?php $isChildCart = trim((string) ($child['url'] ?? '')) === '#carrito'; ?>
                                            <a href="<?php echo e($child['url']); ?>" target="<?php echo e($child['target'] ?? '_self'); ?>"
                                               <?php if($isChildCart): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                                               class="block px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 hover:text-brandDark transition">
                                                <?php echo e($child['title']); ?>

                                            </a>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                               <?php if($isCartLink): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                               class="text-sm font-semibold <?php echo e(!empty($item['is_button']) ? 'px-4 py-2 rounded-full ' . $ctaBtnClass : $navLinkClass); ?> transition">
                                <?php echo e($item['title']); ?>

                            </a>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </nav>

                
                <div class="flex items-center gap-2 shrink-0">
                    <?php if($searchMode !== 'none'): ?>
                        <form action="<?php echo e($searchAction); ?>" method="GET" class="hidden xl:flex items-center relative">
                            <input type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="<?php echo e($searchPlaceholder); ?>"
                                   class="w-44 focus:w-56 transition-all pl-3.5 pr-8 py-1.5 rounded-full text-xs border <?php echo e($isDarkHeader ? 'bg-white/10 border-white/20 text-white placeholder-white/60' : 'bg-gray-100 border-gray-200 text-gray-800 placeholder-gray-400'); ?> focus:outline-none">
                            <button type="submit" aria-label="Buscar" class="absolute right-2.5 text-xs opacity-70 hover:opacity-100">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </button>
                        </form>
                        <button type="button" @click="searchOpen = !searchOpen" aria-label="Buscar"
                                class="xl:hidden w-9 h-9 rounded-xl border flex items-center justify-center transition <?php echo e($iconBtnClass); ?>">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </button>
                    <?php endif; ?>

                    <?php if($showCartBtn): ?>
                        <button type="button" @click="$dispatch('open-cart')" aria-label="Abrir carrito"
                                class="relative w-10 h-10 rounded-xl border flex items-center justify-center transition <?php echo e($iconBtnClass); ?>">
                            <i class="fa-solid fa-cart-shopping text-sm"></i>
                            <span x-show="cartCount > 0" style="display: none;" x-text="cartCount"
                                  class="absolute -top-1.5 -right-1.5 min-w-[19px] h-[19px] px-1 rounded-full bg-emerald-600 text-white text-[10px] font-black flex items-center justify-center shadow"></span>
                        </button>
                    <?php endif; ?>

                    <?php if($showCta): ?>
                        <a href="<?php echo e($ctaHref); ?>" target="<?php echo e($ctaTarget); ?>"
                           class="hidden md:inline-flex px-5 py-2.5 rounded-full text-xs font-bold shadow-sm items-center gap-2 transition <?php echo e($ctaBtnClass); ?>">
                            <?php if($ctaStyle === 'whatsapp' || $ctaUrlCustom === ''): ?>
                                <i class="fa-brands fa-whatsapp text-sm"></i>
                            <?php endif; ?>
                            <span><?php echo e($ctaText); ?></span>
                        </a>
                    <?php endif; ?>

                    <button type="button" @click="mobileOpen = !mobileOpen" aria-label="Menú"
                            class="lg:hidden w-10 h-10 rounded-xl border flex items-center justify-center transition <?php echo e($iconBtnClass); ?>">
                        <i class="fa-solid text-lg" :class="mobileOpen ? 'fa-xmark' : 'fa-bars'"></i>
                    </button>
                </div>
            </div>
        <?php endif; ?>

        
        <?php if($searchMode !== 'none'): ?>
            <div x-show="searchOpen" x-transition style="display: none;" class="pt-3">
                <form action="<?php echo e($searchAction); ?>" method="GET" class="flex gap-2">
                    <input type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="<?php echo e($searchPlaceholder); ?>"
                           class="flex-1 px-4 py-2.5 rounded-xl text-sm border <?php echo e($isDarkHeader ? 'bg-white/10 border-white/20 text-white placeholder-white/60' : 'bg-gray-50 border-gray-200 text-gray-900'); ?>">
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold <?php echo e($ctaBtnClass); ?>">
                        Buscar
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    
    <?php if($subbarItems->isNotEmpty()): ?>
        <div class="border-t <?php echo e($isDarkHeader ? 'border-white/10 bg-black/15' : 'border-gray-100 bg-gray-50/90'); ?>">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex items-center gap-2 overflow-x-auto no-scrollbar">
                <a href="<?php echo e($subbarMode === 'blog' ? $blogBaseUrl : $catalogBaseUrl); ?>"
                   class="shrink-0 px-3 py-1 rounded-full text-xs font-bold transition <?php echo e($isDarkHeader ? 'bg-white/15 text-white hover:bg-white/25' : 'bg-brandDark text-white hover:bg-brandLight'); ?>">
                    <?php echo e($subbarMode === 'blog' ? 'Todo el Blog' : 'Todo el Catálogo'); ?>

                </a>
                <?php $__currentLoopData = $subbarItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sub): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e($sub['url']); ?>"
                       class="shrink-0 px-3 py-1 rounded-full text-xs font-semibold transition <?php echo e($isDarkHeader ? 'text-white/85 hover:bg-white/10' : 'text-gray-700 hover:bg-white hover:shadow-xs'); ?>">
                        <?php echo e($sub['name']); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    <?php endif; ?>

    
    <div x-show="mobileOpen" x-transition style="display: none;"
         class="lg:hidden border-t <?php echo e($isDarkHeader ? 'border-white/10 bg-brandDark' : 'border-gray-100 bg-white'); ?> px-4 py-4 space-y-2 shadow-xl">
        <?php $__currentLoopData = $headerMenu ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php $isCartLink = trim((string) ($item['url'] ?? '')) === '#carrito'; ?>
            <div>
                <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                   <?php if($isCartLink): ?> @click.prevent="mobileOpen = false; $dispatch('open-cart')" <?php else: ?> @click="mobileOpen = false" <?php endif; ?>
                   class="block py-2 text-sm font-bold <?php echo e($navLinkClass); ?>">
                    <?php echo e($item['title']); ?>

                </a>
                <?php if(!empty($item['children'])): ?>
                    <div class="pl-4 space-y-1 border-l <?php echo e($isDarkHeader ? 'border-white/15' : 'border-gray-200'); ?>">
                        <?php $__currentLoopData = $item['children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $isChildCart = trim((string) ($child['url'] ?? '')) === '#carrito'; ?>
                            <a href="<?php echo e($child['url']); ?>" target="<?php echo e($child['target'] ?? '_self'); ?>"
                               <?php if($isChildCart): ?> @click.prevent="mobileOpen = false; $dispatch('open-cart')" <?php else: ?> @click="mobileOpen = false" <?php endif; ?>
                               class="block py-1.5 text-xs font-semibold <?php echo e($subtitleClass); ?>">
                                <?php echo e($child['title']); ?>

                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <?php if($showCta): ?>
            <div class="pt-3 border-t <?php echo e($isDarkHeader ? 'border-white/10' : 'border-gray-100'); ?>">
                <a href="<?php echo e($ctaHref); ?>" target="<?php echo e($ctaTarget); ?>"
                   class="w-full py-3 rounded-xl text-xs font-bold flex items-center justify-center gap-2 <?php echo e($ctaBtnClass); ?>">
                    <?php if($ctaStyle === 'whatsapp' || $ctaUrlCustom === ''): ?>
                        <i class="fa-brands fa-whatsapp text-sm"></i>
                    <?php endif; ?>
                    <span><?php echo e($ctaText); ?></span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</header><?php /**PATH C:\laragon\www\nexus-web\resources\views/partials/header.blade.php ENDPATH**/ ?>