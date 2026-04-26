@extends('super-admin.layouts.app')

@section('title', 'Super-admins')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Super-admins</span>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <h1 class="page-title">Super-admins</h1>
        <a href="{{ route('super-admin.users.create') }}" class="btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Nuevo super-admin
        </a>
    </div>

    {{-- ── Filtros ────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-3 flex flex-wrap items-center gap-1">
        @php
        $tabs = [
            ['key' => 'active',   'label' => 'Activos',    'count' => $counts['active']],
            ['key' => 'archived', 'label' => 'Archivados', 'count' => $counts['archived']],
        ];
        @endphp

        @foreach($tabs as $t)
            <a href="{{ route('super-admin.users.index', ['filter' => $t['key']]) }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors
                      {{ $filter === $t['key']
                          ? 'bg-violet-600 text-white'
                          : 'text-slate-600 hover:bg-slate-100' }}">
                {{ $t['label'] }}
                <span class="inline-flex items-center justify-center min-w-[20px] px-1 rounded text-[10px] font-bold
                             {{ $filter === $t['key'] ? 'bg-violet-800 text-white' : 'bg-slate-200 text-slate-600' }}">
                    {{ $t['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Nombre</th>
                    <th class="data-table-th">Email</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th">Creado</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($superAdmins as $sa)
                    <tr class="{{ $sa->trashed() ? 'data-table-row-deleted' : '' }}">
                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-slate-900">{{ $sa->name }}</span>
                                @if($sa->id === auth()->id())
                                    <span class="chip chip--info">Tú</span>
                                @endif
                            </div>
                        </td>
                        <td class="data-table-td text-slate-600">{{ $sa->email }}</td>
                        <td class="data-table-td">
                            @if($sa->trashed())
                                <span class="chip chip--neutral">Archivado</span>
                            @elseif(! $sa->hasLoggedIn())
                                <span class="chip chip--warn">Pendiente primer ingreso</span>
                            @else
                                <span class="chip chip--published">Activo</span>
                            @endif
                        </td>
                        <td class="data-table-td text-xs text-slate-400">{{ $sa->created_at->diffForHumans() }}</td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @if($sa->trashed())
                                    @include('admin.partials._row-action', [
                                        'icon'=>'restore','label'=>'Restaurar',
                                        'action'=>route('super-admin.users.restore', $sa->id),'variant'=>'positive',
                                    ])
                                    @include('admin.partials._row-action', [
                                        'icon'=>'delete','label'=>'Eliminar permanentemente',
                                        'action'=>route('super-admin.users.force-delete', $sa->id),'method'=>'DELETE',
                                        'variant'=>'danger',
                                        'confirm'=>'Eliminar PERMANENTEMENTE a '.$sa->name.'? El email quedará disponible para reusar.',
                                    ])
                                @else
                                    @if($sa->id !== auth()->id())
                                        @include('admin.partials._row-action', [
                                            'icon'=>'edit','label'=>'Editar',
                                            'href'=>route('super-admin.users.edit', $sa),'variant'=>'info',
                                        ])

                                        @if(! $sa->hasLoggedIn())
                                            @include('admin.partials._row-action', [
                                                'icon'=>'key','label'=>'Resetear password',
                                                'href'=>route('super-admin.users.reset-password.form', $sa),'variant'=>'warn',
                                            ])
                                        @endif

                                        @include('admin.partials._row-action', [
                                            'icon'=>'archive','label'=>'Archivar',
                                            'action'=>route('super-admin.users.destroy', $sa),'method'=>'DELETE',
                                            'variant'=>'warn','confirm'=>'¿Archivar a '.$sa->name.'?',
                                        ])
                                    @else
                                        @include('admin.partials._row-action', [
                                            'icon'=>'edit','label'=>'Editar mi perfil',
                                            'href'=>route('super-admin.profile.edit'),'variant'=>'info',
                                        ])
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="data-table-empty">
                            @if($filter === 'archived')
                                No hay super-admins archivados.
                            @else
                                No hay super-admins activos.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($superAdmins->hasPages())
        <div>{{ $superAdmins->links() }}</div>
    @endif
</div>
@endsection
