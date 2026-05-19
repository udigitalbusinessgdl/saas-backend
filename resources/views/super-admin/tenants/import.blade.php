@extends('super-admin.layouts.app')

@section('title', 'Importar tenant')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <a href="{{ route('super-admin.tenants.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Tenants</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Importar</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-5">

    <div class="flex items-center justify-between">
        <h1 class="page-title">Importar tenant</h1>
    </div>

    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 space-y-2">
        <p class="font-medium">Cómo funciona</p>
        <ul class="list-disc pl-5 space-y-1">
            <li>Sube un JSON exportado desde la pantalla de tenants (botón <em>Exportar</em>).</li>
            <li>Si el tenant del JSON ya existe en este entorno, se <strong>actualiza</strong> su configuración (idempotente, no duplica).</li>
            <li>Si no existe, se crea un tenant nuevo. En ese caso, completa los datos del admin abajo.</li>
            <li>El logo, la primera imagen de cada producto y todas las imágenes de galerías/blog/colaboradores se descargan automáticamente. Las imágenes adicionales de producto se reportan como pendientes para subida manual.</li>
            <li>Las URLs del JSON deben ser alcanzables desde este entorno al momento del import (típicamente: ejecutar export e import en la misma sesión).</li>
            <li>Un import "con productos y contenido" puede tardar varios minutos (descarga decenas de imágenes). No cierres la pestaña hasta que veas la pantalla de resultado.</li>
        </ul>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('super-admin.tenants.import.store') }}"
          enctype="multipart/form-data"
          class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
        @csrf

        <div>
            <label for="payload" class="block text-sm font-medium text-slate-700 mb-1.5">
                Archivo JSON <span class="text-rose-500">*</span>
            </label>
            <input type="file" name="payload" id="payload" accept="application/json,.json" required
                   class="block w-full text-sm text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100">
            <p class="mt-1 text-xs text-slate-500">Máximo 5 MB. Schema esperado: <code>tenant-export/v1</code>.</p>
        </div>

        <div class="border-t border-slate-200 pt-5 space-y-4">
            <div>
                <h3 class="text-sm font-medium text-slate-900">Datos del admin (opcional)</h3>
                <p class="text-xs text-slate-500 mt-0.5">Solo necesarios si el tenant del JSON aún no existe en este entorno.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="admin_email" class="block text-sm text-slate-700 mb-1">Email del admin</label>
                    <input type="email" name="admin_email" id="admin_email"
                           value="{{ old('admin_email') }}"
                           class="block w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500"
                           placeholder="admin@cliente.test">
                </div>
                <div>
                    <label for="admin_name" class="block text-sm text-slate-700 mb-1">Nombre del admin</label>
                    <input type="text" name="admin_name" id="admin_name"
                           value="{{ old('admin_name') }}"
                           class="block w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500"
                           placeholder="Nombre Apellido">
                </div>
                <div class="md:col-span-2">
                    <label for="admin_password" class="block text-sm text-slate-700 mb-1">Password del admin</label>
                    <input type="text" name="admin_password" id="admin_password"
                           class="block w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500"
                           placeholder="Si lo dejas vacío, se genera una password aleatoria">
                    <p class="mt-1 text-xs text-slate-500">Si se genera, se mostrará UNA SOLA VEZ en la siguiente pantalla.</p>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200">
            <a href="{{ route('super-admin.tenants.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">Importar</button>
        </div>
    </form>
</div>
@endsection
