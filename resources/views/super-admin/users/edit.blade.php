@extends('super-admin.layouts.app')

@section('title', 'Editar super-admin')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <a href="{{ route('super-admin.users.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Super-admins</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $user->name }}</span>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">
    <div>
        <h1 class="page-title">Editar super-admin</h1>
        <p class="page-subtitle">Modifica el nombre. El email no es editable.</p>
    </div>

    <form method="POST" action="{{ route('super-admin.users.update', $user) }}" class="form-card">
        @csrf
        @method('PUT')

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
                <p class="form-help">El email no es editable. Para cambiarlo: archiva al super-admin y crea uno nuevo.</p>
            </div>
        </div>

        <div class="form-card-footer">
            <a href="{{ route('super-admin.users.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-primary">Guardar cambios</button>
        </div>
    </form>

    @if(! $user->hasLoggedIn())
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 text-sm text-amber-900">
            <strong>Este super-admin aún no ha iniciado sesión.</strong>
            <a href="{{ route('super-admin.users.reset-password.form', $user) }}" class="font-medium underline">Puedes resetear su password</a>
            mientras esto sea así.
        </div>
    @else
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 text-sm text-slate-700">
            Este super-admin ya inició sesión. Solo él/ella puede cambiar su password ahora.
        </div>
    @endif
</div>
@endsection
