@extends('admin.layouts.app')

@section('title', 'Mi perfil')

@section('breadcrumb')
    <span class="text-slate-700 text-sm font-medium">Mi perfil</span>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">

    <div>
        <h1 class="page-title">Mi perfil</h1>
        <p class="page-subtitle">Actualiza tu nombre o cambia tu password.</p>
    </div>

    {{-- ── Datos básicos ──────────────────────────────────────────────────── --}}
    <form method="POST" action="{{ route('admin.profile.update') }}" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-header">
            <h2 class="text-base font-semibold text-slate-900">Mi información</h2>
            <p class="text-xs text-slate-500 mt-0.5">El email no es editable por ti — pídelo a un administrador.</p>
        </div>

        <div class="form-card-body">
            <div>
                <label class="form-label">
                    Nombre completo <span class="required-mark">*</span>
                </label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="200"
                       class="form-input">
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">Email</label>
                <input type="email" value="{{ $user->email }}" disabled class="form-input">
            </div>
        </div>

        <div class="form-card-footer">
            <button type="submit" class="btn-tenant">Guardar cambios</button>
        </div>
    </form>

    {{-- ── Cambiar password ───────────────────────────────────────────────── --}}
    <form method="POST" action="{{ route('admin.profile.password') }}" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-header">
            <h2 class="text-base font-semibold text-slate-900">Cambiar password</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Solo tú puedes cambiar tu password. Asegúrate de elegir una segura y no compartirla con nadie.
            </p>
        </div>

        <div class="form-card-body">
            <div>
                <label class="form-label">
                    Password actual <span class="required-mark">*</span>
                </label>
                <input type="password" name="current_password" required autocomplete="current-password"
                       class="form-input">
                @error('current_password') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">
                    Nueva password <span class="required-mark">*</span>
                </label>
                <input type="password" name="password" required minlength="8" autocomplete="new-password"
                       class="form-input">
                <p class="form-help">Mínimo 8 caracteres. Distinta a la actual.</p>
                @error('password') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">
                    Confirmar nueva password <span class="required-mark">*</span>
                </label>
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                       class="form-input">
            </div>
        </div>

        <div class="form-card-footer">
            <button type="submit" class="btn-primary">Cambiar password</button>
        </div>
    </form>
</div>
@endsection
