@extends('super-admin.layouts.app')

@section('title', 'Nuevo tipo de lead')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <a href="{{ route('super-admin.lead-types.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Tipos de lead</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Nuevo</span>
@endsection

@section('content')
<div class="max-w-3xl">
    <div class="mb-6">
        <h1 class="page-title">Nuevo tipo de lead</h1>
        <p class="page-subtitle">Define un tipo y sus atributos. Después podrás asignarlo a uno o varios tenants.</p>
    </div>

    <form method="POST" action="{{ route('super-admin.lead-types.store') }}" class="form-card">
        @csrf

        <div class="form-card-body">
            <x-super-admin.lead-type-form />
        </div>

        <div class="form-card-footer form-card-footer-sticky">
            <a href="{{ route('super-admin.lead-types.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-primary">Crear tipo</button>
        </div>
    </form>
</div>
@endsection
