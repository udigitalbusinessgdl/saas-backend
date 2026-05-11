@props(['tenant' => null])

@php
    $defaultModules = array_keys(config('modules.modules', []));
    $values = [
        'slug'             => old('slug', $tenant?->slug),
        'name'             => old('name', $tenant?->name),
        'status'           => old('status', $tenant?->status ?? 'active'),
        'primary_color'    => old('primary_color', $tenant?->primary_color ?? '#111827'),
        'accent_color'     => old('accent_color', $tenant?->accent_color ?? '#f59e0b'),
        'logo_url'         => $tenant?->logo_url,
        'default_currency' => old('default_currency', $tenant?->default_currency ?? 'MXN'),
        // Si el tenant existe usa sus módulos guardados; si es nuevo, todos
        // habilitados por default. old() prevalece sobre tenant tras error.
        'enabled_modules'  => old('enabled_modules', $tenant?->enabled_modules ?? $defaultModules),
        // Tipos asignados (IDs). Si tenant existe, lo carga de la pivot.
        'product_type_ids'   => old('product_type_ids', $tenant?->productTypes->pluck('id')->all() ?? []),
        // Modelo B: un solo tipo activo por tenant. Single value.
        'lead_type_id'        => old('lead_type_id', $tenant?->leadTypes->first()?->id),
        'appointment_type_id' => old('appointment_type_id', $tenant?->appointmentTypes->first()?->id),
        // i18n: tenant nuevo arranca mono-idioma con el default del sistema.
        // Tenant existente preserva sus locales (incluye fallback en supportedLocalesList()).
        'supported_locales' => $tenant
            ? $tenant->supportedLocalesList()
            : [\App\Support\Locale::default()],
        'default_locale'    => $tenant?->default_locale ?? \App\Support\Locale::default(),
    ];
    $modulesCatalog = config('modules.modules', []);
    $groupsCatalog  = config('modules.groups', []);
    $availableTypes = \App\Models\ProductType::orderBy('label')->get();
    $availableLeadTypes        = \App\Models\LeadType::orderBy('label')->get();
    $availableAppointmentTypes = \App\Models\AppointmentType::orderBy('label')->get();
    $supportedCurrencies = config('currencies.supported', ['MXN', 'USD', 'EUR']);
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

{{-- ── Tipos de producto ───────────────────────────────────────────────────── --}}
<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Tipos de producto</h3>
        <p class="form-card-section-subtitle">
            Selecciona qué tipos de producto puede gestionar este tenant. Si solo elige uno,
            su admin no verá selector — los productos heredan ese tipo automáticamente.
            Si ya tiene productos de un tipo, no podrás desasignarlo.
        </p>
    </div>

    @if($availableTypes->isEmpty())
        <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3 rounded-lg">
            No hay tipos de producto definidos.
            <a href="{{ route('super-admin.product-types.create') }}" class="underline">Crea uno aquí</a>
            antes de asignar tipos a un tenant.
        </div>
    @else
        <div class="space-y-2">
            @foreach($availableTypes as $pt)
                <label class="flex items-start gap-3 px-3 py-2.5 rounded-md border border-slate-200 hover:bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="product_type_ids[]" value="{{ $pt->id }}"
                           @checked(in_array($pt->id, $values['product_type_ids'] ?? [], false))
                           class="mt-0.5 rounded border-slate-300">
                    <span class="flex-1">
                        <span class="text-sm font-medium text-slate-800">{{ $pt->label }}</span>
                        <span class="text-xs text-slate-500 font-mono ml-2">{{ $pt->slug }}</span>
                        @if(! empty($pt->attributes_schema))
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ count($pt->attributes_schema) }} atributo(s):
                                {{ collect($pt->attributes_schema)->pluck('label')->take(4)->join(', ') }}{{ count($pt->attributes_schema) > 4 ? '…' : '' }}
                            </div>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>
        @error('product_type_ids') <p class="form-error">{{ $message }}</p> @enderror
        @error('product_type_ids.*') <p class="form-error">{{ $message }}</p> @enderror
    @endif
</div>

{{-- ── Tipos de lead y cita ─────────────────────────────────────────────────── --}}
<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Tipos de lead y cita</h3>
        <p class="form-card-section-subtitle">
            El tenant puede tener UN tipo de lead y UN tipo de cita activos. Definen qué
            campos extra captura el form público (más allá de los comunes).
            Si no asignas tipo, el form solo expone los campos comunes.
            No podrás desasignar un tipo si ya hay registros con él.
        </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="form-label">Tipo de lead activo</label>
            @if($availableLeadTypes->isEmpty())
                <p class="text-xs text-slate-500 italic mt-1">
                    No hay tipos de lead definidos.
                    <a href="{{ route('super-admin.lead-types.create') }}" class="underline">Crea uno</a>.
                </p>
            @else
                <select name="lead_type_id" class="form-select">
                    <option value="">— Sin tipo (solo campos comunes) —</option>
                    @foreach($availableLeadTypes as $lt)
                        <option value="{{ $lt->id }}"
                            @selected((int) $values['lead_type_id'] === $lt->id)>
                            {{ $lt->label }} ({{ count($lt->attributes_schema ?? []) }} atributos)
                        </option>
                    @endforeach
                </select>
                @error('lead_type_id') <p class="form-error">{{ $message }}</p> @enderror
            @endif
        </div>

        <div>
            <label class="form-label">Tipo de cita activo</label>
            @if($availableAppointmentTypes->isEmpty())
                <p class="text-xs text-slate-500 italic mt-1">
                    No hay tipos de cita definidos.
                    <a href="{{ route('super-admin.appointment-types.create') }}" class="underline">Crea uno</a>.
                </p>
            @else
                <select name="appointment_type_id" class="form-select">
                    <option value="">— Sin tipo (solo campos comunes) —</option>
                    @foreach($availableAppointmentTypes as $at)
                        <option value="{{ $at->id }}"
                            @selected((int) $values['appointment_type_id'] === $at->id)>
                            {{ $at->label }} ({{ count($at->attributes_schema ?? []) }} atributos)
                        </option>
                    @endforeach
                </select>
                @error('appointment_type_id') <p class="form-error">{{ $message }}</p> @enderror
            @endif
        </div>
    </div>
</div>

{{-- ── Moneda por defecto ──────────────────────────────────────────────────── --}}
<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Moneda por defecto</h3>
        <p class="form-card-section-subtitle">
            Pre-llena el selector de moneda al crear/editar precios de productos.
            El tenant puede elegir otra moneda producto por producto.
        </p>
    </div>

    <div class="max-w-xs">
        <label class="form-label">Moneda</label>
        <select name="default_currency" required class="form-select">
            @foreach($supportedCurrencies as $code)
                <option value="{{ $code }}" @selected($values['default_currency'] === $code)>{{ $code }}</option>
            @endforeach
        </select>
        @error('default_currency') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

{{-- ── Idiomas (i18n) ──────────────────────────────────────────────────────── --}}
<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Idiomas</h3>
        <p class="form-card-section-subtitle">
            Define qué idiomas puede ofrecer este tenant en su contenido y cuál es el primario.
            El primario actúa como fallback cuando el contenido no está traducido al locale pedido.
        </p>
    </div>

    <x-super-admin.locales-selector
        :supported="$values['supported_locales']"
        :default="$values['default_locale']" />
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
