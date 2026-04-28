@extends('super-admin.layouts.app')

@section('title', 'Editar tipo')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <a href="{{ route('super-admin.product-types.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Tipos de producto</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $type->label }}</span>
@endsection

@section('content')
<div class="max-w-3xl">
    <div class="mb-6">
        <h1 class="page-title">Editar tipo: {{ $type->label }}</h1>
        <p class="page-subtitle">
            Cambios al schema afectan a todos los productos existentes de este tipo.
            Quitar un atributo NO borra los datos guardados de productos viejos — quedan ignorados.
        </p>
    </div>

    <form method="POST" action="{{ route('super-admin.product-types.update', $type) }}" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-body">
            <x-super-admin.product-type-form :type="$type" />
        </div>

        <div class="form-card-footer">
            <a href="{{ route('super-admin.product-types.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-primary">Guardar cambios</button>
        </div>
    </form>
</div>
@endsection
