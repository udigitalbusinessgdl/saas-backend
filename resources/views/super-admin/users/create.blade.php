@extends('super-admin.layouts.app')

@section('title', 'Nuevo super-admin')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <a href="{{ route('super-admin.users.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Super-admins</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Nuevo</span>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="mb-6">
        <h1 class="page-title">Nuevo super-admin</h1>
        <p class="page-subtitle">Crea un super-admin con acceso cross-tenant. Las credenciales se mostrarán una sola vez.</p>
    </div>

    <form method="POST" action="{{ route('super-admin.users.store') }}" class="form-card">
        @csrf

        <div class="form-card-body">
            <div>
                <label class="form-label">
                    Nombre completo <span class="required-mark">*</span>
                </label>
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="200"
                       class="form-input">
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">
                    Email <span class="required-mark">*</span>
                </label>
                <input type="email" name="email" value="{{ old('email') }}" required maxlength="255"
                       autocomplete="email" class="form-input">
                <p class="form-help">Único en el sistema. Lo usará para iniciar sesión.</p>
                @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-card-section">
                <div>
                    <h3 class="form-card-section-title">Contraseña inicial</h3>
                    <p class="form-card-section-subtitle">
                        La password se mostrará una sola vez después de crear el super-admin.
                    </p>
                </div>

                <div class="space-y-2">
                    <label class="radio-card">
                        <input type="radio" name="password_mode" value="generate" @checked(old('password_mode', 'generate') === 'generate')
                               onchange="document.getElementById('password-fields').style.display = 'none';"
                               class="radio-card-input">
                        <div class="flex-1">
                            <span class="text-sm font-medium text-slate-900 block">Generar password aleatoria</span>
                            <span class="text-xs text-slate-500 block mt-0.5">15 caracteres con mayúsculas, números y símbolos</span>
                        </div>
                    </label>
                    <label class="radio-card">
                        <input type="radio" name="password_mode" value="manual" @checked(old('password_mode') === 'manual')
                               onchange="document.getElementById('password-fields').style.display = 'block';"
                               class="radio-card-input">
                        <div class="flex-1">
                            <span class="text-sm font-medium text-slate-900 block">Escribir password manualmente</span>
                            <span class="text-xs text-slate-500 block mt-0.5">Mínimo 8 caracteres</span>
                        </div>
                    </label>
                </div>

                <div id="password-fields" style="display: {{ old('password_mode') === 'manual' ? 'block' : 'none' }}" class="space-y-4">
                    <div>
                        <label class="form-label">
                            Password <span class="required-mark">*</span>
                        </label>
                        <input type="password" name="password" minlength="8" autocomplete="new-password"
                               class="form-input">
                        @error('password') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">
                            Confirmar password <span class="required-mark">*</span>
                        </label>
                        <input type="password" name="password_confirmation" minlength="8" autocomplete="new-password"
                               class="form-input">
                    </div>
                </div>
            </div>
        </div>

        <div class="form-card-footer">
            <a href="{{ route('super-admin.users.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-primary">Crear super-admin</button>
        </div>
    </form>
</div>
@endsection
