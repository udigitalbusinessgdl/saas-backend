@extends('admin.layouts.app')

@section('title', 'Editar usuario')

@section('breadcrumb')
    <a href="{{ route('admin.users.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Usuarios</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $user->name }}</span>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">
    <div>
        <h1 class="page-title">Editar usuario</h1>
        <p class="page-subtitle">Modifica nombre, email, rol o sucursal asignada.</p>
    </div>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-body">
            @include('admin.users._form', [
                'user' => $user,
                'tenantUser' => $tenantUser,
                'mode' => 'edit',
                'locations' => $locations,
                'allowedRoles' => $allowedRoles,
            ])
        </div>

        <div class="form-card-footer">
            <a href="{{ route('admin.users.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-tenant">Guardar cambios</button>
        </div>
    </form>

    @if(! $user->hasLoggedIn())
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 text-sm text-amber-900">
            <strong>Este usuario aún no ha iniciado sesión.</strong>
            Mientras esto sea así, puedes
            <a href="{{ route('admin.users.reset-password.form', $user) }}" class="font-medium underline">resetear su password</a>.
            Una vez que inicie sesión, solo él/ella podrá cambiarla.
        </div>
    @endif
</div>
@endsection
