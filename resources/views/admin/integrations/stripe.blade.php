@extends('admin.layouts.app')

@section('title', 'Stripe')

@section('breadcrumb')
    <a href="{{ route('admin.integrations.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Integraciones</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Stripe</span>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="mb-6">
        <h1 class="page-title">Credenciales de Stripe</h1>
        <p class="page-subtitle">
            Saca tus claves desde
            <a href="https://dashboard.stripe.com/apikeys" target="_blank" rel="noopener" class="text-violet-600 underline">dashboard.stripe.com/apikeys</a>.
            Para el webhook secret, configura un endpoint en
            <a href="https://dashboard.stripe.com/webhooks" target="_blank" rel="noopener" class="text-violet-600 underline">dashboard.stripe.com/webhooks</a>
            apuntando a <code class="text-xs bg-slate-100 px-1 rounded">{{ url('/webhooks/stripe/' . tenant()->slug) }}</code>.
        </p>
    </div>

    <form method="POST" action="{{ route('admin.integrations.stripe.update') }}" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-body space-y-5">
            <div>
                <label class="form-label">Publishable key <span class="required-mark">*</span></label>
                <input type="text" name="publishable_key" value="{{ old('publishable_key', $creds?->publishable_key) }}"
                       required maxlength="200" class="form-input"
                       placeholder="pk_test_... o pk_live_...">
                @error('publishable_key') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">Secret key <span class="required-mark">*</span></label>
                <input type="password" name="secret_key" value="{{ old('secret_key', $creds?->secret_key) }}"
                       required maxlength="200" class="form-input"
                       autocomplete="off"
                       placeholder="sk_test_... o sk_live_...">
                <p class="form-help">Validamos contra Stripe al guardar. Si está mal, no se acepta.</p>
                @error('secret_key') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">Webhook signing secret</label>
                <input type="password" name="webhook_secret" value="{{ old('webhook_secret', $creds?->webhook_secret) }}"
                       maxlength="200" class="form-input"
                       autocomplete="off"
                       placeholder="whsec_...">
                <p class="form-help">
                    Configura primero el endpoint en Stripe (apuntando a la URL de arriba), después pega aquí el signing secret que te genere Stripe.
                </p>
                @error('webhook_secret') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <label class="radio-card">
                <input type="checkbox" name="enabled" value="1"
                       {{ old('enabled', $creds?->enabled) ? 'checked' : '' }}
                       class="radio-card-input mt-1">
                <div>
                    <span class="text-sm font-medium text-slate-900">Activar pagos online</span>
                    <p class="text-xs text-slate-500 mt-0.5">El sitio público mostrará el botón de comprar y aceptará pagos.</p>
                </div>
            </label>
        </div>

        <div class="form-card-footer">
            <a href="{{ route('admin.integrations.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-tenant">Guardar y validar</button>
        </div>
    </form>

    @if($creds && $creds->last_validated_at)
        <p class="text-xs text-slate-400 mt-4">Última validación: {{ $creds->last_validated_at->diffForHumans() }}</p>
    @endif
</div>
@endsection
