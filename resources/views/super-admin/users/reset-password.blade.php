@extends('super-admin.layouts.app')

@section('title', 'Resetear password de super-admin')

@section('breadcrumb')
    <a href="{{ route('super-admin.users.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Super-admins</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Resetear password de {{ $user->name }}</span>
@endsection

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <h1 class="page-title">Resetear password</h1>
        <p class="page-subtitle">Asigna una nueva password a {{ $user->name }} ({{ $user->email }}).</p>
    </div>

    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-900">
        Esta acción solo está disponible porque el super-admin aún no ha iniciado sesión por primera vez.
    </div>

    <form method="POST" action="{{ route('super-admin.users.reset-password', $user) }}" class="form-card">
        @csrf

        <div class="form-card-body">
            <div class="space-y-2">
                <label class="radio-card">
                    <input type="radio" name="password_mode" value="generate" checked
                           onchange="document.getElementById('password-fields').style.display = 'none';"
                           class="radio-card-input">
                    <div class="flex-1">
                        <span class="text-sm font-medium text-slate-900 block">Generar password aleatoria</span>
                        <span class="text-xs text-slate-500 block mt-0.5">15 caracteres seguros</span>
                    </div>
                </label>
                <label class="radio-card">
                    <input type="radio" name="password_mode" value="manual"
                           onchange="document.getElementById('password-fields').style.display = 'block';"
                           class="radio-card-input">
                    <div class="flex-1">
                        <span class="text-sm font-medium text-slate-900 block">Escribir password manualmente</span>
                        <span class="text-xs text-slate-500 block mt-0.5">Mínimo 8 caracteres</span>
                    </div>
                </label>
            </div>

            <div id="password-fields" style="display: none" class="space-y-4">
                <div>
                    <label class="form-label">
                        Nueva password <span class="required-mark">*</span>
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

        <div class="form-card-footer">
            <a href="{{ route('super-admin.users.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-warn">Resetear password</button>
        </div>
    </form>
</div>
@endsection
