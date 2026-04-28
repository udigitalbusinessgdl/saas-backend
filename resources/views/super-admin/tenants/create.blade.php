@extends('super-admin.layouts.app')

@section('title', 'Nuevo tenant')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <a href="{{ route('super-admin.tenants.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Tenants</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Nuevo</span>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="mb-6">
        <h1 class="page-title">Nuevo tenant</h1>
        <p class="page-subtitle">Se creará el tenant + un usuario admin asignado. Las credenciales del admin se mostrarán al final.</p>
    </div>

    <form method="POST" action="{{ route('super-admin.tenants.store') }}" enctype="multipart/form-data" class="form-card">
        @csrf

        <div class="form-card-body">
            <x-super-admin.tenant-form />

            <div class="form-card-section">
                <div>
                    <h3 class="form-card-section-title">Admin inicial del tenant</h3>
                    <p class="form-card-section-subtitle">
                        Se creará automáticamente un usuario con rol <strong>Administrador</strong>.
                    </p>
                </div>

                <div>
                    <label class="form-label">
                        Nombre del admin <span class="required-mark">*</span>
                    </label>
                    <input type="text" name="admin_name" value="{{ old('admin_name') }}" required maxlength="200"
                           class="form-input">
                    @error('admin_name') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label">
                        Email del admin <span class="required-mark">*</span>
                    </label>
                    <input type="email" name="admin_email" value="{{ old('admin_email') }}" required maxlength="255"
                           autocomplete="off" class="form-input">
                    <p class="form-help">Único en el sistema. Lo usará para iniciar sesión.</p>
                    @error('admin_email') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <p class="form-label">Password inicial</p>
                    <div class="space-y-2">
                        <label class="radio-card">
                            <input type="radio" name="admin_password_mode" value="generate" @checked(old('admin_password_mode', 'generate') === 'generate')
                                   onchange="document.getElementById('admin-password-fields').style.display = 'none';"
                                   class="radio-card-input">
                            <div class="flex-1">
                                <span class="text-sm font-medium text-slate-900 block">Generar password aleatoria</span>
                                <span class="text-xs text-slate-500 block mt-0.5">15 caracteres con mayúsculas, números y símbolos</span>
                            </div>
                        </label>
                        <label class="radio-card">
                            <input type="radio" name="admin_password_mode" value="manual" @checked(old('admin_password_mode') === 'manual')
                                   onchange="document.getElementById('admin-password-fields').style.display = 'block';"
                                   class="radio-card-input">
                            <div class="flex-1">
                                <span class="text-sm font-medium text-slate-900 block">Escribir password manualmente</span>
                                <span class="text-xs text-slate-500 block mt-0.5">Mínimo 8 caracteres</span>
                            </div>
                        </label>
                    </div>

                    <div id="admin-password-fields" style="display: {{ old('admin_password_mode') === 'manual' ? 'block' : 'none' }}" class="mt-4 space-y-4">
                        <div>
                            <label class="form-label">
                                Password <span class="required-mark">*</span>
                            </label>
                            <input type="password" name="admin_password" minlength="8" autocomplete="new-password"
                                   class="form-input">
                            @error('admin_password') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label">
                                Confirmar password <span class="required-mark">*</span>
                            </label>
                            <input type="password" name="admin_password_confirmation" minlength="8" autocomplete="new-password"
                                   class="form-input">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-card-footer">
            <a href="{{ route('super-admin.tenants.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-primary">Crear tenant + admin</button>
        </div>
    </form>
</div>
@endsection
