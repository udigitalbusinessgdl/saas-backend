@extends('admin.layouts.app')

@section('title', 'Colaboradores')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Portal</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Colaboradores</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Colaboradores</h1>
            <p class="page-subtitle">{{ $collaborators->total() }} colaboradores en total</p>
        </div>
        @can('create', \App\Models\Collaborator::class)
            <a href="{{ route('admin.collaborators.create') }}" class="btn-tenant">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nuevo colaborador
            </a>
        @endcan
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th"></th>
                    <th class="data-table-th">Nombre</th>
                    <th class="data-table-th">Rol</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th">Orden</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($collaborators as $collaborator)
                    @php $deleted = $collaborator->trashed(); @endphp
                    <tr class="{{ $deleted ? 'data-table-row-deleted' : '' }}">
                        <td class="data-table-td w-12">
                            @if($collaborator->photo)
                                <img src="{{ $collaborator->photo->publicUrl() }}"
                                     alt="{{ $collaborator->full_name }}"
                                     class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200">
                            @else
                                <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 text-xs font-medium">
                                    {{ strtoupper(mb_substr($collaborator->full_name, 0, 1)) }}
                                </div>
                            @endif
                        </td>
                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                @if($deleted)<span class="chip chip--deleted">Eliminado</span>@endif
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">{{ $collaborator->full_name }}</p>
                                        <x-admin.translation-chip :model="$collaborator" />
                                    </div>
                                    <p class="text-xs text-slate-400 font-mono">{{ $collaborator->slug }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="data-table-td text-slate-600">{{ $collaborator->role_label }}</td>
                        <td class="data-table-td">
                            @if(!$deleted) @include('admin.partials._status-badge', ['status' => $collaborator->status]) @endif
                        </td>
                        <td class="data-table-td text-slate-500">{{ $collaborator->sort_order }}</td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @if($deleted)
                                    @can('restore', $collaborator)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'restore','label'=>'Restaurar',
                                            'action'=>route('admin.collaborators.restore', $collaborator->id),'variant'=>'info',
                                        ])
                                    @endcan
                                @else
                                    @if($collaborator->isDraft() || $collaborator->isArchived())
                                        @can('publish', $collaborator)
                                            @include('admin.partials._row-action', [
                                                'icon'=>'publish','label'=>$collaborator->isArchived() ? 'Reactivar' : 'Publicar',
                                                'action'=>route('admin.collaborators.publish', $collaborator),'variant'=>'positive',
                                            ])
                                        @endcan
                                    @elseif($collaborator->isPublished())
                                        @can('archive', $collaborator)
                                            @include('admin.partials._row-action', [
                                                'icon'=>'archive','label'=>'Archivar',
                                                'action'=>route('admin.collaborators.archive', $collaborator),'variant'=>'warn',
                                            ])
                                        @endcan
                                    @endif

                                    @include('admin.partials._row-action', [
                                        'icon'=>'edit','label'=>'Editar',
                                        'href'=>route('admin.collaborators.edit', $collaborator),'variant'=>'info',
                                    ])

                                    @can('delete', $collaborator)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'delete','label'=>'Eliminar',
                                            'action'=>route('admin.collaborators.destroy', $collaborator),'method'=>'DELETE',
                                            'variant'=>'danger','confirm'=>'¿Eliminar este colaborador?',
                                        ])
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="data-table-empty">No hay colaboradores registrados.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if($collaborators->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $collaborators->links() }}</div>
        @endif
    </div>
</div>
@endsection
