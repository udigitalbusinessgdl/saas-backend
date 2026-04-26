@props([
    'user'         => null,
    'tenantUser'   => null,
    'locations'    => collect(),
    'allowedRoles' => [],
    'mode'         => 'create',   // create | edit
])

@php
    $values = [
        'name'        => old('name',        $user?->name),
        'email'       => old('email',       $user?->email),
        'role'        => old('role',        $tenantUser?->role->value),
        'location_id' => old('location_id', $tenantUser?->location_id),
    ];
    $hasLocations = $locations->isNotEmpty();
@endphp

<div>
    <label class="form-label">
        Nombre completo <span class="required-mark">*</span>
    </label>
    <input type="text" name="name" value="{{ $values['name'] }}" required maxlength="200"
           class="form-input">
    @error('name') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div>
    <label class="form-label">
        Email <span class="required-mark">*</span>
    </label>
    <input type="email" name="email" value="{{ $values['email'] }}" required maxlength="255"
           autocomplete="email"
           class="form-input">
    <p class="form-help">Será usado para iniciar sesión. Único en todo el sistema.</p>
    @error('email') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div>
    <label class="form-label">
        Rol <span class="required-mark">*</span>
    </label>
    <select name="role" id="role-select" required class="form-select"
            onchange="document.getElementById('location-block').style.display = this.value === 'location_admin' ? 'block' : 'none';">
        @foreach($allowedRoles as $role)
            <option value="{{ $role->value }}" @selected($values['role'] === $role->value)
                    {{ $role->value === 'location_admin' && ! $hasLocations ? 'disabled' : '' }}>
                {{ $role->label() }}
                @if($role->value === 'location_admin' && ! $hasLocations) — requiere sucursales @endif
            </option>
        @endforeach
    </select>
    @error('role') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div id="location-block" style="display: {{ $values['role'] === 'location_admin' ? 'block' : 'none' }}">
    <label class="form-label">
        Sucursal asignada <span class="required-mark">*</span>
    </label>
    @if($hasLocations)
        <select name="location_id" class="form-select"
                {{ $values['role'] === 'location_admin' ? 'required' : '' }}>
            <option value="">— Selecciona una sucursal —</option>
            @foreach($locations as $loc)
                <option value="{{ $loc->id }}" @selected((int) $values['location_id'] === $loc->id)>
                    {{ $loc->esTranslation?->name ?? $loc->slug }}
                </option>
            @endforeach
        </select>
        <p class="form-help">El encargado solo puede editar disponibilidad de productos en su sucursal asignada.</p>
    @else
        <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm px-3 py-2 rounded-lg">
            No hay sucursales aún. <a href="{{ route('admin.locations.create') }}" class="underline font-medium">Crea una primero</a>.
        </div>
    @endif
    @error('location_id') <p class="form-error">{{ $message }}</p> @enderror
</div>

@if($mode === 'create')
    <div class="form-card-section">
        <div>
            <h3 class="form-card-section-title">Contraseña inicial</h3>
            <p class="form-card-section-subtitle">
                La password se mostrará una sola vez después de crear el usuario.
                Cópiala y compártela; sugiérele que la actualice cuando ingrese.
            </p>
        </div>

        <div class="space-y-2">
            <label class="radio-card">
                <input type="radio" name="password_mode" value="generate"
                       @checked(old('password_mode', 'generate') === 'generate')
                       onchange="document.getElementById('password-fields').style.display = 'none';"
                       class="radio-card-input">
                <div class="flex-1">
                    <span class="text-sm font-medium text-slate-900 block">Generar password aleatoria</span>
                    <span class="text-xs text-slate-500 block mt-0.5">15 caracteres con mayúsculas, números y símbolos</span>
                </div>
            </label>
            <label class="radio-card">
                <input type="radio" name="password_mode" value="manual"
                       @checked(old('password_mode') === 'manual')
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
                <p class="form-help">Mínimo 8 caracteres.</p>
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
@endif
