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
<div class="max-w-2xl space-y-5">
    <div>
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

    {{-- ── Export de configuración ─────────────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-sm font-semibold text-slate-900">Exportar configuración</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Descarga un JSON portable para mover este tenant entre entornos
                (típicamente staging → producción). Idempotente: re-importarlo en
                el destino actualiza, no duplica.
            </p>
        </div>
        <div class="px-5 py-4 space-y-3">
            <a href="{{ route('super-admin.tenants.export', $tenant) }}"
               class="btn-secondary inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                </svg>
                Exportar (solo configuración)
            </a>

            <a href="{{ route('super-admin.tenants.export', ['tenant' => $tenant, 'with_products' => 1]) }}"
               class="btn-secondary inline-flex items-center gap-2 ml-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                </svg>
                Exportar (con productos y contenido)
            </a>

            <p class="text-xs text-slate-500 pt-2 border-t border-slate-100">
                <strong>Solo configuración:</strong> tenant + colores + logo (URL) + módulos +
                locales + tipos asignados (lead/cita/producto) + site settings + sucursales.
                Import rápido, sin descargas de imágenes.
                <br>
                <strong>Con productos y contenido:</strong> añade productos + categorías + blog +
                galerías + testimonios + colaboradores (con traducciones e imágenes). El import
                descargará las imágenes — puede tardar varios minutos.
                <br>
                <strong>NO incluye nunca:</strong> usuarios, leads/citas reales, pedidos,
                promociones, credenciales (SMTP/pago).
            </p>
        </div>
    </div>
</div>
@endsection
