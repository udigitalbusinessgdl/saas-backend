@extends('admin.layouts.app')

@section('title', 'Nuevo usuario')

@section('breadcrumb')
    <a href="{{ route('admin.users.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Usuarios</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Nuevo</span>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="mb-6">
        <h1 class="page-title">Nuevo usuario</h1>
        <p class="page-subtitle">Crea un usuario para este tenant. Las credenciales se mostrarán una sola vez.</p>
    </div>

    <form method="POST" action="{{ route('admin.users.store') }}" class="form-card">
        @csrf

        <div class="form-card-body">
            @include('admin.users._form', [
                'mode' => 'create',
                'locations' => $locations,
                'allowedRoles' => $allowedRoles,
            ])
        </div>

        <div class="form-card-footer">
            <a href="{{ route('admin.users.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-tenant">Crear usuario</button>
        </div>
    </form>
</div>
@endsection
