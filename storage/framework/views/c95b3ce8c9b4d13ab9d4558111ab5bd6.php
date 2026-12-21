<!-- resources/views/partials/footer.blade.php -->
<?php
    $activeTenant = class_exists(\App\Services\TenantContext::class)
        ? \App\Services\TenantContext::current()
        : null;
    $cartTenantId = $activeTenant?->id ?? ($globalSettings['tenant_id'] ?? 1);
    $previewSlug  = request()->route('tenantSlug')
        ?? (request()->is('s/*') ? request()->segment(2) : null);

    $basePrefix     = $previewSlug ? url('/s/' . $previewSlug) : url('');
    $homeUrl        = $previewSlug ? url('/s/' . $previewSlug) : url('/');
    $catalogBaseUrl = rtrim($basePrefix, '/') . '/catalogo';
    $blogBaseUrl    = rtrim($basePrefix, '/') . '/blog';

    $siteName          = $globalSettings['site_name'] ?? 'Mi Sitio Web';
    $siteDescription   = $globalSettings['site_description'] ?? '';
    $footerVariant     = $globalSettings['footer_variant'] ?? 'default';
    $footerBg          = $globalSettings['footer_bg'] ?? 'dark';
    $footerLogo        = $globalSettings['footer_logo'] ?? ($globalSettings['header_logo'] ?? '');
    $footerLogoSize    = $globalSettings['footer_logo_size'] ?? 'h-10';
    $footerLogoCont    = $globalSettings['footer_logo_container'] ?? 'none';
    $footerLogoScale   = $globalSettings['footer_logo_scale'] ?? 'scale-100';
    $footerShowText    = ($globalSettings['footer_show_brand_text'] ?? '0') === '1';
    $footerBrandTitle  = trim((string) ($globalSettings['footer_brand_title'] ?? '')) ?: $siteName;
    $footerBrandSub    = trim((string) ($globalSettings['footer_brand_subtitle'] ?? ''));

    $footerShowSocials = ($globalSettings['footer_show_socials'] ?? '1') === '1';
    $footerShowContact = ($globalSettings['footer_show_contact'] ?? '1') === '1';
    $footerDescription = trim((string) ($globalSettings['footer_description'] ?? '')) ?: $siteDescription;
    $footerCopyright   = trim((string) ($globalSettings['footer_copyright'] ?? ''))
        ?: ('© ' . date('Y') . ' ' . $siteName . '. Todos los derechos reservados.');

    // Módulos dinámicos independientes
    $showRecentPosts   = ($globalSettings['footer_show_recent_posts'] ?? '0') === '1'
        && isset($footerRecentPosts) && $footerRecentPosts->isNotEmpty();
    $showStoreCats     = ($globalSettings['footer_show_product_categories'] ?? '0') === '1'
        && isset($navStoreCategories) && $navStoreCategories->isNotEmpty();
    $showFooterCart    = ($globalSettings['footer_show_cart_link'] ?? '0') === '1';

    $linksFooter       = !empty($footerMenu) ? $footerMenu : ($headerMenu ?? []);

    $contactEmail      = trim((string) ($globalSettings['contact_email'] ?? ''));
    $rawWhatsapp       = trim((string) ($globalSettings['whatsapp_number'] ?? ''));

    $directory = json_decode($globalSettings['contact_directory_json'] ?? '{}', true);
    $phonesList = collect($directory['phones'] ?? [])
        ->filter(fn ($p) => !empty(trim((string) ($p['number'] ?? ''))))
        ->values();

    $socialsList = collect($directory['socials'] ?? [])
        ->filter(fn ($s) => !empty(trim((string) ($s['url'] ?? ''))))
        ->values();

    $socialIconsMap = [
        'Facebook'    => 'fa-brands fa-facebook-f',
        'Instagram'   => 'fa-brands fa-instagram',
        'TikTok'      => 'fa-brands fa-tiktok',
        'YouTube'     => 'fa-brands fa-youtube',
        'LinkedIn'    => 'fa-brands fa-linkedin-in',
        'X / Twitter' => 'fa-brands fa-x-twitter',
        'Spotify'     => 'fa-brands fa-spotify',
        'Google Maps' => 'fa-solid fa-location-dot',
    ];

    $themeStyles = match ($footerBg) {
        'brand_dark' => [
            'wrapper' => 'bg-brandDark text-white/80 border-t border-white/10',
            'heading' => 'text-white',
            'link'    => 'text-white/80 hover:text-brandLight',
            'border'  => 'border-white/15',
            'chip'    => 'bg-white/10 text-white hover:bg-brandLight hover:text-white',
            'muted'   => 'text-white/60',
        ],
        'brand_light' => [
            'wrapper' => 'bg-brandLight text-slate-900 border-t border-slate-950/10',
            'heading' => 'text-slate-950',
            'link'    => 'text-slate-900/85 hover:text-slate-950',
            'border'  => 'border-slate-950/15',
            'chip'    => 'bg-slate-950/10 text-slate-950 hover:bg-brandDark hover:text-white',
            'muted'   => 'text-slate-900/70',
        ],
        'brand_bg' => [
            'wrapper' => 'bg-brandBg text-brandGray border-t border-gray-200',
            'heading' => 'text-brandDark',
            'link'    => 'text-brandGray hover:text-brandDark',
            'border'  => 'border-gray-200',
            'chip'    => 'bg-black/5 text-brandDark hover:bg-brandDark hover:text-white',
            'muted'   => 'text-gray-500',
        ],
        'white' => [
            'wrapper' => 'bg-white text-brandGray border-t border-gray-200',
            'heading' => 'text-brandDark',
            'link'    => 'text-brandGray hover:text-brandDark',
            'border'  => 'border-gray-200',
            'chip'    => 'bg-gray-100 text-brandDark hover:bg-brandDark hover:text-white',
            'muted'   => 'text-gray-500',
        ],
        default => [
            'wrapper' => 'bg-gray-900 text-gray-400 border-t border-gray-800',
            'heading' => 'text-white',
            'link'    => 'text-gray-400 hover:text-white',
            'border'  => 'border-gray-800',
            'chip'    => 'bg-gray-800 text-gray-300 hover:bg-brandLight hover:text-white',
            'muted'   => 'text-gray-500',
        ],
    };

    $safeFooterScale = in_array($footerLogoScale, ['scale-100', 'scale-110', 'scale-125'], true)
        ? $footerLogoScale
        : 'scale-100';

    $footerHeightClass = match ($footerLogoSize) {
        'h-9'   => 'h-9',
        'h-12'  => 'h-12',
        'h-16'  => 'h-14 sm:h-16',
        'h-20'  => 'h-16 sm:h-20',
        'h-24'  => 'h-20 sm:h-24',
        default => 'h-10',
    };

    $footerCircleBoxClass = match ($footerLogoSize) {
        'h-9'   => 'h-11 w-11',
        'h-12'  => 'h-14 w-14',
        'h-16'  => 'h-16 w-16 sm:h-18 sm:w-18',
        'h-20'  => 'h-16 w-16 sm:h-20 sm:w-20',
        'h-24'  => 'h-20 w-20 sm:h-24 sm:w-24',
        default => 'h-12 w-12',
    };

    $footerLogoWrapperClass = match ($footerLogoCont) {
        'circle_white'  => "{$footerCircleBoxClass} bg-white rounded-full p-1.5 shadow-md ring-1 ring-black/5 overflow-hidden inline-flex items-center justify-center shrink-0",
        'rounded_white' => 'bg-white rounded-xl px-3 py-2 shadow-sm ring-1 ring-black/5 overflow-hidden inline-flex items-center justify-center shrink-0',
        default         => 'inline-flex items-center justify-center overflow-hidden shrink-0',
    };

    $footerLogoImgClass = $footerLogoCont === 'circle_white'
        ? "w-full h-full object-contain transition-transform {$safeFooterScale}"
        : trim("{$footerHeightClass} w-auto object-contain transition-transform {$safeFooterScale} " . ($footerLogoCont === 'invert_white' ? 'brightness-0 invert' : ''));
?>

<footer x-data="{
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
        class="<?php echo e($themeStyles['wrapper']); ?> transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">

        <?php if($footerVariant === 'compact'): ?>
            
            <div class="flex flex-col md:flex-row items-center justify-between gap-6 pb-8 border-b <?php echo e($themeStyles['border']); ?>">
                <a href="<?php echo e($homeUrl); ?>" class="inline-flex items-center gap-3 shrink-0">
                    <?php if($footerLogo !== ''): ?>
                        <span class="<?php echo e($footerLogoWrapperClass); ?>">
                            <img src="<?php echo e(asset('storage/' . $footerLogo)); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($footerLogoImgClass); ?>">
                        </span>
                        <?php if($footerShowText): ?>
                            <span class="flex flex-col leading-tight text-left">
                                <span class="font-black text-lg tracking-tight <?php echo e($themeStyles['heading']); ?>"><?php echo e($footerBrandTitle); ?></span>
                                <?php if($footerBrandSub !== ''): ?>
                                    <span class="text-[10px] font-bold uppercase tracking-[0.16em] <?php echo e($themeStyles['muted']); ?>"><?php echo e($footerBrandSub); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="font-black text-xl tracking-tight <?php echo e($themeStyles['heading']); ?>"><?php echo e($siteName); ?></span>
                    <?php endif; ?>
                </a>

                <nav class="flex flex-wrap items-center justify-center gap-6 text-sm font-medium">
                    <?php $__currentLoopData = $linksFooter; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php $isCartLink = trim((string) ($item['url'] ?? '')) === '#carrito'; ?>
                        <?php if(!empty($item['children'])): ?>
                            <div x-data="{ open: false }" @click.away="open = false" class="relative">
                                <button type="button" @click="open = !open"
                                        class="inline-flex items-center gap-1.5 <?php echo e($themeStyles['link']); ?> transition">
                                    <span><?php echo e($item['title']); ?></span>
                                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                                </button>
                                <div x-show="open" x-transition style="display: none;"
                                     class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 min-w-[180px] rounded-xl bg-gray-900 border border-gray-700 shadow-xl py-1.5 z-30 text-left">
                                    <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                                       <?php if($isCartLink): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                                       class="block px-4 py-2 text-xs font-bold text-white hover:bg-white/10 transition"><?php echo e($item['title']); ?></a>
                                    <?php $__currentLoopData = $item['children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php $isChildCart = trim((string) ($child['url'] ?? '')) === '#carrito'; ?>
                                        <a href="<?php echo e($child['url']); ?>" target="<?php echo e($child['target'] ?? '_self'); ?>"
                                           <?php if($isChildCart): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                                           class="block px-4 py-1.5 text-xs text-gray-300 hover:text-white hover:bg-white/10 transition"><?php echo e($child['title']); ?></a>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                               <?php if($isCartLink): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                               class="<?php echo e($themeStyles['link']); ?> transition"><?php echo e($item['title']); ?></a>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </nav>

                <div class="flex items-center gap-2.5">
                    <?php if($showFooterCart): ?>
                        <button type="button" @click="$dispatch('open-cart')"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-2 transition <?php echo e($themeStyles['chip']); ?>">
                            <i class="fa-solid fa-cart-shopping"></i>
                            <span>Carrito</span>
                            <span x-show="cartCount > 0" style="display: none;" x-text="'(' + cartCount + ')'"></span>
                        </button>
                    <?php endif; ?>

                    <?php if($footerShowSocials && $socialsList->isNotEmpty()): ?>
                        <?php $__currentLoopData = $socialsList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $soc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $icon = $socialIconsMap[$soc['network'] ?? ''] ?? 'fa-solid fa-globe'; ?>
                            <a href="<?php echo e($soc['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo e($soc['network'] ?? 'Red social'); ?>"
                               class="w-9 h-9 rounded-xl flex items-center justify-center transition <?php echo e($themeStyles['chip']); ?>">
                                <i class="<?php echo e($icon); ?> text-sm"></i>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif($footerVariant === 'centered'): ?>
            
            <div class="flex flex-col items-center text-center space-y-6 pb-10 border-b <?php echo e($themeStyles['border']); ?>">
                <a href="<?php echo e($homeUrl); ?>" class="inline-flex flex-col sm:flex-row items-center gap-3">
                    <?php if($footerLogo !== ''): ?>
                        <span class="<?php echo e($footerLogoWrapperClass); ?>">
                            <img src="<?php echo e(asset('storage/' . $footerLogo)); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($footerLogoImgClass); ?>">
                        </span>
                        <?php if($footerShowText): ?>
                            <span class="flex flex-col leading-tight text-center sm:text-left">
                                <span class="font-black text-xl tracking-tight <?php echo e($themeStyles['heading']); ?>"><?php echo e($footerBrandTitle); ?></span>
                                <?php if($footerBrandSub !== ''): ?>
                                    <span class="text-[11px] font-bold uppercase tracking-[0.16em] <?php echo e($themeStyles['muted']); ?>"><?php echo e($footerBrandSub); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="font-black text-2xl tracking-tight <?php echo e($themeStyles['heading']); ?>"><?php echo e($siteName); ?></span>
                    <?php endif; ?>
                </a>

                <?php if($footerDescription !== ''): ?>
                    <p class="max-w-xl text-sm leading-relaxed"><?php echo e($footerDescription); ?></p>
                <?php endif; ?>

                <nav class="flex flex-wrap items-center justify-center gap-6 text-sm font-semibold">
                    <?php $__currentLoopData = $linksFooter; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php $isCartLink = trim((string) ($item['url'] ?? '')) === '#carrito'; ?>
                        <?php if(!empty($item['children'])): ?>
                            <div x-data="{ open: false }" @click.away="open = false" class="relative">
                                <button type="button" @click="open = !open"
                                        class="inline-flex items-center gap-1.5 <?php echo e($themeStyles['link']); ?> transition">
                                    <span><?php echo e($item['title']); ?></span>
                                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                                </button>
                                <div x-show="open" x-transition style="display: none;"
                                     class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 min-w-[180px] rounded-xl bg-gray-900 border border-gray-700 shadow-xl py-1.5 z-30 text-left">
                                    <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                                       <?php if($isCartLink): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                                       class="block px-4 py-2 text-xs font-bold text-white hover:bg-white/10 transition"><?php echo e($item['title']); ?></a>
                                    <?php $__currentLoopData = $item['children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php $isChildCart = trim((string) ($child['url'] ?? '')) === '#carrito'; ?>
                                        <a href="<?php echo e($child['url']); ?>" target="<?php echo e($child['target'] ?? '_self'); ?>"
                                           <?php if($isChildCart): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                                           class="block px-4 py-1.5 text-xs text-gray-300 hover:text-white hover:bg-white/10 transition"><?php echo e($child['title']); ?></a>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                               <?php if($isCartLink): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                               class="<?php echo e($themeStyles['link']); ?> transition"><?php echo e($item['title']); ?></a>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </nav>

                <?php if($showFooterCart): ?>
                    <button type="button" @click="$dispatch('open-cart')"
                            class="px-4 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-2 transition <?php echo e($themeStyles['chip']); ?>">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <span>Ver mi Pedido / Carrito</span>
                        <span x-show="cartCount > 0" style="display: none;" x-text="'(' + cartCount + ')'"></span>
                    </button>
                <?php endif; ?>

                <?php if($footerShowContact && ($contactEmail !== '' || $rawWhatsapp !== '' || $phonesList->isNotEmpty())): ?>
                    <div class="flex flex-wrap items-center justify-center gap-5 text-xs font-medium">
                        <?php if($phonesList->isNotEmpty()): ?>
                            <?php $__currentLoopData = $phonesList->take(2); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $phone): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $digits = preg_replace('/\D+/', '', $phone['number']); ?>
                                <a href="<?php echo e(!empty($phone['is_whatsapp']) ? 'https://wa.me/' . $digits : 'tel:' . $digits); ?>"
                                   target="<?php echo e(!empty($phone['is_whatsapp']) ? '_blank' : '_self'); ?>"
                                   class="inline-flex items-center gap-1.5 <?php echo e($themeStyles['link']); ?> transition">
                                    <i class="<?php echo e(!empty($phone['is_whatsapp']) ? 'fa-brands fa-whatsapp' : 'fa-solid fa-phone'); ?>"></i>
                                    <span><?php echo e(!empty($phone['label']) ? $phone['label'] . ': ' : ''); ?><?php echo e($phone['number']); ?></span>
                                </a>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php elseif($rawWhatsapp !== ''): ?>
                            <a href="https://wa.me/<?php echo e(preg_replace('/\D+/', '', $rawWhatsapp)); ?>" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 <?php echo e($themeStyles['link']); ?> transition">
                                <i class="fa-brands fa-whatsapp"></i>
                                <span><?php echo e($rawWhatsapp); ?></span>
                            </a>
                        <?php endif; ?>

                        <?php if($contactEmail !== ''): ?>
                            <a href="mailto:<?php echo e($contactEmail); ?>" class="inline-flex items-center gap-1.5 <?php echo e($themeStyles['link']); ?> transition">
                                <i class="fa-solid fa-envelope"></i>
                                <span><?php echo e($contactEmail); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if($footerShowSocials && $socialsList->isNotEmpty()): ?>
                    <div class="flex items-center justify-center gap-3 pt-1">
                        <?php $__currentLoopData = $socialsList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $soc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $icon = $socialIconsMap[$soc['network'] ?? ''] ?? 'fa-solid fa-globe'; ?>
                            <a href="<?php echo e($soc['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo e($soc['network'] ?? 'Red social'); ?>"
                               class="w-10 h-10 rounded-xl flex items-center justify-center transition <?php echo e($themeStyles['chip']); ?>">
                                <i class="<?php echo e($icon); ?> text-sm"></i>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php else: ?>
            
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10 pb-10 border-b <?php echo e($themeStyles['border']); ?>">
                <div class="md:col-span-5 space-y-4">
                    <a href="<?php echo e($homeUrl); ?>" class="inline-flex items-center gap-3.5">
                        <?php if($footerLogo !== ''): ?>
                            <span class="<?php echo e($footerLogoWrapperClass); ?>">
                                <img src="<?php echo e(asset('storage/' . $footerLogo)); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($footerLogoImgClass); ?>">
                            </span>
                            <?php if($footerShowText): ?>
                                <span class="flex flex-col leading-tight">
                                    <span class="font-black text-xl tracking-tight <?php echo e($themeStyles['heading']); ?>"><?php echo e($footerBrandTitle); ?></span>
                                    <?php if($footerBrandSub !== ''): ?>
                                        <span class="text-[11px] font-bold uppercase tracking-[0.16em] <?php echo e($themeStyles['muted']); ?>"><?php echo e($footerBrandSub); ?></span>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="font-black text-2xl tracking-tight <?php echo e($themeStyles['heading']); ?>"><?php echo e($siteName); ?></span>
                        <?php endif; ?>
                    </a>

                    <?php if($footerDescription !== ''): ?>
                        <p class="text-sm leading-relaxed max-w-md"><?php echo e($footerDescription); ?></p>
                    <?php endif; ?>

                    <?php if($showFooterCart): ?>
                        <div class="pt-1">
                            <button type="button" @click="$dispatch('open-cart')"
                                    class="px-4 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-2 transition <?php echo e($themeStyles['chip']); ?>">
                                <i class="fa-solid fa-cart-shopping"></i>
                                <span>Ver mi Pedido / Carrito</span>
                                <span x-show="cartCount > 0" style="display: none;" x-text="'(' + cartCount + ')'"></span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="md:col-span-3 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-widest <?php echo e($themeStyles['heading']); ?>">Navegación</h4>
                    <ul class="space-y-2.5 text-sm">
                        <?php $__currentLoopData = $linksFooter; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $isCartLink = trim((string) ($item['url'] ?? '')) === '#carrito'; ?>
                            <li class="space-y-1.5">
                                <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>"
                                   <?php if($isCartLink): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                                   class="<?php echo e($themeStyles['link']); ?> transition font-medium"><?php echo e($item['title']); ?></a>

                                <?php if(!empty($item['children'])): ?>
                                    <ul class="pl-3.5 mt-1 space-y-1.5 border-l <?php echo e($themeStyles['border']); ?>">
                                        <?php $__currentLoopData = $item['children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <?php $isChildCart = trim((string) ($child['url'] ?? '')) === '#carrito'; ?>
                                            <li>
                                                <a href="<?php echo e($child['url']); ?>" target="<?php echo e($child['target'] ?? '_self'); ?>"
                                                   <?php if($isChildCart): ?> @click.prevent="$dispatch('open-cart')" <?php endif; ?>
                                                   class="<?php echo e($themeStyles['muted']); ?> hover:underline text-xs transition"><?php echo e($child['title']); ?></a>
                                            </li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>

                <div class="md:col-span-4 space-y-4">
                    <h4 class="text-xs font-bold uppercase tracking-widest <?php echo e($themeStyles['heading']); ?>">
                        <?php echo e($footerShowContact ? 'Contacto & Redes' : 'Síguenos'); ?>

                    </h4>

                    <?php if($footerShowContact): ?>
                        <ul class="space-y-2.5 text-sm">
                            <?php if($phonesList->isNotEmpty()): ?>
                                <?php $__currentLoopData = $phonesList->take(3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $phone): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php $digits = preg_replace('/\D+/', '', $phone['number']); ?>
                                    <li>
                                        <a href="<?php echo e(!empty($phone['is_whatsapp']) ? 'https://wa.me/' . $digits : 'tel:' . $digits); ?>"
                                           target="<?php echo e(!empty($phone['is_whatsapp']) ? '_blank' : '_self'); ?>"
                                           class="inline-flex items-center gap-2 <?php echo e($themeStyles['link']); ?> transition">
                                            <i class="<?php echo e(!empty($phone['is_whatsapp']) ? 'fa-brands fa-whatsapp' : 'fa-solid fa-phone'); ?> w-4 text-center"></i>
                                            <span>
                                                <?php if(!empty($phone['label'])): ?><strong><?php echo e($phone['label']); ?>:</strong> <?php endif; ?>
                                                <?php echo e($phone['number']); ?>

                                            </span>
                                        </a>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php elseif($rawWhatsapp !== ''): ?>
                                <li>
                                    <a href="https://wa.me/<?php echo e(preg_replace('/\D+/', '', $rawWhatsapp)); ?>" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-2 <?php echo e($themeStyles['link']); ?> transition">
                                        <i class="fa-brands fa-whatsapp w-4 text-center"></i>
                                        <span><?php echo e($rawWhatsapp); ?></span>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if($contactEmail !== ''): ?>
                                <li>
                                    <a href="mailto:<?php echo e($contactEmail); ?>" class="inline-flex items-center gap-2 <?php echo e($themeStyles['link']); ?> transition">
                                        <i class="fa-solid fa-envelope w-4 text-center"></i>
                                        <span><?php echo e($contactEmail); ?></span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if($footerShowSocials && $socialsList->isNotEmpty()): ?>
                        <div class="flex flex-wrap items-center gap-2.5 pt-2">
                            <?php $__currentLoopData = $socialsList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $soc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $icon = $socialIconsMap[$soc['network'] ?? ''] ?? 'fa-solid fa-globe'; ?>
                                <a href="<?php echo e($soc['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo e($soc['network'] ?? 'Red social'); ?>"
                                   class="w-10 h-10 rounded-xl flex items-center justify-center transition <?php echo e($themeStyles['chip']); ?>">
                                    <i class="<?php echo e($icon); ?> text-sm"></i>
                                </a>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        
        <?php if($showStoreCats || $showRecentPosts): ?>
            <div class="grid grid-cols-1 <?php echo e(($showStoreCats && $showRecentPosts) ? 'md:grid-cols-2' : ''); ?> gap-8 py-8 border-b <?php echo e($themeStyles['border']); ?>">
                <?php if($showStoreCats): ?>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold uppercase tracking-widest <?php echo e($themeStyles['heading']); ?>">Catálogo</h4>
                            <a href="<?php echo e($catalogBaseUrl); ?>" class="text-xs font-semibold <?php echo e($themeStyles['link']); ?>">Ver todo →</a>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <?php $__currentLoopData = $navStoreCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <a href="<?php echo e($catalogBaseUrl . '/categoria/' . $cat->slug); ?>"
                                   class="px-3 py-1.5 rounded-xl text-xs font-semibold transition <?php echo e($themeStyles['chip']); ?>">
                                    <?php echo e($cat->name); ?>

                                </a>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if($showRecentPosts): ?>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold uppercase tracking-widest <?php echo e($themeStyles['heading']); ?>">Últimas Entradas del Blog</h4>
                            <a href="<?php echo e($blogBaseUrl); ?>" class="text-xs font-semibold <?php echo e($themeStyles['link']); ?>">Ver blog →</a>
                        </div>
                        <ul class="space-y-2 text-sm">
                            <?php $__currentLoopData = $footerRecentPosts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rPost): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li>
                                    <a href="<?php echo e($blogBaseUrl . '/' . $rPost->slug); ?>" class="inline-flex items-baseline gap-2 <?php echo e($themeStyles['link']); ?> transition">
                                        <span class="font-medium"><?php echo e($rPost->title); ?></span>
                                        <span class="text-[11px] <?php echo e($themeStyles['muted']); ?> shrink-0">
                                        <?php echo e($rPost->date_label ?? ($rPost->published_at ?? $rPost->created_at)?->format('d M Y')); ?>

                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        
        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs <?php echo e($themeStyles['muted']); ?>">
            <p><?php echo e($footerCopyright); ?></p>
            <p class="opacity-80"><?php echo e($siteName); ?></p>
        </div>
    </div>
</footer><?php /**PATH C:\laragon\www\nexus-web\resources\views/partials/footer.blade.php ENDPATH**/ ?>