@extends('super-admin.layouts.app')

@section('title', 'Tenants')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Tenants</span>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <h1 class="page-title">Tenants</h1>
        <div class="flex items-center gap-2">
            <a href="{{ route('super-admin.tenants.import.form') }}" class="btn-secondary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 16.5v2.25A2.25 2.25 0 006.75 21h10.5A2.25 2.25 0 0019.5 18.75V16.5M7.5 11.25l4.5-4.5m0 0l4.5 4.5M12 6.75v10.5"/>
                </svg>
                Importar tenant
            </a>
            <a href="{{ route('super-admin.tenants.create') }}" class="btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nuevo tenant
            </a>
        </div>
    </div>

    {{-- ── Filtros + búsqueda ─────────────────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-3 flex flex-wrap items-center gap-3">

        @php
        $filterTabs = [
            ['key' => 'all',       'label' => 'Todos',      'count' => $counts['all']],
            ['key' => 'active',    'label' => 'Activos',    'count' => $counts['active']],
            ['key' => 'suspended', 'label' => 'Suspendidos','count' => $counts['suspended']],
            ['key' => 'cancelled', 'label' => 'Cancelados', 'count' => $counts['cancelled']],
            ['key' => 'archived',  'label' => 'Archivados', 'count' => $counts['archived']],
        ];
        @endphp

        <div class="flex flex-wrap gap-1">
            @foreach($filterTabs as $f)
                <a href="{{ route('super-admin.tenants.index', array_filter(['filter' => $f['key'] === 'all' ? null : $f['key'], 'q' => $query])) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors
                          {{ $filter === $f['key']
                              ? 'bg-violet-600 text-white'
                              : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $f['label'] }}
                    <span class="inline-flex items-center justify-center min-w-[20px] px-1 rounded text-[10px] font-bold
                                 {{ $filter === $f['key'] ? 'bg-violet-800 text-white' : 'bg-slate-200 text-slate-600' }}">
                        {{ $f['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('super-admin.tenants.index') }}"
              class="ml-auto flex items-center gap-2">
            @if($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <input type="search" name="q" value="{{ $query }}" placeholder="Buscar por nombre o slug..."
                   class="rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500 w-64">
            <button type="submit" class="text-sm text-slate-600 hover:text-slate-900">Buscar</button>
        </form>
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Tenant</th>
                    <th class="data-table-th">Slug</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th">Usuarios</th>
                    <th class="data-table-th">Branding</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($tenants as $tenant)
                <tr class="{{ $tenant->trashed() ? 'data-table-row-deleted' : '' }}">
                    <td class="data-table-td">
                        <div class="flex items-center gap-2.5">
                            @if($tenant->logo_url)
                                <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }} logo"
                                     class="w-8 h-8 rounded object-contain border border-slate-200 bg-white shrink-0">
                            @else
                                <div class="w-8 h-8 rounded flex items-center justify-center text-white text-xs font-bold shrink-0"
                                     style="background-color: {{ $tenant->primary_color }}">
                                    {{ strtoupper(mb_substr($tenant->name, 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex items-center gap-2">
                                <span class="font-medium text-slate-900 truncate">{{ $tenant->name }}</span>
                                @if($tenant->trashed())
                                    <span class="chip chip--deleted">Archivado</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="data-table-td font-mono text-xs text-slate-500">{{ $tenant->slug }}</td>
                    <td class="data-table-td">
                        @php
                            $cls = match($tenant->status) {
                                'active'    => 'chip chip--published',
                                'suspended' => 'chip chip--warn',
                                'cancelled' => 'chip chip--neutral',
                                default     => 'chip chip--neutral',
                            };
                        @endphp
                        <span class="{{ $cls }}">{{ $tenant->status }}</span>
                    </td>
                    <td class="data-table-td text-slate-600">{{ $tenant->tenant_users_count }}</td>
                    <td class="data-table-td">
                        <div class="flex items-center gap-1.5">
                            <span class="inline-block w-4 h-4 rounded border border-slate-200"
                                  style="background-color: {{ $tenant->primary_color }}"
                                  title="Primary: {{ $tenant->primary_color }}"></span>
                            <span class="inline-block w-4 h-4 rounded border border-slate-200"
                                  style="background-color: {{ $tenant->accent_color }}"
                                  title="Accent: {{ $tenant->accent_color }}"></span>
                        </div>
                    </td>
                    <td class="data-table-td">
                        <div class="row-actions">
                            @if(! $tenant->trashed())
                                @if($tenant->isActive())
                                    @include('admin.partials._row-action', [
                                        'icon'=>'play','label'=>'Operar como '.$tenant->name,
                                        'action'=>route('super-admin.impersonation.enter', $tenant),
                                        'variant'=>'warn',
                                    ])
                                @endif

                                @include('admin.partials._row-action', [
                                    'icon'=>'edit','label'=>'Editar',
                                    'href'=>route('super-admin.tenants.edit', $tenant),'variant'=>'info',
                                ])

                                @include('admin.partials._row-action', [
                                    'icon'=>'download','label'=>'Exportar configuración',
                                    'href'=>route('super-admin.tenants.export', $tenant),'variant'=>'neutral',
                                ])

                                @if($tenant->isActive())
                                    @include('admin.partials._row-action', [
                                        'icon'=>'pause','label'=>'Suspender',
                                        'action'=>route('super-admin.tenants.suspend', $tenant),'variant'=>'warn',
                                    ])
                                @else
                                    @include('admin.partials._row-action', [
                                        'icon'=>'publish','label'=>'Activar',
                                        'action'=>route('super-admin.tenants.activate', $tenant),'variant'=>'positive',
                                    ])
                                @endif

                                @include('admin.partials._row-action', [
                                    'icon'=>'archive','label'=>'Archivar',
                                    'action'=>route('super-admin.tenants.destroy', $tenant),'method'=>'DELETE',
                                    'variant'=>'danger',
                                    'confirm'=>'¿Archivar tenant '.$tenant->name.'? Su data se preserva (soft delete).',
                                ])
                            @else
                                @include('admin.partials._row-action', [
                                    'icon'=>'restore','label'=>'Restaurar',
                                    'action'=>route('super-admin.tenants.restore', $tenant->id),'variant'=>'positive',
                                ])
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="data-table-empty">
                        @if($query)
                            No hay tenants que coincidan con "<strong>{{ $query }}</strong>"
                            en el filtro <strong>{{ $filter }}</strong>.
                            <a href="{{ route('super-admin.tenants.index') }}"
                               class="text-violet-600 hover:text-violet-800 ml-2">Limpiar filtros</a>.
                        @elseif($filter !== 'all')
                            No hay tenants en estado <strong>{{ $filter }}</strong>.
                            <a href="{{ route('super-admin.tenants.index') }}"
                               class="text-violet-600 hover:text-violet-800 ml-2">Ver todos</a>.
                        @else
                            No hay tenants. <a href="{{ route('super-admin.tenants.create') }}"
                               class="text-violet-600 hover:text-violet-800">Crea el primero</a>.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($tenants->hasPages())
        <div>{{ $tenants->links() }}</div>
    @endif
</div>
@endsection
