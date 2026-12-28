@php
    $initialSpecs = old('specifications') !== null
        ? (json_decode(old('specifications'), true) ?: [])
        : ($product?->specifications ?? []);

    $initialVariants = old('variants') !== null
        ? (json_decode(old('variants'), true) ?: [])
        : ($product ? $product->normalizedVariants() : ['version' => 2, 'groups' => [], 'combinations' => []]);

    $initialGallery = old('gallery') !== null
        ? (json_decode(old('gallery'), true) ?: [])
        : ($product ? $product->resolvedGallery() : []);

    $initialImage = old('image', $product->image ?? ($initialGallery[0] ?? ''));
@endphp

<div x-data="productFormManager({
        name: @js(old('name', $product->name ?? '')),
        sku: @js(old('sku', $product->sku ?? '')),
        price: @js(old('price', $product->price ?? '')),
        currency: @js(old('currency', $product->currency ?? 'MXN')),
        shortDescription: @js(old('short_description', $product->short_description ?? '')),
        description: @js(old('description', $product->description ?? '')),
        metaTitle: @js(old('meta_title', $product->meta_title ?? '')),
        metaDescription: @js(old('meta_description', $product->meta_description ?? '')),
        specs: @js($initialSpecs),
        variants: @js($initialVariants),
        coverImage: @js($initialImage),
        gallery: @js($initialGallery),
    })"
    @keydown.escape.window="if (mediaModalOpen) mediaModalOpen = false"
    class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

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

        {{-- Columna Principal --}}
        <div class="lg:col-span-8 space-y-6">
            {{-- Asistente IA para Ficha Técnica --}}
            <div class="bg-gradient-to-br from-indigo-50 to-purple-50 p-6 rounded-2xl border border-indigo-200 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-black text-indigo-950 flex items-center gap-2">
                            <i class="fa-solid fa-wand-magic-sparkles text-indigo-600"></i>
                            Extraer Ficha Técnica y Datos con IA
                        </h3>
                        <p class="text-xs text-indigo-800/80 mt-0.5">
                            Escribe características en texto libre (incluyendo precios por tamaño o color si aplica) y/o sube una ficha técnica (PDF o imagen). Gemini completará datos, especificaciones, variaciones con precio y SEO.
                        </p>
                    </div>
                </div>

                <textarea x-model="aiNotes" rows="3"
                          placeholder="Ej: Camisa lino premium. Tallas: Chica $450, Mediana $450, Grande $490. Colores: Blanco, Arena y Azul Marino (+$40 acabado especial)..."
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
                        <a x-show="walletUrl" style="display: none;" :href="walletUrl" class="underline font-bold whitespace-nowrap">Recargar saldo IA →</a>
                    </div>
                </template>
            </div>

            {{-- Datos Principales --}}
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre del Producto *</label>
                        <input type="text" name="name" x-model="name" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">SKU Base</label>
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
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Precio Base (vacío = A cotizar)</label>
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

            {{-- Especificaciones Técnicas --}}
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase text-slate-700">Tabla de Especificaciones</span>
                    <button type="button" @click="specs.push({label: '', value: ''})" class="text-xs font-bold text-indigo-600 hover:underline">
                        + Añadir fila
                    </button>
                </div>
                <p x-show="specs.length === 0" class="text-xs text-slate-400 italic">Sin especificaciones técnicas.</p>
                <div class="space-y-2">
                    <template x-for="(sp, idx) in specs" :key="idx">
                        <div class="flex gap-2">
                            <input type="text" x-model="sp.label" placeholder="Característica (ej. Material)" class="w-1/3 px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold">
                            <input type="text" x-model="sp.value" placeholder="Valor (ej. Acero inoxidable 304)" class="flex-1 px-3 py-2 rounded-lg border border-slate-300 text-xs">
                            <button type="button" @click="specs.splice(idx, 1)" class="text-rose-500 hover:text-rose-700 px-2 font-bold">✕</button>
                        </div>
                    </template>
                </div>
                <input type="hidden" name="specifications" :value="JSON.stringify(specs)">
            </div>

            {{-- Variaciones Flexibles (Grupos + Precios por opción + Matriz opcional de Combinaciones) --}}
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-xs font-black uppercase text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-sliders text-indigo-600"></i>
                            Variaciones y Reglas de Precio Flexibles
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Crea atributos (Tamaño, Color, Capacidad, Acabado...). En cada opción decide si mantiene el precio base, fija un precio exacto, suma/resta un extra o se cotiza aparte. Si el precio cambia por el cruce exacto de dos atributos, usa la matriz de combinaciones abajo.
                        </p>
                    </div>
                    <button type="button" @click="addVariantGroup()"
                            class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition shadow-xs whitespace-nowrap">
                        <i class="fa-solid fa-plus mr-1"></i> Agregar atributo
                    </button>
                </div>

                <div x-show="variantGroups.length === 0" class="rounded-xl border border-dashed border-slate-300 p-5 text-center text-xs text-slate-400">
                    Este producto no tiene variaciones. Haz clic en <strong>+ Agregar atributo</strong> si varía por tamaño, color, material o presentación.
                </div>

                {{-- Listado de Grupos de Atributos --}}
                <div class="space-y-4">
                    <template x-for="(group, gIdx) in variantGroups" :key="gIdx">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            {{-- Cabecera del grupo --}}
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="flex-1 min-w-[180px]">
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nombre del atributo</label>
                                    <input type="text" x-model="group.name" placeholder="Ej. Tamaño, Color, Material, Capacidad"
                                           class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-bold">
                                </div>

                                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 pt-4">
                                    <input type="checkbox" x-model="group.required" class="rounded text-indigo-600">
                                    Obligatorio elegir
                                </label>

                                <button type="button" @click="removeVariantGroup(gIdx)"
                                        class="mt-4 px-2.5 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>

                            {{-- Alta rápida separada por comas --}}
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="text" x-model="group._quickAdd"
                                       @keydown.enter.prevent="bulkAddValues(gIdx)"
                                       placeholder="Alta rápida: escribe opciones separadas por coma (ej. Chico, Mediano, Grande) y pulsa Enter"
                                       class="flex-1 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs">
                                <button type="button" @click="bulkAddValues(gIdx)"
                                        class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-[11px] font-bold whitespace-nowrap">
                                    + Agregar opciones
                                </button>
                            </div>

                            {{-- Filas de opciones --}}
                            <div class="space-y-2">
                                <template x-for="(val, vIdx) in group.values" :key="vIdx">
                                    <div class="bg-white rounded-xl border border-slate-200 p-3 grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                                        {{-- Opción --}}
                                        <div class="md:col-span-3">
                                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-0.5">Opción</label>
                                            <input type="text" x-model="val.label" placeholder="Ej. Grande / Rojo"
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">
                                        </div>

                                        {{-- Regla de precio --}}
                                        <div class="md:col-span-3">
                                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-0.5">Regla de precio</label>
                                            <select x-model="val.price_type"
                                                    class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                                                <option value="none">Igual al base</option>
                                                <option value="fixed">Precio fijo ($)</option>
                                                <option value="delta">Sumar / Restar (+/- $)</option>
                                                <option value="quote">A cotizar</option>
                                            </select>
                                        </div>

                                        {{-- Monto --}}
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-0.5"
                                                   x-text="val.price_type === 'delta' ? 'Ajuste (+/-)' : 'Precio'"></label>
                                            <input type="number" step="0.01"
                                                   x-model="val.price"
                                                   :disabled="val.price_type === 'none' || val.price_type === 'quote'"
                                                   :placeholder="val.price_type === 'delta' ? '+80 o -50' : (val.price_type === 'fixed' ? '450.00' : '—')"
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs disabled:bg-slate-100 disabled:text-slate-400">
                                        </div>

                                        {{-- SKU opcional --}}
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-0.5">SKU (opc.)</label>
                                            <input type="text" x-model="val.sku" placeholder="Opcional"
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                                        </div>

                                        {{-- Foto + Disponible + Eliminar --}}
                                        <div class="md:col-span-2 flex items-center justify-end gap-1.5 pt-3 md:pt-4">
                                            <button type="button"
                                                    @click.stop="openMediaPicker({ type: 'variant', groupIdx: gIdx, valIdx: vIdx })"
                                                    :title="val.image ? 'Cambiar foto de esta opción' : 'Vincular foto de la Biblioteca'"
                                                    class="relative w-8 h-8 rounded-lg border flex items-center justify-center overflow-hidden transition"
                                                    :class="val.image ? 'border-indigo-500 ring-2 ring-indigo-100' : 'border-slate-300 bg-slate-50 text-slate-500 hover:bg-slate-100'">
                                                <template x-if="val.image">
                                                    <img :src="val.image" class="w-full h-full object-cover">
                                                </template>
                                                <template x-if="!val.image">
                                                    <i class="fa-solid fa-camera text-[11px]"></i>
                                                </template>
                                            </button>

                                            <button type="button" x-show="val.image" style="display: none;"
                                                    @click="val.image = ''" title="Quitar foto"
                                                    class="text-[10px] text-slate-400 hover:text-rose-600 px-1">
                                                <i class="fa-solid fa-link-slash"></i>
                                            </button>

                                            <button type="button"
                                                    @click="val.available = !val.available"
                                                    :title="val.available ? 'Disponible (clic para marcar agotada)' : 'Agotada (clic para activar)'"
                                                    class="w-8 h-8 rounded-lg border text-xs font-bold transition"
                                                    :class="val.available ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-700'">
                                                <i class="fa-solid" :class="val.available ? 'fa-check' : 'fa-ban'"></i>
                                            </button>

                                            <button type="button" @click="group.values.splice(vIdx, 1)"
                                                    title="Eliminar opción"
                                                    class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold">
                                                ✕
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <button type="button" @click="addVariantValue(gIdx)"
                                    class="text-xs font-bold text-indigo-600 hover:underline">
                                + Añadir opción manual
                            </button>
                        </div>
                    </template>
                </div>

                {{-- Matriz Opcional de Combinaciones Exactas (solo si hay 2 o más atributos) --}}
                <div x-show="variantGroups.length >= 2" style="display: none;"
                     class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h4 class="text-xs font-black uppercase text-indigo-950">
                                Excepciones por Combinación Exacta (Opcional)
                            </h4>
                            <p class="text-[11px] text-indigo-900/75">
                                Úsalo solo si el cruce exacto de 2 o más atributos tiene un precio especial distinto a la suma (ej. <em>Grande + Dorado = $820</em>) o está agotado. Deja el precio vacío para usar el cálculo automático.
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="generateCombinations()"
                                    class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                                <i class="fa-solid fa-table-cells mr-1"></i> Generar combinaciones
                            </button>
                            <button type="button" x-show="variantCombinations.length > 0" style="display: none;"
                                    @click="variantCombinations = []"
                                    class="px-3 py-1.5 rounded-lg bg-white border border-rose-200 text-rose-600 text-xs font-bold">
                                Limpiar
                            </button>
                        </div>
                    </div>

                    <p x-show="comboWarning" style="display: none;" class="text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-3 py-2 rounded-lg" x-text="comboWarning"></p>

                    <div x-show="variantCombinations.length > 0" style="display: none;" class="overflow-x-auto bg-white rounded-xl border border-indigo-100">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-[10px] uppercase text-slate-500 font-bold">
                                <tr>
                                    <th class="px-3 py-2 text-left">Combinación</th>
                                    <th class="px-3 py-2 text-left w-32">Precio exacto</th>
                                    <th class="px-3 py-2 text-left w-32">SKU (opc.)</th>
                                    <th class="px-3 py-2 text-center w-20">Foto</th>
                                    <th class="px-3 py-2 text-center w-24">Estado</th>
                                    <th class="px-3 py-2 text-right w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(combo, cIdx) in variantCombinations" :key="cIdx">
                                    <tr>
                                        <td class="px-3 py-2 font-bold text-slate-800" x-text="formatComboLabel(combo.match)"></td>
                                        <td class="px-3 py-2">
                                            <input type="number" step="0.01" min="0" x-model="combo.price" placeholder="Automático"
                                                   class="w-full px-2 py-1 rounded-lg border border-slate-300 text-xs">
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="text" x-model="combo.sku" placeholder="Opcional"
                                                   class="w-full px-2 py-1 rounded-lg border border-slate-300 text-xs">
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <button type="button"
                                                    @click.stop="openMediaPicker({ type: 'combination', comboIdx: cIdx })"
                                                    class="inline-flex items-center justify-center w-7 h-7 rounded-lg border overflow-hidden"
                                                    :class="combo.image ? 'border-indigo-500' : 'border-slate-300 text-slate-400 hover:bg-slate-50'">
                                                <template x-if="combo.image">
                                                    <img :src="combo.image" class="w-full h-full object-cover">
                                                </template>
                                                <template x-if="!combo.image">
                                                    <i class="fa-solid fa-camera text-[10px]"></i>
                                                </template>
                                            </button>
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <button type="button" @click="combo.available = !combo.available"
                                                    class="px-2 py-1 rounded-full text-[10px] font-bold"
                                                    :class="combo.available ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                                    x-text="combo.available ? 'Disponible' : 'Agotado'">
                                            </button>
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <button type="button" @click="variantCombinations.splice(cIdx, 1)" class="text-rose-500 font-bold">✕</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Vista previa del precio en vivo --}}
                <div x-show="variantGroups.length > 0" style="display: none;"
                     class="rounded-xl bg-slate-900 text-white p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-300">
                            <i class="fa-solid fa-calculator mr-1"></i> Simulador de precio en vivo
                        </span>
                        <span class="text-sm font-black"
                              :class="simulatedResult.available ? 'text-emerald-400' : 'text-rose-400'"
                              x-text="simulatedResult.label"></span>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <template x-for="(group, gIdx) in variantGroups" :key="'sim-' + gIdx">
                            <div class="min-w-[140px]">
                                <label class="block text-[10px] uppercase text-slate-400 mb-1" x-text="group.name || 'Atributo'"></label>
                                <select x-model="simSelection[group.name]"
                                        class="w-full px-2.5 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-xs text-white">
                                    <option value="">— Elegir —</option>
                                    <template x-for="(val, vIdx) in group.values" :key="'simv-' + vIdx">
                                        <option :value="val.label" x-text="val.label + (val.available ? '' : ' (Agotado)')"></option>
                                    </template>
                                </select>
                            </div>
                        </template>
                    </div>
                </div>

                <input type="hidden" name="variants" :value="serializedVariants">
            </div>
        </div>

        {{-- Columna Lateral --}}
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
                                      ↳ {{ $sub->name }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Moneda</label>
                    <select name="currency" x-model="currency" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <option value="MXN">MXN (Pesos Mexicanos)</option>
                        <option value="USD">USD (Dólares)</option>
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

            {{-- Imagen Principal y Galería desde Biblioteca de Medios --}}
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-bold uppercase text-slate-600 block">Imagen y Galería</span>
                        <span class="text-[11px] text-slate-400" x-text="gallery.length + ' foto(s) · la primera es la portada'"></span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label :class="mediaUploading ? 'opacity-60 pointer-events-none' : 'cursor-pointer'"
                               class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition whitespace-nowrap inline-flex items-center gap-1">
                            <i class="fa-solid" :class="mediaUploading ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-up'"></i>
                            <span x-text="mediaUploading ? 'Subiendo...' : 'Subir'"></span>
                            <input type="file" multiple accept="image/*" class="hidden"
                                   @change="uploadMediaFiles($event, true)">
                        </label>
                        <button type="button" @click.stop="openMediaPicker({ type: 'gallery' })"
                                class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-brandLight transition whitespace-nowrap">
                            <i class="fa-solid fa-images mr-1"></i> Biblioteca
                        </button>
                    </div>
                </div>

                <div x-show="!mediaModalOpen && mediaError" style="display: none;"
                     class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-semibold"
                     x-text="mediaError"></div>

                {{-- Vista previa destacada de Portada --}}
                <div class="aspect-video rounded-xl border border-slate-200 bg-slate-50 overflow-hidden flex items-center justify-center relative">
                    <template x-if="coverImage">
                        <img :src="coverImage" alt="Portada del producto" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!coverImage">
                        <div class="text-center text-slate-400 text-xs px-4">
                            <i class="fa-regular fa-image text-2xl mb-1 block"></i>
                            Sube imágenes, elige de tu Biblioteca o pega una URL abajo
                        </div>
                    </template>
                    <span x-show="coverImage" style="display: none;"
                          class="absolute top-2 left-2 bg-brandDark/90 text-white text-[10px] font-bold px-2 py-0.5 rounded-md">
                        Portada Principal
                    </span>
                </div>

                {{-- Miniaturas de la galería con reordenar y elegir portada --}}
                <div x-show="gallery.length > 0" style="display: none;" class="grid grid-cols-3 gap-2">
                    <template x-for="(imgUrl, gIdx) in gallery" :key="gIdx + '-' + imgUrl">
                        <div class="relative group aspect-square rounded-xl overflow-hidden border-2 transition"
                             :class="imgUrl === coverImage ? 'border-brandDark ring-2 ring-brandLight/30' : 'border-slate-200'">
                            <img :src="imgUrl" class="w-full h-full object-cover">

                            <span x-show="imgUrl === coverImage" style="display: none;"
                                  class="absolute top-1 left-1 bg-brandDark text-white text-[9px] font-bold px-1.5 py-0.5 rounded">
                                Portada
                            </span>

                            <div class="absolute inset-x-0 bottom-0 bg-slate-950/75 p-1 flex items-center justify-between gap-1 opacity-0 group-hover:opacity-100 transition">
                                <button type="button" @click="moveGalleryImage(gIdx, -1)" :disabled="gIdx === 0"
                                        title="Mover izquierda" class="text-white text-[10px] px-1 disabled:opacity-30">←</button>
                                <button type="button" @click="setCoverImage(imgUrl)"
                                        title="Usar como portada" class="text-amber-300 text-[10px] px-1">
                                    <i class="fa-solid fa-star"></i>
                                </button>
                                <button type="button" @click="moveGalleryImage(gIdx, 1)" :disabled="gIdx === gallery.length - 1"
                                        title="Mover derecha" class="text-white text-[10px] px-1 disabled:opacity-30">→</button>
                            </div>

                            <button type="button" @click="removeGalleryImage(gIdx)" title="Quitar de la galería"
                                    class="absolute top-1 right-1 bg-rose-600 text-white w-5 h-5 rounded-full text-[10px] font-bold flex items-center justify-center shadow">
                                ✕
                            </button>
                        </div>
                    </template>
                </div>

                {{-- Respaldo rápido por URL manual --}}
                <div class="flex gap-1.5 pt-1">
                    <input type="url" x-model="manualImageUrl" @keydown.enter.prevent="addManualImage()"
                           placeholder="O pega URL directa de imagen..."
                           class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                    <button type="button" @click="addManualImage()"
                            class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                        Añadir
                    </button>
                </div>

                <input type="hidden" name="image" :value="coverImage || ''">
                <input type="hidden" name="gallery" :value="JSON.stringify(gallery)">
            </div>

            {{-- SEO y Guardar --}}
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

    {{-- Modal Biblioteca de Medios (Multi-selección para Galería o Selección única para Variantes) --}}
    <div x-show="mediaModalOpen" style="display: none;"
         @click.self="mediaModalOpen = false"
         class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.stop class="bg-white rounded-2xl max-w-4xl w-full max-h-[85vh] flex flex-col overflow-hidden shadow-2xl">
            <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-sm text-slate-800"
                        x-text="mediaTarget.type === 'gallery' ? 'Seleccionar imágenes para la Galería' : 'Elegir foto para esta variante'"></h3>
                    <p class="text-[11px] text-slate-400"
                       x-text="mediaTarget.type === 'gallery' ? 'Haz clic para marcar o desmarcar varias imágenes, o sube nuevas aquí mismo.' : 'Haz clic en una imagen o sube una nueva para asignarla al instante.'"></p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <input type="text" x-model="mediaSearch" placeholder="Buscar archivo..."
                           class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs w-40 sm:w-44">

                    <label @click.stop
                           :class="mediaUploading ? 'opacity-60 pointer-events-none' : 'cursor-pointer'"
                           class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold inline-flex items-center gap-1.5 transition whitespace-nowrap">
                        <i class="fa-solid" :class="mediaUploading ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-up'"></i>
                        <span x-text="mediaUploading ? 'Subiendo...' : 'Subir imagen'"></span>
                        <input type="file"
                               :multiple="mediaTarget.type === 'gallery'"
                               accept="image/*"
                               class="hidden"
                               @change="uploadMediaFiles($event, false)">
                    </label>

                    <button type="button" @click="loadMediaLibrary(true)" title="Recargar biblioteca"
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                        <i class="fa-solid fa-rotate" :class="mediaLoading ? 'fa-spin' : ''"></i>
                    </button>

                    <button type="button" @click="mediaModalOpen = false"
                            class="px-4 py-1.5 rounded-xl bg-brandDark text-white text-xs font-bold">
                        Listo <span x-show="mediaTarget.type === 'gallery'">(<span x-text="gallery.length"></span>)</span>
                    </button>
                </div>
            </div>

            <div class="p-4 overflow-y-auto flex-1">
                <div x-show="mediaLoading" style="display: none;" class="py-12 text-center text-slate-400 text-sm">
                    <i class="fa-solid fa-spinner fa-spin mr-2"></i> Cargando tu Biblioteca de Medios...
                </div>

                <div x-show="!mediaLoading && mediaError" style="display: none;"
                     class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold" x-text="mediaError"></div>

                <div x-show="!mediaLoading && !mediaError && filteredMedia.length === 0" style="display: none;"
                     class="py-12 text-center text-slate-400 text-sm">
                    No se encontraron imágenes en tu Biblioteca de Medios. Usa el botón <strong>Subir imagen</strong> arriba para agregar tus primeras fotos.
                </div>

                <div x-show="!mediaLoading && filteredMedia.length > 0" style="display: none;"
                     class="grid grid-cols-3 sm:grid-cols-5 gap-3">
                    <template x-for="item in filteredMedia" :key="item.url">
                        <div @click="handleMediaSelection(item.url)"
                             :class="isMediaSelected(item.url) ? 'ring-4 ring-indigo-600 border-indigo-600' : 'border-slate-200 hover:border-indigo-400'"
                             class="cursor-pointer rounded-xl overflow-hidden border aspect-square relative group bg-slate-50">
                            <img :src="item.url" :alt="item.name || ''" class="w-full h-full object-cover">
                            <div x-show="isMediaSelected(item.url)" style="display: none;"
                                 class="absolute top-1.5 right-1.5 bg-indigo-600 text-white w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold shadow">
                                ✓
                            </div>
                            <div x-show="item.name"
                                 class="absolute inset-x-0 bottom-0 bg-slate-950/65 text-white text-[10px] px-1.5 py-0.5 truncate"
                                 x-text="item.name"></div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function productFormManager(init) {
    function normalizeIncomingVariants(raw) {
        if (!raw || typeof raw !== 'object') {
            return { groups: [], combinations: [] };
        }

        // Nuevo formato v2
        if (Array.isArray(raw.groups) || Array.isArray(raw.combinations)) {
            const groups = (Array.isArray(raw.groups) ? raw.groups : []).map(g => ({
                name: String(g.name || ''),
                required: g.required !== undefined ? Boolean(g.required) : true,
                _quickAdd: '',
                values: (Array.isArray(g.values) ? g.values : []).map(v => ({
                    label: String(v.label || ''),
                    price_type: ['none', 'fixed', 'delta', 'quote'].includes(v.price_type) ? v.price_type : 'none',
                    price: v.price !== null && v.price !== undefined && v.price !== '' ? v.price : '',
                    sku: String(v.sku || ''),
                    image: String(v.image || ''),
                    available: v.available !== undefined ? Boolean(v.available) : true,
                })),
            }));

            const combinations = (Array.isArray(raw.combinations) ? raw.combinations : []).map(c => ({
                match: (c.match && typeof c.match === 'object') ? { ...c.match } : {},
                price: c.price !== null && c.price !== undefined && c.price !== '' ? c.price : '',
                sku: String(c.sku || ''),
                image: String(c.image || ''),
                available: c.available !== undefined ? Boolean(c.available) : true,
            }));

            return { groups, combinations };
        }

        // Formato anterior [{ name, options }]
        if (Array.isArray(raw)) {
            const groups = raw
                .filter(item => item && item.name)
                .map(item => ({
                    name: String(item.name || ''),
                    required: true,
                    _quickAdd: '',
                    values: (Array.isArray(item.options) ? item.options : []).map(opt => ({
                        label: String(opt),
                        price_type: 'none',
                        price: '',
                        sku: '',
                        image: '',
                        available: true,
                    })),
                }));
            return { groups, combinations: [] };
        }

        return { groups: [], combinations: [] };
    }

    const parsedVariants = normalizeIncomingVariants(init.variants);
    const initialGallery = Array.isArray(init.gallery)
        ? [...new Set(init.gallery.map(u => String(u || '').trim()).filter(Boolean))]
        : [];
    let initialCover = String(init.coverImage || '').trim();
    if (initialCover && !initialGallery.includes(initialCover)) {
        initialGallery.unshift(initialCover);
    } else if (!initialCover && initialGallery.length > 0) {
        initialCover = initialGallery[0];
    }

    return {
        name: init.name || '',
        sku: init.sku || '',
        price: init.price ?? '',
        currency: init.currency || 'MXN',
        shortDescription: init.shortDescription || '',
        description: init.description || '',
        metaTitle: init.metaTitle || '',
        metaDescription: init.metaDescription || '',
        specs: Array.isArray(init.specs) ? init.specs : [],
        variantGroups: parsedVariants.groups,
        variantCombinations: parsedVariants.combinations,
        simSelection: {},
        comboWarning: '',

        coverImage: initialCover,
        gallery: initialGallery,
        manualImageUrl: '',

        aiNotes: '',
        aiError: '',
        walletUrl: '',
        isExtracting: false,

        mediaModalOpen: false,
        mediaLoading: false,
        mediaUploading: false,
        mediaError: '',
        mediaSearch: '',
        mediaLibrary: [],
        mediaTarget: { type: 'gallery' },

        get filteredMedia() {
            const q = this.mediaSearch.trim().toLowerCase();
            if (!q) return this.mediaLibrary;
            return this.mediaLibrary.filter(item =>
                String(item.name || '').toLowerCase().includes(q) ||
                String(item.url || '').toLowerCase().includes(q)
            );
        },

        get serializedVariants() {
            const cleanGroups = this.variantGroups
                .map(g => ({
                    name: String(g.name || '').trim(),
                    required: Boolean(g.required),
                    values: (g.values || [])
                        .map(v => ({
                            label: String(v.label || '').trim(),
                            price_type: ['none', 'fixed', 'delta', 'quote'].includes(v.price_type) ? v.price_type : 'none',
                            price: (v.price_type === 'fixed' || v.price_type === 'delta') && v.price !== '' && v.price !== null
                                ? Number(v.price)
                                : null,
                            sku: String(v.sku || '').trim(),
                            image: String(v.image || '').trim(),
                            available: Boolean(v.available),
                        }))
                        .filter(v => v.label !== ''),
                }))
                .filter(g => g.name !== '' && g.values.length > 0);

            if (cleanGroups.length === 0) {
                return JSON.stringify([]);
            }

            const cleanCombos = this.variantCombinations.map(c => ({
                match: c.match || {},
                price: c.price !== '' && c.price !== null ? Number(c.price) : null,
                sku: String(c.sku || '').trim(),
                image: String(c.image || '').trim(),
                available: Boolean(c.available),
            }));

            return JSON.stringify({
                version: 2,
                groups: cleanGroups,
                combinations: cleanCombos,
            });
        },

        get simulatedResult() {
            const base = this.price !== '' && this.price !== null && isFinite(Number(this.price))
                ? Number(this.price)
                : null;

            const activeGroups = this.variantGroups.filter(g => String(g.name || '').trim() !== '');
            const selectedLabels = {};
            const selectedObjs = [];

            for (const g of activeGroups) {
                const chosen = this.simSelection[g.name];
                if (chosen) {
                    selectedLabels[g.name] = chosen;
                    const found = (g.values || []).find(v => v.label === chosen);
                    if (found) selectedObjs.push(found);
                }
            }

            // 1. Revisar combinación exacta
            const matchedCombo = this.variantCombinations.find(c => {
                const entries = Object.entries(c.match || {});
                return entries.length > 0 && entries.every(([k, v]) => selectedLabels[k] === v);
            });

            if (matchedCombo) {
                if (!matchedCombo.available) {
                    return { available: false, label: 'Combinación agotada' };
                }
                if (matchedCombo.price !== '' && matchedCombo.price !== null && isFinite(Number(matchedCombo.price))) {
                    return { available: true, label: this.formatMoney(Number(matchedCombo.price)) + ' (Combinación exacta)' };
                }
            }

            // 2. Revisar opciones individuales
            if (selectedObjs.some(o => !o.available)) {
                return { available: false, label: 'Opción agotada' };
            }
            if (selectedObjs.some(o => o.price_type === 'quote')) {
                return { available: true, label: 'A cotizar' };
            }

            let resolved = base;
            let delta = 0;

            for (const obj of selectedObjs) {
                if (obj.price_type === 'fixed' && obj.price !== '' && obj.price !== null && isFinite(Number(obj.price))) {
                    resolved = Number(obj.price);
                } else if (obj.price_type === 'delta' && obj.price !== '' && obj.price !== null && isFinite(Number(obj.price))) {
                    delta += Number(obj.price);
                }
            }

            if (resolved === null) {
                return { available: true, label: 'A cotizar' };
            }

            const finalVal = Math.max(0, resolved + delta);
            return { available: true, label: this.formatMoney(finalVal) };
        },

        formatMoney(val) {
            return new Intl.NumberFormat('es-MX', {
                style: 'currency',
                currency: this.currency || 'MXN',
            }).format(val) + ' ' + (this.currency || 'MXN');
        },

        // --- Variaciones ---
        addVariantGroup() {
            this.variantGroups.push({
                name: '',
                required: true,
                _quickAdd: '',
                values: [
                    { label: '', price_type: 'none', price: '', sku: '', image: '', available: true }
                ],
            });
        },

        removeVariantGroup(gIdx) {
            const removedName = this.variantGroups[gIdx]?.name;
            this.variantGroups.splice(gIdx, 1);
            if (removedName) {
                delete this.simSelection[removedName];
                this.variantCombinations = this.variantCombinations.filter(c => !(c.match && removedName in c.match));
            }
        },

        addVariantValue(gIdx) {
            this.variantGroups[gIdx].values.push({
                label: '',
                price_type: 'none',
                price: '',
                sku: '',
                image: '',
                available: true,
            });
        },

        bulkAddValues(gIdx) {
            const group = this.variantGroups[gIdx];
            const raw = String(group._quickAdd || '').trim();
            if (!raw) return;

            const parts = raw.split(',').map(s => s.trim()).filter(Boolean);
            const existing = new Set((group.values || []).map(v => String(v.label || '').trim().toLowerCase()));

            if (group.values.length === 1 && !String(group.values[0].label || '').trim()) {
                group.values = [];
            }

            for (const label of parts) {
                if (!existing.has(label.toLowerCase())) {
                    group.values.push({
                        label,
                        price_type: 'none',
                        price: '',
                        sku: '',
                        image: '',
                        available: true,
                    });
                    existing.add(label.toLowerCase());
                }
            }
            group._quickAdd = '';
        },

        generateCombinations() {
            this.comboWarning = '';
            const validGroups = this.variantGroups
                .map(g => ({
                    name: String(g.name || '').trim(),
                    values: (g.values || []).map(v => String(v.label || '').trim()).filter(Boolean),
                }))
                .filter(g => g.name !== '' && g.values.length > 0);

            if (validGroups.length < 2) {
                this.comboWarning = 'Necesitas al menos 2 atributos con nombre y opciones para generar combinaciones.';
                return;
            }

            const total = validGroups.reduce((acc, g) => acc * g.values.length, 1);
            if (total > 120) {
                this.comboWarning = `Se generarían ${total} combinaciones (máximo 120 en la tabla para mantener el editor ágil). Reduce opciones o usa precios por atributo individual.`;
                return;
            }

            const existingMap = new Map();
            for (const c of this.variantCombinations) {
                existingMap.set(this.comboKey(c.match), c);
            }

            let combos = [{}];
            for (const g of validGroups) {
                const next = [];
                for (const partial of combos) {
                    for (const label of g.values) {
                        next.push({ ...partial, [g.name]: label });
                    }
                }
                combos = next;
            }

            this.variantCombinations = combos.map(match => {
                const prev = existingMap.get(this.comboKey(match));
                return prev ? { ...prev, match } : { match, price: '', sku: '', image: '', available: true };
            });
        },

        comboKey(match) {
            return Object.keys(match || {}).sort().map(k => `${k}=${match[k]}`).join('|');
        },

        formatComboLabel(match) {
            return Object.entries(match || {}).map(([k, v]) => `${k}: ${v}`).join(' · ');
        },

        // --- Galería y Biblioteca de Medios ---
        async openMediaPicker(target = { type: 'gallery' }) {
            this.mediaTarget = target;
            this.mediaModalOpen = true;
            if (this.mediaLibrary.length === 0) {
                await this.loadMediaLibrary(false);
            }
        },

        async loadMediaLibrary(force = false) {
            if (!force && this.mediaLibrary.length > 0) return;
            this.mediaLoading = true;
            this.mediaError = '';

            try {
                const res = await fetch("{{ route('admin.media.api') }}", {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) {
                    throw new Error(`No se pudo cargar la biblioteca (HTTP ${res.status}).`);
                }
                const payload = await res.json();
                const rawList = Array.isArray(payload)
                    ? payload
                    : (Array.isArray(payload?.data) ? payload.data : (Array.isArray(payload?.items) ? payload.items : []));

                const imgRegex = /\.(jpe?g|png|webp|gif|avif|svg)(\?.*)?$/i;
                this.mediaLibrary = rawList
                    .map(item => ({
                        url: String(item.url || item.path || '').trim(),
                        name: String(item.name || item.filename || '').trim(),
                        is_image: item.is_image !== undefined
                            ? Boolean(item.is_image)
                            : (String(item.mime_type || '').startsWith('image/') || imgRegex.test(String(item.url || item.path || ''))),
                    }))
                    .filter(item => item.url !== '' && item.is_image);
            } catch (e) {
                this.mediaError = e?.message || 'Error al conectar con la Biblioteca de Medios.';
            } finally {
                this.mediaLoading = false;
            }
        },

        async uploadMediaFiles(event, directToGallery = false) {
            const files = event.target.files;
            if (!files || !files.length || this.mediaUploading) return;

            this.mediaUploading = true;
            this.mediaError = '';

            if (this.mediaLibrary.length === 0) {
                await this.loadMediaLibrary(false);
            }
            const previousUrls = new Set(this.mediaLibrary.map(item => item.url));

            const formData = new FormData();
            for (let i = 0; i < files.length; i++) {
                formData.append('files[]', files[i]);
            }

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch("{{ route('admin.media.store') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                let uploadPayload = null;
                try {
                    uploadPayload = await res.json();
                } catch (_) {}

                if (!res.ok) {
                    const msg = uploadPayload?.message
                        || (uploadPayload?.errors ? Object.values(uploadPayload.errors).flat().join(' ') : '')
                        || `No se pudo subir la imagen (HTTP ${res.status}).`;
                    throw new Error(msg);
                }

                await this.loadMediaLibrary(true);

                let newUrls = [];
                if (Array.isArray(uploadPayload?.files)) {
                    newUrls = uploadPayload.files.map(f => String(f.url || f).trim()).filter(Boolean);
                } else if (uploadPayload?.url) {
                    newUrls = [String(uploadPayload.url).trim()];
                }

                if (newUrls.length === 0) {
                    newUrls = this.mediaLibrary
                        .map(item => item.url)
                        .filter(url => !previousUrls.has(url));
                }

                if (newUrls.length > 0) {
                    if (directToGallery || this.mediaTarget.type === 'gallery') {
                        for (const url of newUrls) {
                            if (!this.gallery.includes(url)) {
                                this.gallery.push(url);
                            }
                            if (!this.coverImage) {
                                this.coverImage = url;
                            }
                        }
                    } else {
                        this.handleMediaSelection(newUrls[0]);
                    }
                }
            } catch (e) {
                this.mediaError = e?.message || 'Ocurrió un error al subir la imagen.';
            } finally {
                this.mediaUploading = false;
                event.target.value = '';
            }
        },

        isMediaSelected(url) {
            if (this.mediaTarget.type === 'gallery') {
                return this.gallery.includes(url);
            }
            if (this.mediaTarget.type === 'variant') {
                return this.variantGroups[this.mediaTarget.groupIdx]?.values?.[this.mediaTarget.valIdx]?.image === url;
            }
            if (this.mediaTarget.type === 'combination') {
                return this.variantCombinations[this.mediaTarget.comboIdx]?.image === url;
            }
            return false;
        },

        handleMediaSelection(url) {
            if (this.mediaTarget.type === 'gallery') {
                const idx = this.gallery.indexOf(url);
                if (idx > -1) {
                    this.removeGalleryImage(idx);
                } else {
                    this.gallery.push(url);
                    if (!this.coverImage) {
                        this.coverImage = url;
                    }
                }
                return;
            }

            if (this.mediaTarget.type === 'variant') {
                const targetVal = this.variantGroups[this.mediaTarget.groupIdx]?.values?.[this.mediaTarget.valIdx];
                if (targetVal) {
                    targetVal.image = url;
                }
                this.mediaModalOpen = false;
                return;
            }

            if (this.mediaTarget.type === 'combination') {
                const targetCombo = this.variantCombinations[this.mediaTarget.comboIdx];
                if (targetCombo) {
                    targetCombo.image = url;
                }
                this.mediaModalOpen = false;
            }
        },

        setCoverImage(url) {
            this.coverImage = url;
            const idx = this.gallery.indexOf(url);
            if (idx > 0) {
                this.gallery.splice(idx, 1);
                this.gallery.unshift(url);
            } else if (idx === -1) {
                this.gallery.unshift(url);
            }
        },

        moveGalleryImage(idx, dir) {
            const target = idx + dir;
            if (target < 0 || target >= this.gallery.length) return;
            const [item] = this.gallery.splice(idx, 1);
            this.gallery.splice(target, 0, item);
            this.coverImage = this.gallery[0] || '';
        },

        removeGalleryImage(idx) {
            const [removed] = this.gallery.splice(idx, 1);
            if (removed === this.coverImage) {
                this.coverImage = this.gallery[0] || '';
            }
        },

        addManualImage() {
            const url = this.manualImageUrl.trim();
            if (!url) return;
            if (!this.gallery.includes(url)) {
                this.gallery.push(url);
            }
            if (!this.coverImage) {
                this.coverImage = url;
            }
            this.manualImageUrl = '';
        },

        // --- Extracción con IA ---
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

                if (Array.isArray(d.variant_groups) && d.variant_groups.length > 0) {
                    const normalized = normalizeIncomingVariants({ groups: d.variant_groups, combinations: [] });
                    this.variantGroups = normalized.groups;
                    this.variantCombinations = [];
                } else if (Array.isArray(d.variants) && d.variants.length > 0) {
                    const normalized = normalizeIncomingVariants(d.variants);
                    this.variantGroups = normalized.groups;
                    this.variantCombinations = [];
                }
            } catch (e) {
                this.aiError = 'Error de conexión al analizar con IA.';
            } finally {
                this.isExtracting = false;
            }
        }
    };
}
</script>