@extends('admin.layouts.app')

@section('title', 'Categorías')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Admin</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Categorías</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    {{-- Cabecera --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Categorías</h1>
            <p class="text-sm text-slate-500 mt-0.5">{{ $categories->total() }} registros en total</p>
        </div>
        @can('create', \App\Models\ProductCategory::class)
            <a href="{{ route('admin.categories.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm
                      font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nueva categoría
            </a>
        @endcan
    </div>

    {{-- Tabla --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Nombre</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Estado</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Orden</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Productos</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Creada</th>
                    <th class="relative px-5 py-3.5"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($categories as $category)
                    @php $deleted = $category->trashed(); @endphp
                    <tr class="{{ $deleted ? 'bg-slate-50/60 opacity-60' : 'hover:bg-slate-50/50' }} transition-colors">

                        {{-- Nombre --}}
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-2">
                                @if($deleted)
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                                                 bg-red-100 text-red-700 ring-1 ring-red-200">Eliminada</span>
                                @endif
                                <div>
                                    <p class="text-sm font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">
                                        {{ $category->esTranslation?->name ?? '—' }}
                                    </p>
                                    <p class="text-xs text-slate-400 font-mono">{{ $category->slug }}</p>
                                </div>
                            </div>
                        </td>

                        {{-- Estado --}}
                        <td class="px-5 py-4">
                            @if(!$deleted)
                                @include('admin.partials._status-badge', ['status' => $category->status])
                            @endif
                        </td>

                        {{-- Orden --}}
                        <td class="px-5 py-4 text-sm text-slate-600">{{ $category->sort_order }}</td>

                        {{-- Productos --}}
                        <td class="px-5 py-4 text-sm text-slate-600">{{ $category->products_count }}</td>

                        {{-- Fecha --}}
                        <td class="px-5 py-4 text-sm text-slate-400">
                            {{ $category->created_at->format('d/m/Y') }}
                        </td>

                        {{-- Acciones --}}
                        <td class="px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if($deleted)
                                    @can('restore', $category)
                                        <form method="POST"
                                              action="{{ route('admin.categories.restore', $category->id) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="text-xs font-medium text-indigo-600 hover:text-indigo-800 transition-colors">
                                                Restaurar
                                            </button>
                                        </form>
                                    @endcan
                                @else
                                    {{-- Publicar / Archivar --}}
                                    @if($category->isDraft())
                                        @can('publish', $category)
                                            <form method="POST"
                                                  action="{{ route('admin.categories.publish', $category) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="text-xs font-medium text-green-600 hover:text-green-800 transition-colors">
                                                    Publicar
                                                </button>
                                            </form>
                                        @endcan
                                    @elseif($category->isPublished())
                                        @can('archive', $category)
                                            <form method="POST"
                                                  action="{{ route('admin.categories.archive', $category) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="text-xs font-medium text-amber-600 hover:text-amber-800 transition-colors">
                                                    Archivar
                                                </button>
                                            </form>
                                        @endcan
                                    @endif

                                    {{-- Editar --}}
                                    <a href="{{ route('admin.categories.edit', $category) }}"
                                       class="text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors">
                                        Editar
                                    </a>

                                    {{-- Eliminar --}}
                                    @can('delete', $category)
                                        <form method="POST"
                                              action="{{ route('admin.categories.destroy', $category) }}"
                                              onsubmit="return confirm('¿Eliminar esta categoría?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="text-xs font-medium text-red-500 hover:text-red-700 transition-colors">
                                                Eliminar
                                            </button>
                                        </form>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-400">
                            No hay categorías registradas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($categories->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $categories->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
