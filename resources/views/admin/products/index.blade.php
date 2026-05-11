@extends('admin.layouts.app')

@section('title', 'Productos')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Admin</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Productos</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    {{-- Cabecera --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="page-title">Productos</h1>
            <p class="page-subtitle">{{ $products->total() }} registros en total</p>
        </div>
        <div class="flex items-center gap-3">
            {{-- Filtro por tipo: solo se muestra si el tenant tiene >1 tipo asignado. --}}
            @if($tenantTypes->count() > 1)
                <form method="GET" action="{{ route('admin.products.index') }}" class="inline-flex">
                    <select name="type" onchange="this.form.submit()"
                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700
                                   shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="">Todos los tipos</option>
                        @foreach($tenantTypes as $pt)
                            <option value="{{ $pt->slug }}" @selected($typeFilter === $pt->slug)>
                                {{ $pt->label }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            @can('create', \App\Models\Product::class)
                <a href="{{ route('admin.products.create') }}" class="btn-tenant">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Nuevo producto
                </a>
            @endcan
        </div>
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Nombre</th>
                    <th class="data-table-th">Categoría</th>
                    <th class="data-table-th">Precio</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th">Creado</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    @php $deleted = $product->trashed(); @endphp
                    <tr class="{{ $deleted ? 'data-table-row-deleted' : '' }}">

                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                @if($deleted)
                                    <span class="chip chip--deleted">Eliminado</span>
                                @endif
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">
                                            {{ $product->esTranslation?->name ?? '—' }}
                                        </p>
                                        <x-admin.translation-chip :model="$product" />
                                    </div>
                                    <p class="text-xs text-slate-400 font-mono">{{ $product->slug }}</p>
                                </div>
                            </div>
                        </td>

                        <td class="data-table-td text-slate-600">
                            {{ $product->category?->esTranslation?->name ?? '—' }}
                        </td>

                        <td class="data-table-td text-slate-700 font-medium">
                            @if($product->price !== null)
                                ${{ number_format($product->price, 2) }}
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>

                        <td class="data-table-td">
                            @if(!$deleted)
                                @include('admin.partials._status-badge', ['status' => $product->status])
                            @endif
                        </td>

                        <td class="data-table-td text-slate-400 text-xs">
                            {{ $product->created_at->format('d/m/Y') }}
                        </td>

                        <td class="data-table-td">
                            <div class="row-actions">
                                @if($deleted)
                                    @can('restore', $product)
                                        @include('admin.partials._row-action', [
                                            'icon'    => 'restore',
                                            'label'   => 'Restaurar',
                                            'action'  => route('admin.products.restore', $product->id),
                                            'variant' => 'info',
                                        ])
                                    @endcan
                                @else
                                    @if($product->isDraft() || $product->isArchived())
                                        @can('publish', $product)
                                            @include('admin.partials._row-action', [
                                                'icon'    => 'publish',
                                                'label'   => $product->isArchived() ? 'Reactivar' : 'Publicar',
                                                'action'  => route('admin.products.publish', $product),
                                                'variant' => 'positive',
                                            ])
                                        @endcan
                                    @elseif($product->isPublished())
                                        @can('archive', $product)
                                            @include('admin.partials._row-action', [
                                                'icon'    => 'archive',
                                                'label'   => 'Archivar',
                                                'action'  => route('admin.products.archive', $product),
                                                'variant' => 'warn',
                                            ])
                                        @endcan
                                    @endif

                                    @include('admin.partials._row-action', [
                                        'icon'    => 'edit',
                                        'label'   => 'Editar',
                                        'href'    => route('admin.products.edit', $product),
                                        'variant' => 'info',
                                    ])

                                    @can('delete', $product)
                                        @include('admin.partials._row-action', [
                                            'icon'    => 'delete',
                                            'label'   => 'Eliminar',
                                            'action'  => route('admin.products.destroy', $product),
                                            'method'  => 'DELETE',
                                            'variant' => 'danger',
                                            'confirm' => '¿Eliminar este producto?',
                                        ])
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="data-table-empty">No hay productos registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($products->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $products->links() }}</div>
        @endif
    </div>

</div>
@endsection
