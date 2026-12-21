<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Administrar Blog') }}
            </h2>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.post-categories.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                    <i class="fa-solid fa-folder-tree mr-1"></i> Categorías
                </a>
                <a href="{{ route('admin.posts.create') }}" class="bg-brandDark hover:bg-brandLight text-white font-bold py-2 px-4 rounded-xl transition shadow-md text-xs">
                    + Nuevo Artículo
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $currentTenant = \App\Services\TenantContext::current();
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl relative">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white overflow-x-auto shadow-sm sm:rounded-3xl border border-gray-100 p-6">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 tracking-wider">
                            <th class="py-4 px-6 font-bold">Título</th>
                            <th class="py-4 px-6 font-bold">Categoría</th>
                            <th class="py-4 px-6 font-bold">Estado</th>
                            <th class="py-4 px-6 font-bold">Fecha</th>
                            <th class="py-4 px-6 font-bold text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($posts as $post)
                            @php
                                if ($currentTenant && !empty($currentTenant->custom_domain)) {
                                    $postUrl = 'https://' . $currentTenant->custom_domain . '/blog/' . $post->slug;
                                } elseif ($currentTenant && $currentTenant->id !== 1) {
                                    $postUrl = route('tenant.preview.blog.show', [$currentTenant->slug, $post->slug]);
                                } else {
                                    $postUrl = route('blog.show', $post->slug);
                                }
                            @endphp
                            <tr class="border-b border-gray-50 hover:bg-gray-50 transition">
                                <td class="py-4 px-6 font-medium text-gray-900">
                                    <div class="flex items-center gap-2">
                                        <span>{{ $post->title }}</span>
                                        @if($post->ai_generated)
                                            <span class="bg-purple-100 text-purple-700 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full">IA</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    @if($post->category)
                                        <span class="bg-slate-100 text-slate-700 text-xs font-semibold px-2.5 py-1 rounded-full">
                                            {{ $post->category->name }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">Sin categoría</span>
                                    @endif
                                </td>
                                <td class="py-4 px-6">
                                    @if($post->is_published)
                                        <span class="bg-green-100 text-green-800 text-xs font-semibold px-2.5 py-0.5 rounded-full">Publicado</span>
                                    @elseif($post->published_at && $post->published_at->isFuture())
                                        <span class="bg-amber-100 text-amber-800 text-xs font-semibold px-2.5 py-0.5 rounded-full">Programado</span>
                                    @else
                                        <span class="bg-gray-100 text-gray-800 text-xs font-semibold px-2.5 py-0.5 rounded-full">Borrador</span>
                                    @endif
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-500 whitespace-nowrap">
                                    {{ $post->published_at ? $post->published_at->format('d M Y, H:i') : '-' }}
                                </td>
                                <td class="py-4 px-6 text-right space-x-3 whitespace-nowrap">
                                    @if($post->is_published)
                                        <a href="{{ $postUrl }}" target="_blank" class="text-blue-500 hover:text-blue-700 font-semibold text-sm" title="Ver artículo público">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Ver
                                        </a>
                                    @endif

                                    <a href="{{ route('admin.posts.edit', $post) }}" class="text-brandLight hover:text-brandDark font-semibold text-sm">Editar</a>

                                    <form action="{{ route('admin.posts.destroy', $post) }}" method="POST" class="inline-block" onsubmit="return confirm('¿Seguro que deseas eliminar este artículo?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 font-semibold text-sm">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-gray-500">Aún no hay artículos creados. ¡Anímate a escribir el primero!</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">
                    {{ $posts->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>