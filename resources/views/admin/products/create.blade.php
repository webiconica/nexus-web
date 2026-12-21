<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-2xl text-brandDark uppercase tracking-widest leading-tight">
                Nuevo Producto
            </h2>
            <a href="{{ route('admin.products.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> Volver
            </a>
        </div>
    </x-slot>

    @include('admin.products.form')
</x-app-layout>