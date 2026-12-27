@extends('layouts.web')

@section('content')
@php
    $gallery       = $product->resolvedGallery();
    $variantConfig = $product->normalizedVariants();
    $priceRange    = $product->priceRange();

    $productPayload = [
        'id'            => $product->id,
        'name'          => $product->name,
        'baseSku'       => (string) ($product->sku ?? ''),
        'basePrice'     => $product->price,
        'currency'      => $product->currency ?: 'MXN',
        'gallery'       => $gallery,
        'variantConfig' => $variantConfig,
        'priceRange'    => $priceRange,
    ];
@endphp

<div x-data="catalogProductShow(@js($productPayload))"
     @keydown.escape.window="lightboxOpen = false"
     @keydown.arrow-left.window="if (lightboxOpen) prevImage()"
     @keydown.arrow-right.window="if (lightboxOpen) nextImage()"
     class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-16">

    {{-- Breadcrumb jerárquico --}}
    <nav class="text-xs text-gray-500 flex flex-wrap items-center gap-2">
        <a href="{{ url($basePrefix) }}" class="hover:text-brandDark font-semibold">Catálogo</a>
        @if($product->category?->parent)
            <span>/</span>
            <a href="{{ url($basePrefix . '/categoria/' . $product->category->parent->slug) }}" class="hover:text-brandDark">
                {{ $product->category->parent->name }}
            </a>
        @endif
        @if($product->category)
            <span>/</span>
            <a href="{{ url($basePrefix . '/categoria/' . $product->category->slug) }}" class="hover:text-brandDark">
                {{ $product->category->name }}
            </a>
        @endif
        <span>/</span>
        <span class="text-gray-800 font-semibold">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        {{-- Galería Interactiva con Navegación y Zoom --}}
        <div class="lg:col-span-6 space-y-4">
            <div class="aspect-square bg-white rounded-3xl border border-gray-200 overflow-hidden flex items-center justify-center relative group">
                <template x-if="activeImage">
                    <img :src="activeImage"
                         alt="{{ $product->name }}"
                         @click="lightboxOpen = true"
                         class="w-full h-full object-contain cursor-zoom-in transition duration-300">
                </template>
                <template x-if="!activeImage">
                    <i class="fa-solid fa-box-open text-6xl text-gray-200"></i>
                </template>

                {{-- Botón ampliar --}}
                <button type="button" x-show="activeImage" style="display: none;"
                        @click="lightboxOpen = true"
                        title="Ampliar imagen"
                        class="absolute top-3 right-3 w-9 h-9 rounded-full bg-white/90 hover:bg-white text-gray-700 shadow-md flex items-center justify-center text-xs transition opacity-80 group-hover:opacity-100">
                    <i class="fa-solid fa-expand"></i>
                </button>

                {{-- Flechas anterior / siguiente --}}
                <template x-if="allImages.length > 1">
                    <div>
                        <button type="button" @click="prevImage()"
                                aria-label="Imagen anterior"
                                class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 hover:bg-white text-gray-800 shadow-md flex items-center justify-center transition opacity-0 group-hover:opacity-100">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </button>
                        <button type="button" @click="nextImage()"
                                aria-label="Imagen siguiente"
                                class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 hover:bg-white text-gray-800 shadow-md flex items-center justify-center transition opacity-0 group-hover:opacity-100">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </button>
                        <span class="absolute bottom-3 right-3 bg-slate-900/75 text-white text-[11px] font-bold px-2.5 py-1 rounded-full"
                              x-text="(activeImageIndex + 1) + ' / ' + allImages.length"></span>
                    </div>
                </template>
            </div>

            {{-- Miniaturas --}}
            <div x-show="allImages.length > 1" style="display: none;" class="grid grid-cols-5 sm:grid-cols-6 gap-2.5">
                <template x-for="(img, idx) in allImages" :key="idx + '-' + img">
                    <button type="button" @click="activeImage = img"
                            :class="activeImage === img ? 'ring-2 ring-brandLight border-brandLight opacity-100' : 'border-gray-200 opacity-70 hover:opacity-100'"
                            class="aspect-square rounded-xl overflow-hidden border bg-white transition">
                        <img :src="img" alt="{{ $product->name }}" class="w-full h-full object-cover">
                    </button>
                </template>
            </div>
        </div>

        {{-- Información, Variaciones Flexibles y Compra/Cotización --}}
        <div class="lg:col-span-6 space-y-6">
            <div>
                <span x-show="resolvedSku" style="display: none;"
                      class="text-xs font-bold uppercase tracking-wider text-gray-400"
                      x-text="'SKU: ' + resolvedSku"></span>
                <h1 class="text-3xl md:text-4xl font-black text-brandDark mt-1">{{ $product->name }}</h1>

                <div class="mt-3 flex flex-wrap items-baseline gap-3">
                    <div class="text-2xl md:text-3xl font-black"
                         :class="isSelectionAvailable ? 'text-gray-900' : 'text-rose-600'"
                         x-text="formattedCurrentPrice"></div>

                    <span x-show="!isSelectionAvailable" style="display: none;"
                          class="px-2.5 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">
                        Combinación agotada
                    </span>
                </div>
            </div>

            @if($product->short_description)
                <p class="text-sm text-gray-600 leading-relaxed">{{ $product->short_description }}</p>
            @endif

            {{-- Variaciones Flexibles Dinámicas --}}
            <template x-if="groups.length > 0">
                <div class="p-5 bg-gray-50 rounded-2xl border border-gray-200 space-y-5">
                    <template x-for="(group, gIdx) in groups" :key="gIdx">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <label class="text-xs font-bold uppercase text-gray-700">
                                    <span x-text="group.name"></span>
                                    <span x-show="!group.required" class="ml-1 text-[10px] font-semibold normal-case text-gray-400">(Opcional)</span>
                                </label>
                                <span x-show="selectedVariants[group.name]"
                                      class="text-xs font-bold text-brandDark"
                                      x-text="selectedVariants[group.name]"></span>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <template x-for="(val, vIdx) in group.values" :key="vIdx">
                                    <button type="button"
                                            @click="selectOption(group, val)"
                                            :disabled="!val.available"
                                            :class="optionButtonClass(group, val)"
                                            class="px-3.5 py-2 rounded-xl border text-xs font-bold transition flex items-center gap-2 disabled:opacity-45 disabled:cursor-not-allowed">
                                        <template x-if="val.image">
                                            <img :src="val.image" :alt="val.label" class="w-5 h-5 rounded-md object-cover border border-black/10 shrink-0">
                                        </template>
                                        <span :class="!val.available ? 'line-through' : ''" x-text="val.label"></span>
                                        <span x-show="optionPriceHint(val)"
                                              class="text-[10px] font-semibold opacity-80"
                                              x-text="optionPriceHint(val)"></span>
                                        <span x-show="!val.available" class="text-[10px] text-rose-500">(Agotado)</span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <p x-show="validationMessage" style="display: none;"
                       class="text-xs font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-2 rounded-xl"
                       x-text="validationMessage"></p>
                </div>
            </template>

            {{-- Cantidad + Agregar al Carrito --}}
            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                <div class="flex items-center border border-gray-300 rounded-xl bg-white w-36 justify-between px-4 py-2.5">
                    <button type="button" @click="if (qty > 1) qty--" class="text-lg font-bold text-gray-500 hover:text-brandDark">−</button>
                    <span x-text="qty" class="font-bold text-sm"></span>
                    <button type="button" @click="qty++" class="text-lg font-bold text-gray-500 hover:text-brandDark">+</button>
                </div>

                <button type="button"
                        @click="addToCart()"
                        :disabled="!isSelectionAvailable"
                        class="flex-1 py-4 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm flex items-center justify-center gap-2 transition shadow-lg disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fa-solid" :class="justAdded ? 'fa-check' : 'fa-cart-plus'"></i>
                    <span x-text="!isSelectionAvailable ? 'Opción no disponible' : (justAdded ? 'Agregado al Pedido' : 'Agregar al Pedido / Cotización')"></span>
                </button>
            </div>

            @if($product->datasheet_path)
                <a href="{{ asset('storage/' . $product->datasheet_path) }}" target="_blank"
                   class="inline-flex items-center gap-2 text-xs font-bold text-brandDark hover:text-brandLight">
                    <i class="fa-solid fa-file-arrow-down text-base"></i> Descargar Ficha Técnica
                </a>
            @endif

            {{-- Tabla de Especificaciones --}}
            @if(!empty($product->specifications))
                <div class="pt-4 border-t border-gray-200">
                    <h2 class="text-sm font-bold uppercase text-gray-800 mb-3">Especificaciones Técnicas</h2>
                    <dl class="divide-y divide-gray-100 border border-gray-200 rounded-2xl overflow-hidden text-xs">
                        @foreach($product->specifications as $spec)
                            <div class="grid grid-cols-3 px-4 py-2.5 bg-white even:bg-gray-50">
                                <dt class="font-bold text-gray-700">{{ $spec['label'] ?? '' }}</dt>
                                <dd class="col-span-2 text-gray-600">{{ $spec['value'] ?? '' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </div>
    </div>

    {{-- Descripción detallada --}}
    @if($product->description)
        <div class="bg-white rounded-3xl border border-gray-200 p-8 shadow-sm">
            <h2 class="text-lg font-black text-brandDark mb-4">Descripción del Producto</h2>
            <div class="prose prose-sm max-w-none text-gray-700">
                {!! $product->description !!}
            </div>
        </div>
    @endif

    {{-- Productos Relacionados --}}
    @if($related->isNotEmpty())
        <section class="space-y-5">
            <h2 class="text-xl font-black text-brandDark">Productos Relacionados</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
                @foreach($related as $rel)
                    @php
                        $relGallery = $rel->resolvedGallery();
                        $relImg     = $relGallery[0] ?? null;
                    @endphp
                    <a href="{{ url($basePrefix . '/' . $rel->slug) }}"
                       class="bg-white rounded-2xl border border-gray-200 overflow-hidden hover:shadow-md transition flex flex-col">
                        <div class="aspect-square bg-gray-100 overflow-hidden flex items-center justify-center">
                            @if($relImg)
                                <img src="{{ $relImg }}" alt="{{ $rel->name }}" class="w-full h-full object-cover">
                            @else
                                <i class="fa-solid fa-box-open text-3xl text-gray-300"></i>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="text-xs font-bold text-gray-900 line-clamp-2">{{ $rel->name }}</h3>
                            <p class="text-xs font-black text-brandDark mt-1">{{ $rel->formattedPrice() }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Modal Lightbox para ampliar imagen --}}
    <div x-show="lightboxOpen" style="display: none;"
         @click.self="lightboxOpen = false"
         class="fixed inset-0 z-[100] bg-slate-950/90 backdrop-blur-xs flex items-center justify-center p-4">
        <button type="button" @click="lightboxOpen = false"
                class="absolute top-5 right-5 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white text-xl font-bold flex items-center justify-center">
            ×
        </button>

        <button type="button" x-show="allImages.length > 1" style="display: none;"
                @click.stop="prevImage()"
                class="absolute left-4 sm:left-8 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center">
            <i class="fa-solid fa-chevron-left"></i>
        </button>

        <img :src="activeImage" alt="{{ $product->name }}"
             class="max-w-full max-h-[85vh] object-contain rounded-2xl shadow-2xl">

        <button type="button" x-show="allImages.length > 1" style="display: none;"
                @click.stop="nextImage()"
                class="absolute right-4 sm:right-8 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center">
            <i class="fa-solid fa-chevron-right"></i>
        </button>
    </div>
</div>

<script>
function catalogProductShow(config) {
    const groups       = Array.isArray(config.variantConfig?.groups) ? config.variantConfig.groups : [];
    const combinations = Array.isArray(config.variantConfig?.combinations) ? config.variantConfig.combinations : [];

    // Reunir galería base + imágenes únicas asignadas a variantes/combinaciones
    const mergedImages = [];
    const pushImg = (url) => {
        const clean = String(url || '').trim();
        if (clean && !mergedImages.includes(clean)) mergedImages.push(clean);
    };

    (Array.isArray(config.gallery) ? config.gallery : []).forEach(pushImg);
    groups.forEach(g => (g.values || []).forEach(v => pushImg(v.image)));
    combinations.forEach(c => pushImg(c.image));

    // Preseleccionar la primera opción disponible de cada grupo obligatorio
    const initialSelected = {};
    groups.forEach(g => {
        if (g.required !== false) {
            const firstAvailable = (g.values || []).find(v => v.available !== false);
            if (firstAvailable) {
                initialSelected[g.name] = firstAvailable.label;
            }
        }
    });

    return {
        id: config.id,
        name: config.name,
        baseSku: config.baseSku || '',
        basePrice: config.basePrice !== null && config.basePrice !== undefined && config.basePrice !== '' ? Number(config.basePrice) : null,
        currency: config.currency || 'MXN',
        priceRange: config.priceRange || { min: null, max: null, variable: false },
        groups,
        combinations,
        allImages: mergedImages,
        activeImage: mergedImages[0] || '',
        lightboxOpen: false,
        qty: 1,
        selectedVariants: initialSelected,
        validationMessage: '',
        justAdded: false,

        init() {
            this.syncVariantImage();
        },

        get activeImageIndex() {
            const idx = this.allImages.indexOf(this.activeImage);
            return idx >= 0 ? idx : 0;
        },

        prevImage() {
            if (this.allImages.length <= 1) return;
            const prev = (this.activeImageIndex - 1 + this.allImages.length) % this.allImages.length;
            this.activeImage = this.allImages[prev];
        },

        nextImage() {
            if (this.allImages.length <= 1) return;
            const next = (this.activeImageIndex + 1) % this.allImages.length;
            this.activeImage = this.allImages[next];
        },

        get selectedValueObjects() {
            const list = [];
            for (const g of this.groups) {
                const chosenLabel = this.selectedVariants[g.name];
                if (!chosenLabel) continue;
                const val = (g.values || []).find(v => v.label === chosenLabel);
                if (val) list.push({ group: g, value: val });
            }
            return list;
        },

        get matchedCombination() {
            if (this.combinations.length === 0) return null;
            return this.combinations.find(c => {
                const entries = Object.entries(c.match || {});
                return entries.length > 0 && entries.every(([k, v]) => this.selectedVariants[k] === v);
            }) || null;
        },

        get isSelectionAvailable() {
            const combo = this.matchedCombination;
            if (combo && combo.available === false) return false;
            return !this.selectedValueObjects.some(item => item.value.available === false);
        },

        get missingRequiredGroups() {
            return this.groups
                .filter(g => g.required !== false && !this.selectedVariants[g.name])
                .map(g => g.name);
        },

        get resolvedPrice() {
            const combo = this.matchedCombination;
            if (combo && combo.price !== null && combo.price !== undefined && combo.price !== '' && isFinite(Number(combo.price))) {
                return Math.max(0, Number(combo.price));
            }

            if (this.selectedValueObjects.some(item => item.value.price_type === 'quote')) {
                return null;
            }

            let resolved = this.basePrice;
            let deltaSum = 0;

            for (const { value } of this.selectedValueObjects) {
                if (value.price_type === 'fixed' && value.price !== null && value.price !== undefined && value.price !== '' && isFinite(Number(value.price))) {
                    resolved = Number(value.price);
                } else if (value.price_type === 'delta' && value.price !== null && value.price !== undefined && value.price !== '' && isFinite(Number(value.price))) {
                    deltaSum += Number(value.price);
                }
            }

            if (resolved === null) return null;
            return Math.max(0, Math.round((resolved + deltaSum) * 100) / 100);
        },

        get resolvedSku() {
            const combo = this.matchedCombination;
            if (combo && combo.sku) return combo.sku;

            for (let i = this.selectedValueObjects.length - 1; i >= 0; i--) {
                if (this.selectedValueObjects[i].value.sku) {
                    return this.selectedValueObjects[i].value.sku;
                }
            }

            return this.baseSku;
        },

        get formattedCurrentPrice() {
            if (!this.isSelectionAvailable) {
                return 'Agotado';
            }

            // Si aún faltan grupos obligatorios y el producto tiene rango variable, mostrar "Desde $..."
            if (this.missingRequiredGroups.length > 0 && this.priceRange.variable && this.priceRange.min !== null) {
                return 'Desde ' + this.formatMoney(this.priceRange.min);
            }

            if (this.resolvedPrice === null) {
                return 'A cotizar';
            }

            return this.formatMoney(this.resolvedPrice);
        },

        formatMoney(val) {
            return new Intl.NumberFormat('es-MX', {
                style: 'currency',
                currency: this.currency,
            }).format(val) + ' ' + this.currency;
        },

        optionPriceHint(val) {
            if (!val.available) return '';
            if (val.price_type === 'quote') return '(A cotizar)';
            if (val.price_type === 'fixed' && val.price !== null && val.price !== undefined && val.price !== '') {
                return '(' + new Intl.NumberFormat('es-MX', { style: 'currency', currency: this.currency }).format(Number(val.price)) + ')';
            }
            if (val.price_type === 'delta' && val.price !== null && val.price !== undefined && val.price !== '' && Number(val.price) !== 0) {
                const n = Number(val.price);
                const sign = n > 0 ? '+' : '-';
                return '(' + sign + new Intl.NumberFormat('es-MX', { style: 'currency', currency: this.currency }).format(Math.abs(n)) + ')';
            }
            return '';
        },

        optionButtonClass(group, val) {
            const isSelected = this.selectedVariants[group.name] === val.label;
            if (isSelected) {
                return 'bg-brandDark text-white border-brandDark shadow-sm';
            }
            return 'bg-white text-gray-700 border-gray-300 hover:border-brandLight';
        },

        selectOption(group, val) {
            if (!val.available) return;
            this.validationMessage = '';

            // Si el atributo es opcional y vuelven a hacer clic en la opción activa, se deselecciona
            if (group.required === false && this.selectedVariants[group.name] === val.label) {
                delete this.selectedVariants[group.name];
                this.selectedVariants = { ...this.selectedVariants };
                this.syncVariantImage();
                return;
            }

            this.selectedVariants = {
                ...this.selectedVariants,
                [group.name]: val.label,
            };

            this.syncVariantImage(val.image || '');
        },

        syncVariantImage(preferredImage = '') {
            const combo = this.matchedCombination;
            if (combo && combo.image) {
                this.activeImage = combo.image;
                return;
            }
            if (preferredImage) {
                this.activeImage = preferredImage;
                return;
            }
            for (let i = this.selectedValueObjects.length - 1; i >= 0; i--) {
                if (this.selectedValueObjects[i].value.image) {
                    this.activeImage = this.selectedValueObjects[i].value.image;
                    return;
                }
            }
            if (!this.activeImage && this.allImages.length > 0) {
                this.activeImage = this.allImages[0];
            }
        },

        addToCart() {
            this.validationMessage = '';

            if (this.missingRequiredGroups.length > 0) {
                this.validationMessage = 'Por favor selecciona: ' + this.missingRequiredGroups.join(', ') + '.';
                return;
            }

            if (!this.isSelectionAvailable) {
                this.validationMessage = 'Esta combinación se encuentra agotada actualmente.';
                return;
            }

            const cleanSelection = {};
            Object.entries(this.selectedVariants).forEach(([k, v]) => {
                if (v) cleanSelection[k] = v;
            });

            this.$dispatch('add-to-cart', {
                id: this.id,
                name: this.name,
                sku: this.resolvedSku,
                price: this.resolvedPrice,
                currency: this.currency,
                image: this.activeImage,
                selectedVariants: cleanSelection,
                qty: this.qty,
            });

            this.justAdded = true;
            setTimeout(() => { this.justAdded = false; }, 1600);
        }
    };
}
</script>
@endsection