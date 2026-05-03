@props(['type' => null])

@php
    $values = [
        'slug'           => old('slug', $type?->slug),
        'label'          => old('label', $type?->label),
        'singular_label' => old('singular_label', $type?->singular_label),
        'plural_label'   => old('plural_label', $type?->plural_label),
        'description'    => old('description', $type?->description),
    ];

    $existingSchema = old('attributes_schema', $type?->attributes_schema ?? []);
    $isCreate       = $type === null;
@endphp

<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Identidad</h3>
        <p class="form-card-section-subtitle">Cómo se llama y se referencia este tipo de lead.</p>
    </div>

    <div>
        <label class="form-label">
            Etiqueta <span class="required-mark">*</span>
            <span class="text-slate-400 font-normal text-xs ml-1">(nombre visible: "Lead inmobiliaria", "Solicitud asesoría")</span>
        </label>
        <input type="text" id="type-label" name="label" value="{{ $values['label'] }}" required maxlength="120" class="form-input">
        @error('label') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="form-label">
                Cómo se llama uno <span class="required-mark">*</span>
            </label>
            <input type="text" name="singular_label" value="{{ $values['singular_label'] }}" required maxlength="80"
                   placeholder="lead" class="form-input">
            <p class="form-help">Aparece en mensajes como "1 lead".</p>
            @error('singular_label') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">
                Cómo se llaman varios <span class="required-mark">*</span>
            </label>
            <input type="text" name="plural_label" value="{{ $values['plural_label'] }}" required maxlength="80"
                   placeholder="leads" class="form-input">
            <p class="form-help">Aparece en mensajes como "3 leads".</p>
            @error('plural_label') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4">
        <div class="flex items-center gap-2 mb-2">
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
            </svg>
            <h4 class="text-sm font-semibold text-slate-700">Identificador técnico (slug)</h4>
        </div>
        <input type="text" id="type-slug" name="slug" value="{{ $values['slug'] }}" required maxlength="80"
               pattern="[a-z0-9-]+" placeholder="lead-inmobiliaria" class="form-input font-mono">
        <p class="form-help">Solo minúsculas, números y guiones. Usado por seeders y backfills.</p>
        @if(! $isCreate)
            <p class="text-xs text-amber-700 mt-1.5 flex items-start gap-1">
                <svg class="w-3.5 h-3.5 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
                </svg>
                Cambiar el slug en un tipo en uso rompe seeders y backfills.
            </p>
        @endif
        @error('slug') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="form-label">Descripción interna</label>
        <textarea name="description" maxlength="5000" rows="2" class="form-textarea"
                  placeholder="Notas para el equipo super-admin (opcional).">{{ $values['description'] }}</textarea>
        @error('description') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

<x-super-admin.attributes-schema-builder
    :schema="$existingSchema"
    :supported-types="\App\Models\LeadType::SUPPORTED_ATTRIBUTE_TYPES"
    :reserved-keys="\App\Models\LeadType::RESERVED_ATTRIBUTE_KEYS"
    subtitle="Campos extra que aparecen en el form público de lead, además de los comunes (nombre, email, teléfono, mensaje, producto). Si lo dejas vacío, solo se exponen los comunes."
/>

@if($isCreate)
<script>
(function () {
    const labelInput = document.getElementById('type-label');
    const slugInput  = document.getElementById('type-slug');
    if (! labelInput || ! slugInput) return;
    let slugTouched = slugInput.value !== '';
    slugInput.addEventListener('input', () => slugTouched = true);
    labelInput.addEventListener('input', () => {
        if (slugTouched) return;
        slugInput.value = slugify(labelInput.value);
    });
    function slugify(s) {
        return (s || '').toString().toLowerCase()
            .replace(/[áàäâã]/g, 'a').replace(/[éèëê]/g, 'e').replace(/[íìïî]/g, 'i')
            .replace(/[óòöôõ]/g, 'o').replace(/[úùüû]/g, 'u').replace(/ñ/g, 'n').replace(/ç/g, 'c')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .substring(0, 80);
    }
})();
</script>
@endif
