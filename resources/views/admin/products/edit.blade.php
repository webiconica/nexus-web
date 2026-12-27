<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-2xl text-brandDark uppercase tracking-widest leading-tight">
                Editar Producto: {{ $product->name }}
            </h2>
            <div class="flex items-center gap-2">
                @php
                    $activeTenant = \App\Services\TenantContext::current();
                    $catalogUrl = ($activeTenant && !$activeTenant->custom_domain)
                        ? url('/s/' . $activeTenant->slug . '/catalogo/' . $product->slug)
                        : url('/catalogo/' . $product->slug);
                @endphp
                <a href="{{ $catalogUrl }}" target="_blank" class="px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-xl transition">
                    <i class="fa-solid fa-eye mr-1"></i> Ver en catálogo
                </a>
                <a href="{{ route('admin.products.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Volver
                </a>
            </div>
        </div>
    </x-slot>

    @include('admin.products.form')
</x-app-layout>