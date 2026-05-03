@extends('super-admin.layouts.app')

@section('title', 'Editar tipo de lead')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <a href="{{ route('super-admin.lead-types.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Tipos de lead</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $type->label }}</span>
@endsection

@section('content')
<div class="max-w-3xl">
    <div class="mb-6">
        <h1 class="page-title">Editar tipo: {{ $type->label }}</h1>
        <p class="page-subtitle">Cambios afectan a todos los leads existentes de este tipo.</p>
    </div>

    @if($type->tenants_count > 0 || $type->leads_count > 0)
        <div class="mb-5 bg-amber-50 border border-amber-200 rounded-lg p-4 flex items-start gap-3">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor"
                 stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 9v3.75m9.303 3.376c.866 1.5-.217 3.374-1.948 3.374H4.645c-1.732 0-2.813-1.875-1.948-3.374L9.4 3.751c.866-1.5 3.032-1.5 3.898 0l8.005 12.751zM12 15.75h.008v.008H12v-.008z"/>
            </svg>
            <div class="text-sm text-amber-900 space-y-1">
                <p>
                    <strong>Este tipo está en uso:</strong>
                    asignado a <strong>{{ $type->tenants_count }}</strong> tenant{{ $type->tenants_count === 1 ? '' : 's' }}
                    y con <strong>{{ $type->leads_count }}</strong> lead{{ $type->leads_count === 1 ? '' : 's' }} creado{{ $type->leads_count === 1 ? '' : 's' }}.
                </p>
                <p class="text-xs text-amber-800">
                    Quitar un atributo no borra los datos guardados (quedan ignorados).
                    Cambiar el slug rompe seeders y backfills — solo hazlo si sabes lo que estás haciendo.
                </p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('super-admin.lead-types.update', $type) }}" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-body">
            <x-super-admin.lead-type-form :type="$type" />
        </div>

        <div class="form-card-footer form-card-footer-sticky">
            <a href="{{ route('super-admin.lead-types.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-primary">Guardar cambios</button>
        </div>
    </form>
</div>
@endsection
