<div x-data="productFormManager({
        name: @js(old('name', $product->name ?? '')),
        sku: @js(old('sku', $product->sku ?? '')),
        price: @js(old('price', $product->price ?? '')),
        shortDescription: @js(old('short_description', $product->short_description ?? '')),
        description: @js(old('description', $product->description ?? '')),
        metaTitle: @js(old('meta_title', $product->meta_title ?? '')),
        metaDescription: @js(old('meta_description', $product->meta_description ?? '')),
        specs: @js(old('specifications') ? json_decode(old('specifications'), true) : ($product->specifications ?? [])),
        variants: @js(old('variants') ? json_decode(old('variants'), true) : ($product->variants ?? [])),
        gallery: @js(old('gallery') ? json_decode(old('gallery'), true) : ($product->gallery ?? [])),
    })" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}"
          enctype="multipart/form-data"
          class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @csrf
        @if($product) @method('PUT') @endif

        <!-- Columna Principal -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Asistente IA para Ficha Técnica -->
            <div class="bg-gradient-to-br from-indigo-50 to-purple-50 p-6 rounded-2xl border border-indigo-200 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-black text-indigo-950 flex items-center gap-2">
                            <i class="fa-solid fa-wand-magic-sparkles text-indigo-600"></i>
                            Extraer Ficha Técnica y Datos con IA
                        </h3>
                        <p class="text-xs text-indigo-800/80 mt-0.5">
                            Escribe características en texto libre y/o sube una ficha técnica (PDF o imagen). Gemini completará nombre, resumen, especificaciones, variantes y SEO descontando de tu saldo IA.
                        </p>
                    </div>
                </div>

                <textarea x-model="aiNotes" rows="3"
                          placeholder="Ej: Taladro percutor inalámbrico 20V, batería 4.0Ah, incluye 2 baterías y maletín. Disponible en 110V y 220V. Precio sugerido $2,499 MXN..."
                          class="w-full px-4 py-3 rounded-xl border border-indigo-200 bg-white text-sm"></textarea>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex-1">
                        <label class="block text-[11px] font-bold uppercase text-indigo-900 mb-1">
                            Ficha técnica opcional (PDF, JPG, PNG, WEBP — máx. 8 MB)
                        </label>
                        <input type="file" name="datasheet_file" x-ref="datasheetInput" accept=".pdf,image/*"
                               class="text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-white file:text-indigo-700 hover:file:bg-indigo-100">
                        @if($product?->datasheet_path)
                            <a href="{{ asset('storage/' . $product->datasheet_path) }}" target="_blank" class="block text-[11px] text-emerald-700 font-bold mt-1 hover:underline">
                                <i class="fa-solid fa-file-pdf mr-1"></i> Ver ficha técnica actual
                            </a>
                        @endif
                    </div>

                    <button type="button" @click="extractWithAi()" :disabled="isExtracting"
                            class="px-5 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold flex items-center gap-2 transition shadow-sm disabled:opacity-50 whitespace-nowrap">
                        <i class="fa-solid" :class="isExtracting ? 'fa-spinner fa-spin' : 'fa-wand-magic-sparkles'"></i>
                        <span x-text="isExtracting ? 'Analizando ficha...' : 'Extraer con IA'"></span>
                    </button>
                </div>

                <template x-if="aiError">
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 flex items-center justify-between gap-3">
                        <span x-text="aiError"></span>
                        <a x-show="walletUrl" :href="walletUrl" class="underline font-bold whitespace-nowrap">Recargar saldo IA →</a>
                    </div>
                </template>
            </div>

            <!-- Datos Principales -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre del Producto *</label>
                        <input type="text" name="name" x-model="name" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">SKU</label>
                        <input type="text" name="sku" x-model="sku" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Slug URL (opcional)</label>
                        <input type="text" name="slug" value="{{ old('slug', $product->slug ?? '') }}" placeholder="Se genera automáticamente"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Precio (vacío = A cotizar)</label>
                        <input type="number" step="0.01" min="0" name="price" x-model="price" placeholder="Ej. 1499.00"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Resumen corto</label>
                    <textarea name="short_description" x-model="shortDescription" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Descripción detallada (HTML permitido)</label>
                    <textarea name="description" x-model="description" rows="6" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono"></textarea>
                </div>
            </div>

            <!-- Especificaciones y Variantes -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold uppercase text-slate-700">Tabla de Especificaciones</span>
                        <button type="button" @click="specs.push({label: '', value: ''})" class="text-xs font-bold text-indigo-600 hover:underline">+ Añadir fila</button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(sp, idx) in specs" :key="idx">
                            <div class="flex gap-2">
                                <input type="text" x-model="sp.label" placeholder="Característica" class="w-1/3 px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold">
                                <input type="text" x-model="sp.value" placeholder="Valor" class="flex-1 px-3 py-2 rounded-lg border border-slate-300 text-xs">
                                <button type="button" @click="specs.splice(idx, 1)" class="text-rose-500 px-2 font-bold">✕</button>
                            </div>
                        </template>
                    </div>
                    <input type="hidden" name="specifications" :value="JSON.stringify(specs)">
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold uppercase text-slate-700">Variantes / Opciones (solo si aplica)</span>
                        <button type="button" @click="variants.push({name: '', options: []})" class="text-xs font-bold text-indigo-600 hover:underline">+ Añadir variante</button>
                    </div>
                    <p x-show="variants.length === 0" class="text-xs text-slate-400 italic">Sin variantes configuradas.</p>
                    <div class="space-y-2">
                        <template x-for="(v, vIdx) in variants" :key="vIdx">
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="text" x-model="v.name" placeholder="Ej. Talla o Color" class="sm:w-1/3 px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold">
                                <input type="text" :value="(v.options || []).join(', ')"
                                       @input="v.options = $event.target.value.split(',').map(i => i.trim()).filter(Boolean)"
                                       placeholder="Opciones separadas por coma" class="flex-1 px-3 py-2 rounded-lg border border-slate-300 text-xs">
                                <button type="button" @click="variants.splice(vIdx, 1)" class="text-rose-500 px-2 font-bold">✕</button>
                            </div>
                        </template>
                    </div>
                    <input type="hidden" name="variants" :value="JSON.stringify(variants)">
                </div>
            </div>
        </div>

        <!-- Columna Lateral -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Categoría</label>
                    <select name="category_id" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <option value="">— Sin categoría —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id ?? '') == $cat->id)>
                                {{ $cat->name }}
                            </option>
                            @foreach($cat->children as $sub)
                                <option value="{{ $sub->id }}" @selected(old('category_id', $product->category_id ?? '') == $sub->id)>
                                    &nbsp;&nbsp;↳ {{ $sub->name }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Moneda</label>
                    <select name="currency" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <option value="MXN" @selected(old('currency', $product->currency ?? 'MXN') === 'MXN')>MXN (Pesos Mexicanos)</option>
                        <option value="USD" @selected(old('currency', $product->currency ?? 'MXN') === 'USD')>USD (Dólares)</option>
                    </select>
                </div>

                <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true)) class="rounded text-brandLight">
                    Visible en el catálogo público
                </label>

                <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured ?? false)) class="rounded text-brandLight">
                    Marcar como destacado
                </label>
            </div>

            <!-- Galería desde Biblioteca de Medios -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase text-slate-600">Galería de Imágenes</span>
                    <button type="button" @click="openMediaPicker()" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-brandLight transition">
                        <i class="fa-solid fa-images mr-1"></i> Biblioteca
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <template x-for="(imgUrl, gIdx) in gallery" :key="imgUrl">
                        <div class="relative group aspect-square rounded-xl overflow-hidden border border-slate-200">
                            <img :src="imgUrl" class="w-full h-full object-cover">
                            <span x-show="gIdx === 0" class="absolute top-1 left-1 bg-brandDark text-white text-[9px] font-bold px-1.5 py-0.5 rounded">Portada</span>
                            <button type="button" @click="gallery.splice(gIdx, 1)"
                                    class="absolute top-1 right-1 bg-rose-600 text-white w-5 h-5 rounded-full text-[10px] opacity-0 group-hover:opacity-100 transition">✕</button>
                        </div>
                    </template>
                </div>

                <input type="hidden" name="image" :value="gallery[0] || ''">
                <input type="hidden" name="gallery" :value="JSON.stringify(gallery)">
            </div>

            <!-- SEO -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <span class="text-xs font-bold uppercase text-slate-600 block">SEO</span>
                <input type="text" name="meta_title" x-model="metaTitle" placeholder="Meta título (máx. 60 caracteres)"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                <textarea name="meta_description" x-model="metaDescription" rows="2" placeholder="Meta descripción (máx. 155 caracteres)"
                          class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs"></textarea>

                <button type="submit" class="w-full py-3 mt-2 rounded-xl bg-brandDark hover:bg-brandLight text-white font-bold text-sm transition shadow-md">
                    {{ $product ? 'Guardar Cambios' : 'Crear Producto' }}
                </button>
            </div>
        </div>
    </form>

    <!-- Modal Biblioteca de Medios -->
    <div x-show="mediaModalOpen" style="display: none;" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.away="mediaModalOpen = false" class="bg-white rounded-2xl max-w-4xl w-full max-h-[80vh] flex flex-col overflow-hidden">
            <div class="p-4 border-b flex items-center justify-between">
                <h3 class="font-bold text-sm text-slate-800">Seleccionar imágenes de tu Biblioteca</h3>
                <button type="button" @click="mediaModalOpen = false" class="px-4 py-1.5 rounded-xl bg-brandDark text-white text-xs font-bold">
                    Listo (<span x-text="gallery.length"></span>)
                </button>
            </div>
            <div class="p-4 overflow-y-auto grid grid-cols-3 sm:grid-cols-5 gap-3 flex-1">
                <template x-for="item in mediaLibrary" :key="item.url">
                    <div @click="toggleGalleryImage(item.url)"
                         :class="gallery.includes(item.url) ? 'ring-4 ring-indigo-600 border-indigo-600' : 'border-slate-200'"
                         class="cursor-pointer rounded-xl overflow-hidden border aspect-square relative">
                        <img :src="item.url" class="w-full h-full object-cover">
                        <div x-show="gallery.includes(item.url)" class="absolute top-1.5 right-1.5 bg-indigo-600 text-white w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold">✓</div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
function productFormManager(init) {
    return {
        name: init.name,
        sku: init.sku,
        price: init.price,
        shortDescription: init.shortDescription,
        description: init.description,
        metaTitle: init.metaTitle,
        metaDescription: init.metaDescription,
        specs: Array.isArray(init.specs) ? init.specs : [],
        variants: Array.isArray(init.variants) ? init.variants : [],
        gallery: Array.isArray(init.gallery) ? init.gallery : [],
        aiNotes: '',
        aiError: '',
        walletUrl: '',
        isExtracting: false,
        mediaModalOpen: false,
        mediaLibrary: [],

        async extractWithAi() {
            const file = this.$refs.datasheetInput?.files?.[0] || null;
            if (!this.aiNotes.trim() && !file) {
                this.aiError = 'Escribe algunas características del producto o selecciona una ficha técnica (PDF/imagen).';
                return;
            }

            this.isExtracting = true;
            this.aiError = '';
            this.walletUrl = '';

            const formData = new FormData();
            if (this.aiNotes.trim()) formData.append('notes', this.aiNotes.trim());
            if (file) formData.append('datasheet', file);

            try {
                const res = await fetch("{{ route('admin.products.ai.extract') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: formData
                });

                const json = await res.json();

                if (!res.ok || json.status !== 'success') {
                    this.aiError = json.message || 'No se pudo procesar la ficha técnica.';
                    if (json.wallet_empty && json.wallet_url) {
                        this.walletUrl = json.wallet_url;
                    }
                    return;
                }

                const d = json.data || {};
                if (d.name) this.name = d.name;
                if (d.sku) this.sku = d.sku;
                if (d.suggested_price !== null && d.suggested_price !== undefined) this.price = d.suggested_price;
                if (d.short_description) this.shortDescription = d.short_description;
                if (d.description) this.description = d.description;
                if (d.meta_title) this.metaTitle = d.meta_title;
                if (d.meta_description) this.metaDescription = d.meta_description;
                if (Array.isArray(d.specifications)) this.specs = d.specifications;
                if (Array.isArray(d.variants)) this.variants = d.variants;
            } catch (e) {
                this.aiError = 'Error de conexión al analizar con IA.';
            } finally {
                this.isExtracting = false;
            }
        },

        async openMediaPicker() {
            this.mediaModalOpen = true;
            if (this.mediaLibrary.length === 0) {
                const res = await fetch("{{ route('admin.media.api') }}");
                const items = await res.json();
                this.mediaLibrary = items.filter(i => i.is_image);
            }
        },

        toggleGalleryImage(url) {
            const idx = this.gallery.indexOf(url);
            if (idx > -1) this.gallery.splice(idx, 1);
            else this.gallery.push(url);
        }
    };
}
</script>