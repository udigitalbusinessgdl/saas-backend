@extends('super-admin.layouts.app')

@section('title', 'Editar tenant')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <a href="{{ route('super-admin.tenants.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Tenants</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $tenant->name }}</span>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="mb-6">
        <h1 class="page-title">Editar tenant</h1>
        <p class="page-subtitle">Modifica branding, estado y configuración del tenant.</p>
    </div>

    <form method="POST" action="{{ route('super-admin.tenants.update', $tenant) }}" enctype="multipart/form-data" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-body">
            <x-super-admin.tenant-form :tenant="$tenant" />
        </div>

        <div class="form-card-footer">
            <a href="{{ route('super-admin.tenants.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-primary">Guardar cambios</button>
        </div>
    </form>
</div>
@endsection
