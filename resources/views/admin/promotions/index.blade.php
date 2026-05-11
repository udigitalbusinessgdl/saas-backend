@extends('admin.layouts.app')

@section('title', 'Promociones')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Admin</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Promociones</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Promociones</h1>
            <p class="page-subtitle">{{ $promotions->total() }} registros en total</p>
        </div>
        @can('create', \App\Models\Promotion::class)
            <a href="{{ route('admin.promotions.create') }}" class="btn-tenant">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nueva promoción
            </a>
        @endcan
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Título</th>
                    <th class="data-table-th">Prioridad</th>
                    <th class="data-table-th">Vigencia</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th">Tipo</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($promotions as $promotion)
                    @php $deleted = $promotion->trashed(); @endphp
                    <tr class="{{ $deleted ? 'data-table-row-deleted' : '' }}">

                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                @if($deleted)
                                    <span class="chip chip--deleted">Eliminado</span>
                                @endif
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">
                                            {{ $promotion->esTranslation?->title ?? '—' }}
                                        </p>
                                        <x-admin.translation-chip :model="$promotion" />
                                    </div>
                                    <p class="text-xs text-slate-400 font-mono">{{ $promotion->slug }}</p>
                                </div>
                            </div>
                        </td>

                        <td class="data-table-td">
                            @php
                                $p = $promotion->priority;
                                $pChip = match(true) {
                                    $p >= 100 => 'chip chip--danger',
                                    $p >= 50  => 'chip chip--warn',
                                    $p >= 10  => 'chip chip--info',
                                    default   => 'chip chip--neutral',
                                };
                            @endphp
                            <span class="{{ $pChip }}">{{ $p }}</span>
                        </td>

                        <td class="data-table-td text-xs text-slate-500">
                            @if($promotion->start_at || $promotion->end_at)
                                <div class="space-y-0.5">
                                    @if($promotion->start_at)
                                        <p>Desde: {{ $promotion->start_at->format('d/m/Y') }}</p>
                                    @endif
                                    @if($promotion->end_at)
                                        @php $expired = $promotion->end_at->isPast(); @endphp
                                        <p class="{{ $expired ? 'text-red-500' : '' }}">
                                            Hasta: {{ $promotion->end_at->format('d/m/Y') }}
                                            @if($expired) (expirada) @endif
                                        </p>
                                    @endif
                                </div>
                            @else
                                <span class="text-slate-400">Sin restricción</span>
                            @endif
                        </td>

                        <td class="data-table-td">
                            @if(!$deleted)
                                @include('admin.partials._status-badge', ['status' => $promotion->status])
                            @endif
                        </td>

                        <td class="data-table-td text-slate-500">
                            {{ $promotion->kind ?? '—' }}
                        </td>

                        <td class="data-table-td">
                            <div class="row-actions">
                                @if($deleted)
                                    @can('restore', $promotion)
                                        @include('admin.partials._row-action', [
                                            'icon'    => 'restore',
                                            'label'   => 'Restaurar',
                                            'action'  => route('admin.promotions.restore', $promotion->id),
                                            'variant' => 'info',
                                        ])
                                    @endcan
                                @else
                                    @if($promotion->isDraft() || $promotion->isArchived())
                                        @can('publish', $promotion)
                                            @include('admin.partials._row-action', [
                                                'icon'    => 'publish',
                                                'label'   => $promotion->isArchived() ? 'Reactivar' : 'Publicar',
                                                'action'  => route('admin.promotions.publish', $promotion),
                                                'variant' => 'positive',
                                            ])
                                        @endcan
                                    @elseif($promotion->isPublished())
                                        @can('archive', $promotion)
                                            @include('admin.partials._row-action', [
                                                'icon'    => 'archive',
                                                'label'   => 'Archivar',
                                                'action'  => route('admin.promotions.archive', $promotion),
                                                'variant' => 'warn',
                                            ])
                                        @endcan
                                    @endif

                                    @include('admin.partials._row-action', [
                                        'icon'    => 'view',
                                        'label'   => 'Ver',
                                        'href'    => route('admin.promotions.show', $promotion),
                                    ])

                                    @include('admin.partials._row-action', [
                                        'icon'    => 'edit',
                                        'label'   => 'Editar',
                                        'href'    => route('admin.promotions.edit', $promotion),
                                        'variant' => 'info',
                                    ])

                                    @can('delete', $promotion)
                                        @include('admin.partials._row-action', [
                                            'icon'    => 'delete',
                                            'label'   => 'Eliminar',
                                            'action'  => route('admin.promotions.destroy', $promotion),
                                            'method'  => 'DELETE',
                                            'variant' => 'danger',
                                            'confirm' => '¿Eliminar esta promoción?',
                                        ])
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="data-table-empty">
                            <p>No hay promociones registradas.</p>
                            @can('create', \App\Models\Promotion::class)
                                <a href="{{ route('admin.promotions.create') }}"
                                   class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-violet-600 hover:text-violet-800 transition-colors">
                                    Crear primera promoción →
                                </a>
                            @endcan
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($promotions->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $promotions->links() }}</div>
        @endif
    </div>

</div>
@endsection
