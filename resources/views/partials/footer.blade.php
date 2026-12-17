<!-- resources/views/partials/footer.blade.php -->
@php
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

    $linksFooter       = !empty($footerMenu) ? $footerMenu : ($headerMenu ?? []);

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
@endphp

<footer class="{{ $themeStyles['wrapper'] }} transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">

        @if($footerVariant === 'compact')
            {{-- VARIANTE COMPACTA --}}
            <div class="flex flex-col md:flex-row items-center justify-between gap-6 pb-8 border-b {{ $themeStyles['border'] }}">
                <a href="{{ $homeUrl }}" class="shrink-0">
                    @if($footerLogo !== '')
                        <img src="{{ asset('storage/' . $footerLogo) }}" alt="{{ $siteName }}" class="{{ $footerLogoSize }} w-auto object-contain">
                    @else
                        <span class="font-black text-xl tracking-tight {{ $themeStyles['heading'] }}">{{ $siteName }}</span>
                    @endif
                </a>

                <nav class="flex flex-wrap items-center justify-center gap-6 text-sm font-medium">
                    @foreach($linksFooter as $item)
                        <a href="{{ $item['url'] }}" target="{{ $item['target'] ?? '_self' }}" class="{{ $themeStyles['link'] }} transition">
                            {{ $item['title'] }}
                        </a>
                    @endforeach
                </nav>

                @if($footerShowSocials && $socialsList->isNotEmpty())
                    <div class="flex items-center gap-2.5">
                        @foreach($socialsList as $soc)
                            @php $icon = $socialIconsMap[$soc['network'] ?? ''] ?? 'fa-solid fa-globe'; @endphp
                            <a href="{{ $soc['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $soc['network'] ?? 'Red social' }}"
                               class="w-9 h-9 rounded-xl flex items-center justify-center transition {{ $themeStyles['chip'] }}">
                                <i class="{{ $icon }} text-sm"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

        @elseif($footerVariant === 'centered')
            {{-- VARIANTE CENTRADA --}}
            <div class="flex flex-col items-center text-center space-y-6 pb-10 border-b {{ $themeStyles['border'] }}">
                <a href="{{ $homeUrl }}">
                    @if($footerLogo !== '')
                        <img src="{{ asset('storage/' . $footerLogo) }}" alt="{{ $siteName }}" class="{{ $footerLogoSize }} w-auto object-contain mx-auto">
                    @else
                        <span class="font-black text-2xl tracking-tight {{ $themeStyles['heading'] }}">{{ $siteName }}</span>
                    @endif
                </a>

                @if($footerDescription !== '')
                    <p class="max-w-xl text-sm leading-relaxed">{{ $footerDescription }}</p>
                @endif

                <nav class="flex flex-wrap items-center justify-center gap-6 text-sm font-semibold">
                    @foreach($linksFooter as $item)
                        <a href="{{ $item['url'] }}" target="{{ $item['target'] ?? '_self' }}" class="{{ $themeStyles['link'] }} transition">
                            {{ $item['title'] }}
                        </a>
                    @endforeach
                </nav>

                @if($footerShowContact && ($contactEmail !== '' || $rawWhatsapp !== '' || $phonesList->isNotEmpty()))
                    <div class="flex flex-wrap items-center justify-center gap-5 text-xs font-medium">
                        @if($phonesList->isNotEmpty())
                            @foreach($phonesList->take(2) as $phone)
                                @php $digits = preg_replace('/\D+/', '', $phone['number']); @endphp
                                <a href="{{ !empty($phone['is_whatsapp']) ? 'https://wa.me/' . $digits : 'tel:' . $digits }}"
                                   target="{{ !empty($phone['is_whatsapp']) ? '_blank' : '_self' }}"
                                   class="inline-flex items-center gap-1.5 {{ $themeStyles['link'] }} transition">
                                    <i class="{{ !empty($phone['is_whatsapp']) ? 'fa-brands fa-whatsapp' : 'fa-solid fa-phone' }}"></i>
                                    <span>{{ !empty($phone['label']) ? $phone['label'] . ': ' : '' }}{{ $phone['number'] }}</span>
                                </a>
                            @endforeach
                        @elseif($rawWhatsapp !== '')
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $rawWhatsapp) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 {{ $themeStyles['link'] }} transition">
                                <i class="fa-brands fa-whatsapp"></i>
                                <span>{{ $rawWhatsapp }}</span>
                            </a>
                        @endif

                        @if($contactEmail !== '')
                            <a href="mailto:{{ $contactEmail }}" class="inline-flex items-center gap-1.5 {{ $themeStyles['link'] }} transition">
                                <i class="fa-solid fa-envelope"></i>
                                <span>{{ $contactEmail }}</span>
                            </a>
                        @endif
                    </div>
                @endif

                @if($footerShowSocials && $socialsList->isNotEmpty())
                    <div class="flex items-center justify-center gap-3 pt-1">
                        @foreach($socialsList as $soc)
                            @php $icon = $socialIconsMap[$soc['network'] ?? ''] ?? 'fa-solid fa-globe'; @endphp
                            <a href="{{ $soc['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $soc['network'] ?? 'Red social' }}"
                               class="w-10 h-10 rounded-xl flex items-center justify-center transition {{ $themeStyles['chip'] }}">
                                <i class="{{ $icon }} text-sm"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

        @else
            {{-- VARIANTE CLÁSICA 4 COLUMNAS --}}
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10 pb-10 border-b {{ $themeStyles['border'] }}">
                <!-- Marca y Descripción -->
                <div class="md:col-span-5 space-y-4">
                    <a href="{{ $homeUrl }}" class="inline-block">
                        @if($footerLogo !== '')
                            <img src="{{ asset('storage/' . $footerLogo) }}" alt="{{ $siteName }}" class="{{ $footerLogoSize }} w-auto object-contain">
                        @else
                            <span class="font-black text-2xl tracking-tight {{ $themeStyles['heading'] }}">{{ $siteName }}</span>
                        @endif
                    </a>

                    @if($footerDescription !== '')
                        <p class="text-sm leading-relaxed max-w-md">{{ $footerDescription }}</p>
                    @endif
                </div>

                <!-- Navegación -->
                <div class="md:col-span-3 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-widest {{ $themeStyles['heading'] }}">Navegación</h4>
                    <ul class="space-y-2.5 text-sm">
                        @foreach($linksFooter as $item)
                            <li>
                                <a href="{{ $item['url'] }}" target="{{ $item['target'] ?? '_self' }}" class="{{ $themeStyles['link'] }} transition">
                                    {{ $item['title'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <!-- Contacto y Redes Sociales -->
                <div class="md:col-span-4 space-y-4">
                    <h4 class="text-xs font-bold uppercase tracking-widest {{ $themeStyles['heading'] }}">
                        {{ $footerShowContact ? 'Contacto & Redes' : 'Síguenos' }}
                    </h4>

                    @if($footerShowContact)
                        <ul class="space-y-2.5 text-sm">
                            @if($phonesList->isNotEmpty())
                                @foreach($phonesList->take(3) as $phone)
                                    @php $digits = preg_replace('/\D+/', '', $phone['number']); @endphp
                                    <li>
                                        <a href="{{ !empty($phone['is_whatsapp']) ? 'https://wa.me/' . $digits : 'tel:' . $digits }}"
                                           target="{{ !empty($phone['is_whatsapp']) ? '_blank' : '_self' }}"
                                           class="inline-flex items-center gap-2 {{ $themeStyles['link'] }} transition">
                                            <i class="{{ !empty($phone['is_whatsapp']) ? 'fa-brands fa-whatsapp' : 'fa-solid fa-phone' }} w-4 text-center"></i>
                                            <span>
                                                @if(!empty($phone['label']))
                                                    <strong>{{ $phone['label'] }}:</strong>
                                                @endif
                                                {{ $phone['number'] }}
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            @elseif($rawWhatsapp !== '')
                                <li>
                                    <a href="https://wa.me/{{ preg_replace('/\D+/', '', $rawWhatsapp) }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-2 {{ $themeStyles['link'] }} transition">
                                        <i class="fa-brands fa-whatsapp w-4 text-center"></i>
                                        <span>{{ $rawWhatsapp }}</span>
                                    </a>
                                </li>
                            @endif

                            @if($contactEmail !== '')
                                <li>
                                    <a href="mailto:{{ $contactEmail }}" class="inline-flex items-center gap-2 {{ $themeStyles['link'] }} transition">
                                        <i class="fa-solid fa-envelope w-4 text-center"></i>
                                        <span>{{ $contactEmail }}</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    @endif

                    @if($footerShowSocials && $socialsList->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-2.5 pt-2">
                            @foreach($socialsList as $soc)
                                @php $icon = $socialIconsMap[$soc['network'] ?? ''] ?? 'fa-solid fa-globe'; @endphp
                                <a href="{{ $soc['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $soc['network'] ?? 'Red social' }}"
                                   class="w-10 h-10 rounded-xl flex items-center justify-center transition {{ $themeStyles['chip'] }}">
                                    <i class="{{ $icon }} text-sm"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- BARRA INFERIOR DE COPYRIGHT --}}
        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs {{ $themeStyles['muted'] }}">
            <p>{{ $footerCopyright }}</p>
            <p class="opacity-80">{{ $siteName }}</p>
        </div>
    </div>
</footer>