@props(['tenant' => null])

@php
    $defaultModules = array_keys(config('modules.modules', []));
    $values = [
        'slug'            => old('slug', $tenant?->slug),
        'name'            => old('name', $tenant?->name),
        'status'          => old('status', $tenant?->status ?? 'active'),
        'primary_color'   => old('primary_color', $tenant?->primary_color ?? '#111827'),
        'accent_color'    => old('accent_color', $tenant?->accent_color ?? '#f59e0b'),
        'logo_url'        => $tenant?->logo_url,
        // Si el tenant existe usa sus módulos guardados; si es nuevo, todos
        // habilitados por default. old() prevalece sobre tenant tras error.
        'enabled_modules' => old('enabled_modules', $tenant?->enabled_modules ?? $defaultModules),
    ];
    $modulesCatalog = config('modules.modules', []);
    $groupsCatalog  = config('modules.groups', []);
@endphp

{{-- ── Identidad ───────────────────────────────────────────────────────────── --}}
<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Identidad</h3>
        <p class="form-card-section-subtitle">Datos básicos del tenant.</p>
    </div>

    <div>
        <label class="form-label">
            Nombre comercial <span class="required-mark">*</span>
        </label>
        <input type="text" name="name" value="{{ $values['name'] }}" required maxlength="200" class="form-input">
        @error('name') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="form-label">
            Slug <span class="required-mark">*</span>
            <span class="text-slate-400 font-normal text-xs ml-1">(identificador estable, usado para X-Tenant-Slug)</span>
        </label>
        <input type="text" name="slug" value="{{ $values['slug'] }}" required maxlength="80"
               pattern="[a-z0-9-]+" class="form-input font-mono">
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
</div>

{{-- ── Branding ────────────────────────────────────────────────────────────── --}}
<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Branding</h3>
        <p class="form-card-section-subtitle">Logo y paleta del tenant. Se aplican al admin que usa el tenant.</p>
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
            Logo
            <span class="text-slate-400 font-normal text-xs ml-1">(opcional)</span>
        </label>

        @if($values['logo_url'])
            <div class="mb-3 flex items-center gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50">
                <img src="{{ $values['logo_url'] }}" alt="logo actual"
                     class="h-12 w-12 rounded object-contain bg-white p-1 border border-slate-200">
                <div class="flex-1 min-w-0">
                    <p class="text-xs text-slate-500 font-medium">Logo actual</p>
                    <p class="text-xs text-slate-400 truncate font-mono">
                        {{ basename(parse_url($values['logo_url'], PHP_URL_PATH) ?: '') }}
                    </p>
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300">
                    Quitar
                </label>
            </div>
        @endif

        <input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp,image/svg+xml"
               class="form-input file:mr-3 file:px-3 file:py-1.5 file:rounded-md file:border-0 file:bg-slate-100 file:text-slate-700 file:text-xs file:font-medium hover:file:bg-slate-200">
        <p class="form-help">JPG, PNG, WebP o SVG. Máximo 2 MB. Se sube al bucket R2 del backend.</p>
        @error('logo_file') <p class="form-error">{{ $message }}</p> @enderror
        @error('remove_logo') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

{{-- ── Módulos habilitados ─────────────────────────────────────────────────── --}}
<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Módulos habilitados</h3>
        <p class="form-card-section-subtitle">
            Selecciona qué módulos verá este tenant en su sidebar. Dashboard y Perfil
            siempre están disponibles. Las rutas también se bloquean a nivel servidor.
        </p>
    </div>

    <div class="space-y-3">
        @foreach($groupsCatalog as $groupKey => $group)
            <div class="rounded-lg border border-slate-200 bg-slate-50/40 p-4">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-sm font-semibold text-slate-700">{{ $group['label'] }}</h4>
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-500 cursor-pointer select-none">
                        <input type="checkbox" data-group-toggle="{{ $groupKey }}"
                               class="rounded border-slate-300 text-slate-600 focus:ring-slate-400">
                        Marcar todos
                    </label>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1">
                    @foreach($group['modules'] as $slug)
                        @php $mod = $modulesCatalog[$slug] ?? null; @endphp
                        @if($mod)
                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-md hover:bg-white/80 cursor-pointer transition-colors">
                                <input type="checkbox" name="enabled_modules[]" value="{{ $slug }}"
                                       data-group="{{ $groupKey }}"
                                       @checked(in_array($slug, $values['enabled_modules'] ?? [], true))
                                       class="rounded border-slate-300 text-slate-700 focus:ring-slate-400">
                                <span class="text-sm text-slate-700">{{ $mod['label'] }}</span>
                            </label>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
        @error('enabled_modules') <p class="form-error">{{ $message }}</p> @enderror
        @error('enabled_modules.*') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

<script>
    // "Marcar todos" por grupo: el toggle replica su estado a los checkboxes
    // del grupo. Los checkboxes individuales actualizan el estado del toggle
    // (checked / indeterminate / unchecked) según cuántos estén marcados.
    document.querySelectorAll('[data-group-toggle]').forEach(function (toggle) {
        var group = toggle.getAttribute('data-group-toggle');
        var items = document.querySelectorAll('[data-group="' + group + '"]');

        function updateToggleState() {
            var total = items.length;
            var checked = 0;
            items.forEach(function (i) { if (i.checked) checked++; });
            toggle.checked = checked === total && total > 0;
            toggle.indeterminate = checked > 0 && checked < total;
        }

        items.forEach(function (i) { i.addEventListener('change', updateToggleState); });
        updateToggleState();

        toggle.addEventListener('change', function () {
            items.forEach(function (i) { i.checked = toggle.checked; });
        });
    });
</script>
