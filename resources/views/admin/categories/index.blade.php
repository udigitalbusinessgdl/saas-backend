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
            <h1 class="page-title">Categorías</h1>
            <p class="page-subtitle">{{ $categories->total() }} registros en total</p>
        </div>
        @can('create', \App\Models\ProductCategory::class)
            <a href="{{ route('admin.categories.create') }}" class="btn-tenant">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nueva categoría
            </a>
        @endcan
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Nombre</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th">Orden</th>
                    <th class="data-table-th">Productos</th>
                    <th class="data-table-th">Creada</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    @php $deleted = $category->trashed(); @endphp
                    <tr class="{{ $deleted ? 'data-table-row-deleted' : '' }}">

                        {{-- Nombre --}}
                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                @if($deleted)
                                    <span class="chip chip--deleted">Eliminada</span>
                                @endif
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">
                                            {{ $category->esTranslation?->name ?? '—' }}
                                        </p>
                                        <x-admin.translation-chip :model="$category" />
                                    </div>
                                    <p class="text-xs text-slate-400 font-mono">{{ $category->slug }}</p>
                                </div>
                            </div>
                        </td>

                        {{-- Estado --}}
                        <td class="data-table-td">
                            @if(!$deleted)
                                @include('admin.partials._status-badge', ['status' => $category->status])
                            @endif
                        </td>

                        {{-- Orden --}}
                        <td class="data-table-td text-slate-500">{{ $category->sort_order }}</td>

                        {{-- Productos --}}
                        <td class="data-table-td text-slate-500">{{ $category->products_count }}</td>

                        {{-- Fecha --}}
                        <td class="data-table-td text-slate-400 text-xs">
                            {{ $category->created_at->format('d/m/Y') }}
                        </td>

                        {{-- Acciones --}}
                        <td class="data-table-td">
                            <div class="row-actions">
                                @if($deleted)
                                    @can('restore', $category)
                                        @include('admin.partials._row-action', [
                                            'icon'    => 'restore',
                                            'label'   => 'Restaurar',
                                            'action'  => route('admin.categories.restore', $category->id),
                                            'variant' => 'info',
                                        ])
                                    @endcan
                                @else
                                    {{-- Publicar / Reactivar --}}
                                    @if($category->isDraft() || $category->isArchived())
                                        @can('publish', $category)
                                            @include('admin.partials._row-action', [
                                                'icon'    => 'publish',
                                                'label'   => $category->isArchived() ? 'Reactivar' : 'Publicar',
                                                'action'  => route('admin.categories.publish', $category),
                                                'variant' => 'positive',
                                            ])
                                        @endcan
                                    @elseif($category->isPublished())
                                        @can('archive', $category)
                                            @include('admin.partials._row-action', [
                                                'icon'    => 'archive',
                                                'label'   => 'Archivar',
                                                'action'  => route('admin.categories.archive', $category),
                                                'variant' => 'warn',
                                            ])
                                        @endcan
                                    @endif

                                    {{-- Editar --}}
                                    @include('admin.partials._row-action', [
                                        'icon'    => 'edit',
                                        'label'   => 'Editar',
                                        'href'    => route('admin.categories.edit', $category),
                                        'variant' => 'info',
                                    ])

                                    {{-- Eliminar --}}
                                    @can('delete', $category)
                                        @include('admin.partials._row-action', [
                                            'icon'    => 'delete',
                                            'label'   => 'Eliminar',
                                            'action'  => route('admin.categories.destroy', $category),
                                            'method'  => 'DELETE',
                                            'variant' => 'danger',
                                            'confirm' => '¿Eliminar esta categoría?',
                                        ])
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="data-table-empty">
                            No hay categorías registradas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($categories->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $categories->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
