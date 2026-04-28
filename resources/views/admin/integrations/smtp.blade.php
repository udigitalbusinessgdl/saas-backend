@extends('admin.layouts.app')

@section('title', 'SMTP')

@section('breadcrumb')
    <a href="{{ route('admin.integrations.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Integraciones</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">SMTP</span>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="mb-6">
        <h1 class="page-title">Credenciales SMTP</h1>
        <p class="page-subtitle">
            Usa el servidor SMTP de tu hosting (Hostinger, cPanel, Workspace, Office365, etc.).
            Probamos la conexión al guardar.
        </p>
    </div>

    <form method="POST" action="{{ route('admin.integrations.smtp.update') }}" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-body space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="form-label">Host SMTP <span class="required-mark">*</span></label>
                    <input type="text" name="host" value="{{ old('host', $creds?->host) }}"
                           required maxlength="200" class="form-input"
                           placeholder="smtp.hostinger.com">
                    @error('host') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">Puerto <span class="required-mark">*</span></label>
                    <input type="number" name="port" value="{{ old('port', $creds?->port ?? 587) }}"
                           required min="1" max="65535" class="form-input">
                    @error('port') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="form-label">Encriptación</label>
                <select name="encryption" class="form-select">
                    @php $enc = old('encryption', $creds?->encryption ?: 'tls'); @endphp
                    <option value="tls" @selected($enc === 'tls')>TLS (recomendado, puerto 587)</option>
                    <option value="ssl" @selected($enc === 'ssl')>SSL (puerto 465)</option>
                    <option value="none" @selected($enc === 'none' || $enc === '')>Ninguna (no recomendado)</option>
                </select>
            </div>

            <div>
                <label class="form-label">Usuario <span class="required-mark">*</span></label>
                <input type="text" name="username" value="{{ old('username', $creds?->username) }}"
                       required maxlength="200" class="form-input" autocomplete="off"
                       placeholder="pedidos@tudominio.com">
                @error('username') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">
                    Contraseña
                    @unless($creds) <span class="required-mark">*</span> @endunless
                </label>
                <input type="password" name="password" maxlength="200" class="form-input"
                       autocomplete="new-password"
                       placeholder="{{ $creds ? '•••••••• (deja vacío para mantener actual)' : '' }}">
                @error('password') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Email de envío <span class="required-mark">*</span></label>
                    <input type="email" name="from_address" value="{{ old('from_address', $creds?->from_address) }}"
                           required maxlength="200" class="form-input"
                           placeholder="pedidos@tudominio.com">
                    @error('from_address') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">Nombre de envío</label>
                    <input type="text" name="from_name" value="{{ old('from_name', $creds?->from_name ?? tenant()->name) }}"
                           maxlength="200" class="form-input">
                </div>
            </div>

            <label class="radio-card">
                <input type="checkbox" name="enabled" value="1"
                       {{ old('enabled', $creds?->enabled) ? 'checked' : '' }}
                       class="radio-card-input mt-1">
                <div>
                    <span class="text-sm font-medium text-slate-900">Activar envío de correos</span>
                    <p class="text-xs text-slate-500 mt-0.5">Los emails de confirmación de pedido empiezan a salir.</p>
                </div>
            </label>
        </div>

        <div class="form-card-footer">
            <a href="{{ route('admin.integrations.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-tenant">Guardar y validar conexión</button>
        </div>
    </form>

    @if($creds && $creds->last_validated_at)
        <p class="text-xs text-slate-400 mt-4">Última validación: {{ $creds->last_validated_at->diffForHumans() }}</p>
    @endif
</div>
@endsection
