@extends('admin.layouts.app')

@section('title', 'Sucursales')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Admin</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Sucursales</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Sucursales</h1>
            <p class="page-subtitle">{{ $locations->total() }} registros en total</p>
        </div>
        @can('create', \App\Models\Location::class)
            <a href="{{ route('admin.locations.create') }}" class="btn-tenant">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nueva sucursal
            </a>
        @endcan
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Nombre</th>
                    <th class="data-table-th">Dirección</th>
                    <th class="data-table-th">Teléfonos</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th">Orden</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($locations as $location)
                    @php $deleted = $location->trashed(); @endphp
                    <tr class="{{ $deleted ? 'data-table-row-deleted' : '' }}">
                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                @if($deleted)<span class="chip chip--deleted">Eliminada</span>@endif
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">{{ $location->esTranslation?->name ?? '—' }}</p>
                                        <x-admin.translation-chip :model="$location" />
                                    </div>
                                    <p class="text-xs text-slate-400 font-mono">{{ $location->slug }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="data-table-td text-slate-600">{{ $location->address }}</td>
                        <td class="data-table-td text-slate-600">{{ implode(', ', $location->phones ?? []) ?: ($location->phone ?? '—') }}</td>
                        <td class="data-table-td">@if(!$deleted) @include('admin.partials._status-badge', ['status' => $location->status]) @endif</td>
                        <td class="data-table-td text-slate-500">{{ $location->sort_order }}</td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @if($deleted)
                                    @can('restore', $location)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'restore','label'=>'Restaurar',
                                            'action'=>route('admin.locations.restore', $location->id),'variant'=>'info',
                                        ])
                                    @endcan
                                @else
                                    @if($location->isDraft() || $location->isArchived())
                                        @can('publish', $location)
                                            @include('admin.partials._row-action', [
                                                'icon'=>'publish','label'=>$location->isArchived() ? 'Reactivar' : 'Publicar',
                                                'action'=>route('admin.locations.publish', $location),'variant'=>'positive',
                                            ])
                                        @endcan
                                    @elseif($location->isPublished())
                                        @can('archive', $location)
                                            @include('admin.partials._row-action', [
                                                'icon'=>'archive','label'=>'Archivar',
                                                'action'=>route('admin.locations.archive', $location),'variant'=>'warn',
                                            ])
                                        @endcan
                                    @endif

                                    @include('admin.partials._row-action', [
                                        'icon'=>'edit','label'=>'Editar',
                                        'href'=>route('admin.locations.edit', $location),'variant'=>'info',
                                    ])

                                    @can('delete', $location)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'delete','label'=>'Eliminar',
                                            'action'=>route('admin.locations.destroy', $location),'method'=>'DELETE',
                                            'variant'=>'danger','confirm'=>'¿Eliminar esta sucursal?',
                                        ])
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="data-table-empty">No hay sucursales registradas.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if($locations->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $locations->links() }}</div>
        @endif
    </div>
</div>
@endsection
