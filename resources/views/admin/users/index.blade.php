@extends('admin.layouts.app')

@section('title', 'Usuarios')

@section('breadcrumb')
    <span class="text-slate-700 text-sm font-medium">Usuarios</span>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <h1 class="page-title">Usuarios del tenant</h1>
        <a href="{{ route('admin.users.create') }}" class="btn-tenant">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Nuevo usuario
        </a>
    </div>

    @unless($hasLocations)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3 rounded-lg">
            <strong>Aún no hay sucursales en este tenant.</strong>
            Para crear usuarios con rol "Encargado de sucursal" primero debes
            <a href="{{ route('admin.locations.create') }}" class="underline font-medium">crear una sucursal</a>.
        </div>
    @endunless

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Usuario</th>
                    <th class="data-table-th">Email</th>
                    <th class="data-table-th">Rol</th>
                    <th class="data-table-th">Sucursal</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($tenantUsers as $tu)
                    @php $u = $tu->user; @endphp
                    <tr>
                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-slate-900">{{ $u->name }}</span>
                                @if($u->id === auth()->id())
                                    <span class="chip chip--info">Tú</span>
                                @endif
                            </div>
                        </td>
                        <td class="data-table-td text-slate-600">{{ $u->email }}</td>
                        <td class="data-table-td">
                            <span class="chip chip--neutral">{{ $tu->role->label() }}</span>
                        </td>
                        <td class="data-table-td text-slate-500 text-xs">
                            {{ $tu->location?->esTranslation?->name ?? $tu->location?->slug ?? '—' }}
                        </td>
                        <td class="data-table-td">
                            @if(! $u->hasLoggedIn())
                                <span class="chip chip--warn">Pendiente primer ingreso</span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs text-slate-500">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                    {{ $u->last_login_at?->diffForHumans() ?? 'Activo' }}
                                </span>
                            @endif
                        </td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @if($u->id !== auth()->id())
                                    @include('admin.partials._row-action', [
                                        'icon'=>'edit','label'=>'Editar',
                                        'href'=>route('admin.users.edit', $u),'variant'=>'info',
                                    ])

                                    @if(! $u->hasLoggedIn())
                                        @include('admin.partials._row-action', [
                                            'icon'=>'key','label'=>'Resetear password',
                                            'href'=>route('admin.users.reset-password.form', $u),'variant'=>'warn',
                                        ])
                                    @endif

                                    @include('admin.partials._row-action', [
                                        'icon'=>'delete','label'=>'Eliminar',
                                        'action'=>route('admin.users.destroy', $u),'method'=>'DELETE',
                                        'variant'=>'danger','confirm'=>'¿Eliminar a '.$u->name.' de este tenant?',
                                    ])
                                @else
                                    @include('admin.partials._row-action', [
                                        'icon'=>'edit','label'=>'Editar mi perfil',
                                        'href'=>route('admin.profile.edit'),'variant'=>'info',
                                    ])
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="data-table-empty">
                            No hay usuarios. <a href="{{ route('admin.users.create') }}" class="text-violet-600 hover:text-violet-800">Crea el primero</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
