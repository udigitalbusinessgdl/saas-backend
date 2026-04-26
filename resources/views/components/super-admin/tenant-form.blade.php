@props(['tenant' => null])

@php
    $values = [
        'slug'          => old('slug', $tenant?->slug),
        'name'          => old('name', $tenant?->name),
        'status'        => old('status', $tenant?->status ?? 'active'),
        'primary_color' => old('primary_color', $tenant?->primary_color ?? '#111827'),
        'accent_color'  => old('accent_color', $tenant?->accent_color ?? '#f59e0b'),
        'logo_url'      => old('logo_url', $tenant?->logo_url),
    ];
@endphp

<div>
    <label class="form-label">
        Nombre comercial <span class="required-mark">*</span>
    </label>
    <input type="text" name="name" value="{{ $values['name'] }}" required maxlength="200"
           class="form-input">
    @error('name') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div>
    <label class="form-label">
        Slug <span class="required-mark">*</span>
        <span class="text-slate-400 font-normal text-xs ml-1">(identificador estable, usado para X-Tenant-Slug)</span>
    </label>
    <input type="text" name="slug" value="{{ $values['slug'] }}" required maxlength="80"
           pattern="[a-z0-9-]+"
           class="form-input font-mono">
    <p class="form-help">Solo minúsculas, números y guiones. Evita cambiarlo: rompe el header del React del cliente.</p>
    @error('slug') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div>
    <label class="form-label">
        Estado <span class="required-mark">*</span>
    </label>
    <select name="status" required class="form-select">
        <option value="active"    @selected($values['status'] === 'active')>Activo</option>
        <option value="suspended" @selected($values['status'] === 'suspended')>Suspendido</option>
        <option value="cancelled" @selected($values['status'] === 'cancelled')>Cancelado</option>
    </select>
    @error('status') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="form-label">
            Color primario <span class="required-mark">*</span>
        </label>
        <div class="flex items-stretch gap-2">
            <input type="color" name="primary_color" value="{{ $values['primary_color'] }}" required
                   class="h-[42px] w-14 rounded-lg border border-slate-300 cursor-pointer shrink-0"
                   oninput="this.nextElementSibling.value = this.value">
            <input type="text" value="{{ $values['primary_color'] }}" readonly
                   class="form-input-readonly text-xs">
        </div>
        @error('primary_color') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="form-label">
            Color acento <span class="required-mark">*</span>
        </label>
        <div class="flex items-stretch gap-2">
            <input type="color" name="accent_color" value="{{ $values['accent_color'] }}" required
                   class="h-[42px] w-14 rounded-lg border border-slate-300 cursor-pointer shrink-0"
                   oninput="this.nextElementSibling.value = this.value">
            <input type="text" value="{{ $values['accent_color'] }}" readonly
                   class="form-input-readonly text-xs">
        </div>
        @error('accent_color') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

<div>
    <label class="form-label">
        URL del logo
        <span class="text-slate-400 font-normal text-xs ml-1">(opcional)</span>
    </label>
    <input type="url" name="logo_url" value="{{ $values['logo_url'] }}" maxlength="500"
           placeholder="https://..."
           class="form-input">
    <p class="form-help">URL pública del logo. Upload directo via media library queda como enhancement.</p>
    @error('logo_url') <p class="form-error">{{ $message }}</p> @enderror

    @if($values['logo_url'])
        <div class="mt-3">
            <img src="{{ $values['logo_url'] }}" alt="logo preview"
                 class="h-16 rounded border border-slate-200 object-contain bg-slate-50 p-1">
        </div>
    @endif
</div>
