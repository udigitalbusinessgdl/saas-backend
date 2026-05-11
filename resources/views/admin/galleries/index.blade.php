@extends('admin.layouts.app')

@section('title', 'Galerías')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Portal</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Galerías</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Galerías</h1>
            <p class="page-subtitle">{{ $galleries->total() }} registros en total</p>
        </div>
        @can('create', \App\Models\Gallery::class)
            <a href="{{ route('admin.galleries.create') }}" class="btn-tenant">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nueva galería
            </a>
        @endcan
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Nombre</th>
                    <th class="data-table-th">Slug</th>
                    <th class="data-table-th">Orden</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($galleries as $gallery)
                    @php $deleted = $gallery->trashed(); @endphp
                    <tr class="{{ $deleted ? 'data-table-row-deleted' : '' }}">
                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                @if($deleted)<span class="chip chip--deleted">Eliminada</span>@endif
                                <span class="font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">
                                    {{ $gallery->esTranslation?->name ?? '—' }}
                                </span>
                                <x-admin.translation-chip :model="$gallery" />
                            </div>
                        </td>
                        <td class="data-table-td text-xs text-slate-500 font-mono">{{ $gallery->slug }}</td>
                        <td class="data-table-td text-slate-500">{{ $gallery->sort_order }}</td>
                        <td class="data-table-td">
                            @if(!$deleted) @include('admin.partials._status-badge', ['status' => $gallery->status]) @endif
                        </td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @if($deleted)
                                    @can('restore', $gallery)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'restore','label'=>'Restaurar',
                                            'action'=>route('admin.galleries.restore', $gallery->id),'variant'=>'info',
                                        ])
                                    @endcan
                                @else
                                    @if($gallery->isDraft() || $gallery->isArchived())
                                        @can('publish', $gallery)
                                            @include('admin.partials._row-action', [
                                                'icon'=>'publish','label'=>$gallery->isArchived() ? 'Reactivar' : 'Publicar',
                                                'action'=>route('admin.galleries.publish', $gallery),'variant'=>'positive',
                                            ])
                                        @endcan
                                    @elseif($gallery->isPublished())
                                        @can('archive', $gallery)
                                            @include('admin.partials._row-action', [
                                                'icon'=>'archive','label'=>'Archivar',
                                                'action'=>route('admin.galleries.archive', $gallery),'variant'=>'warn',
                                            ])
                                        @endcan
                                    @endif

                                    @include('admin.partials._row-action', [
                                        'icon'=>'view','label'=>'Ver',
                                        'href'=>route('admin.galleries.show', $gallery),
                                    ])

                                    @can('update', $gallery)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'edit','label'=>'Editar',
                                            'href'=>route('admin.galleries.edit', $gallery),'variant'=>'info',
                                        ])
                                    @endcan

                                    @can('delete', $gallery)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'delete','label'=>'Eliminar',
                                            'action'=>route('admin.galleries.destroy', $gallery),'method'=>'DELETE',
                                            'variant'=>'danger','confirm'=>'¿Eliminar esta galería?',
                                        ])
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="data-table-empty">No hay galerías registradas.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if($galleries->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $galleries->links() }}</div>
        @endif
    </div>
</div>
@endsection
