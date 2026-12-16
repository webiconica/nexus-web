<!-- resources/views/partials/footer.blade.php -->
<?php
    $activeTenant = class_exists(\App\Services\TenantContext::class)
        ? \App\Services\TenantContext::current()
        : null;
    $isPreviewSubpath = request()->is('s/*') && $activeTenant && !empty($activeTenant->slug);
    $homeUrl = $isPreviewSubpath ? url('/s/' . $activeTenant->slug) : url('/');

    $siteName          = $globalSettings['site_name'] ?? 'Mi Sitio Web';
    $siteDescription   = $globalSettings['site_description'] ?? '';
    $footerVariant     = $globalSettings['footer_variant'] ?? 'default';
    $footerBg          = $globalSettings['footer_bg'] ?? 'dark';
    $footerLogo        = $globalSettings['footer_logo'] ?? ($globalSettings['header_logo'] ?? '');
    $footerLogoSize    = $globalSettings['footer_logo_size'] ?? 'h-10';
    $footerShowSocials = ($globalSettings['footer_show_socials'] ?? '1') === '1';
    $footerShowContact = ($globalSettings['footer_show_contact'] ?? '1') === '1';
    $footerDescription = trim((string) ($globalSettings['footer_description'] ?? '')) ?: $siteDescription;
    $footerCopyright   = trim((string) ($globalSettings['footer_copyright'] ?? ''))
        ?: ('© ' . date('Y') . ' ' . $siteName . '. Todos los derechos reservados.');

    $contactEmail      = trim((string) ($globalSettings['contact_email'] ?? ''));
    $rawWhatsapp       = trim((string) ($globalSettings['whatsapp_number'] ?? ''));

    // Leer Directorio Dinámico (teléfonos y redes sociales)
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

    // Paleta de estilos según footer_bg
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
        default => [ // dark
            'wrapper' => 'bg-gray-900 text-gray-400 border-t border-gray-800',
            'heading' => 'text-white',
            'link'    => 'text-gray-400 hover:text-white',
            'border'  => 'border-gray-800',
            'chip'    => 'bg-gray-800 text-gray-300 hover:bg-brandLight hover:text-white',
            'muted'   => 'text-gray-500',
        ],
    };
?>

<footer class="<?php echo e($themeStyles['wrapper']); ?> transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">

        <?php if($footerVariant === 'compact'): ?>
            
            <div class="flex flex-col md:flex-row items-center justify-between gap-6 pb-8 border-b <?php echo e($themeStyles['border']); ?>">
                <a href="<?php echo e($homeUrl); ?>" class="shrink-0">
                    <?php if($footerLogo !== ''): ?>
                        <img src="<?php echo e(asset('storage/' . $footerLogo)); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($footerLogoSize); ?> w-auto object-contain">
                    <?php else: ?>
                        <span class="font-black text-xl tracking-tight <?php echo e($themeStyles['heading']); ?>"><?php echo e($siteName); ?></span>
                    <?php endif; ?>
                </a>

                <nav class="flex flex-wrap items-center justify-center gap-6 text-sm font-medium">
                    <?php $__currentLoopData = $headerMenu ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>" class="<?php echo e($themeStyles['link']); ?> transition">
                            <?php echo e($item['title']); ?>

                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </nav>

                <?php if($footerShowSocials && $socialsList->isNotEmpty()): ?>
                    <div class="flex items-center gap-2.5">
                        <?php $__currentLoopData = $socialsList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $soc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $icon = $socialIconsMap[$soc['network'] ?? ''] ?? 'fa-solid fa-globe'; ?>
                            <a href="<?php echo e($soc['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo e($soc['network'] ?? 'Red social'); ?>"
                               class="w-9 h-9 rounded-xl flex items-center justify-center transition <?php echo e($themeStyles['chip']); ?>">
                                <i class="<?php echo e($icon); ?> text-sm"></i>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php elseif($footerVariant === 'centered'): ?>
            
            <div class="flex flex-col items-center text-center space-y-6 pb-10 border-b <?php echo e($themeStyles['border']); ?>">
                <a href="<?php echo e($homeUrl); ?>">
                    <?php if($footerLogo !== ''): ?>
                        <img src="<?php echo e(asset('storage/' . $footerLogo)); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($footerLogoSize); ?> w-auto object-contain mx-auto">
                    <?php else: ?>
                        <span class="font-black text-2xl tracking-tight <?php echo e($themeStyles['heading']); ?>"><?php echo e($siteName); ?></span>
                    <?php endif; ?>
                </a>

                <?php if($footerDescription !== ''): ?>
                    <p class="max-w-xl text-sm leading-relaxed"><?php echo e($footerDescription); ?></p>
                <?php endif; ?>

                <nav class="flex flex-wrap items-center justify-center gap-6 text-sm font-semibold">
                    <?php $__currentLoopData = $headerMenu ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>" class="<?php echo e($themeStyles['link']); ?> transition">
                            <?php echo e($item['title']); ?>

                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </nav>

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
                <!-- Marca y Descripción -->
                <div class="md:col-span-5 space-y-4">
                    <a href="<?php echo e($homeUrl); ?>" class="inline-block">
                        <?php if($footerLogo !== ''): ?>
                            <img src="<?php echo e(asset('storage/' . $footerLogo)); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($footerLogoSize); ?> w-auto object-contain">
                        <?php else: ?>
                            <span class="font-black text-2xl tracking-tight <?php echo e($themeStyles['heading']); ?>"><?php echo e($siteName); ?></span>
                        <?php endif; ?>
                    </a>

                    <?php if($footerDescription !== ''): ?>
                        <p class="text-sm leading-relaxed max-w-md"><?php echo e($footerDescription); ?></p>
                    <?php endif; ?>
                </div>

                <!-- Navegación -->
                <div class="md:col-span-3 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-widest <?php echo e($themeStyles['heading']); ?>">Navegación</h4>
                    <ul class="space-y-2.5 text-sm">
                        <?php $__currentLoopData = $headerMenu ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li>
                                <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target'] ?? '_self'); ?>" class="<?php echo e($themeStyles['link']); ?> transition">
                                    <?php echo e($item['title']); ?>

                                </a>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>

                <!-- Contacto y Redes Sociales -->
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
                                                <?php if(!empty($phone['label'])): ?>
                                                    <strong><?php echo e($phone['label']); ?>:</strong>
                                                <?php endif; ?>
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

        
        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs <?php echo e($themeStyles['muted']); ?>">
            <p><?php echo e($footerCopyright); ?></p>
            <p class="opacity-80"><?php echo e($siteName); ?></p>
        </div>
    </div>
</footer><?php /**PATH C:\laragon\www\nexus-web\resources\views/partials/footer.blade.php ENDPATH**/ ?>