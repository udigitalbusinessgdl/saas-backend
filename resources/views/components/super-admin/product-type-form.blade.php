@props(['type' => null])

@php
    $values = [
        'slug'           => old('slug', $type?->slug),
        'label'          => old('label', $type?->label),
        'singular_label' => old('singular_label', $type?->singular_label),
        'plural_label'   => old('plural_label', $type?->plural_label),
        'description'    => old('description', $type?->description),
    ];

    // Estructura del schema para el row repeater. Convertimos el array de
    // options del modelo a `options_text` ("value:label\n...") para el
    // textarea del formulario.
    $existingSchema = old('attributes_schema', $type?->attributes_schema ?? []);

    if (! is_array($existingSchema)) {
        $existingSchema = [];
    }

    $rows = [];
    foreach ($existingSchema as $row) {
        if (! is_array($row)) continue;
        $optionsText = '';
        if (in_array($row['type'] ?? '', ['select', 'multiselect'], true)) {
            // Si vino como array (BD o old() después de fail), reconstruir texto.
            if (! empty($row['options']) && is_array($row['options'])) {
                $lines = [];
                foreach ($row['options'] as $opt) {
                    if (! is_array($opt)) continue;
                    $v = $opt['value'] ?? '';
                    $l = $opt['label'] ?? '';
                    $lines[] = ($v === $l || $l === '') ? $v : ($v.':'.$l);
                }
                $optionsText = implode("\n", $lines);
            }
            // old() puede tener options_text directo del último submit.
            if (isset($row['options_text']) && is_string($row['options_text'])) {
                $optionsText = $row['options_text'];
            }
        }
        $rows[] = [
            'key'         => $row['key']      ?? '',
            'label'       => $row['label']    ?? '',
            'type'        => $row['type']     ?? 'string',
            'required'    => ! empty($row['required']),
            'help'        => $row['help']     ?? '',
            'group'       => $row['group']    ?? '',
            'options_text'=> $optionsText,
        ];
    }
    if (empty($rows)) {
        $rows[] = ['key'=>'','label'=>'','type'=>'string','required'=>false,'help'=>'','group'=>'','options_text'=>''];
    }

    $supportedTypes = \App\Models\ProductType::SUPPORTED_ATTRIBUTE_TYPES;
@endphp

{{-- ── Identidad ──────────────────────────────────────────────────────── --}}
<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Identidad</h3>
        <p class="form-card-section-subtitle">Cómo se llama y se referencia este tipo de producto.</p>
    </div>

    <div>
        <label class="form-label">
            Etiqueta <span class="required-mark">*</span>
            <span class="text-slate-400 font-normal text-xs ml-1">(nombre visible: "Pastel", "Casa", "Zapato")</span>
        </label>
        <input type="text" name="label" value="{{ $values['label'] }}" required maxlength="120" class="form-input">
        @error('label') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="form-label">
                Singular <span class="required-mark">*</span>
            </label>
            <input type="text" name="singular_label" value="{{ $values['singular_label'] }}" required maxlength="80"
                   placeholder="pastel" class="form-input">
            <p class="form-help">Cómo se nombra una unidad ("1 pastel").</p>
            @error('singular_label') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">
                Plural <span class="required-mark">*</span>
            </label>
            <input type="text" name="plural_label" value="{{ $values['plural_label'] }}" required maxlength="80"
                   placeholder="pasteles" class="form-input">
            <p class="form-help">Cómo se nombra en plural ("3 pasteles").</p>
            @error('plural_label') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label class="form-label">
            Slug <span class="required-mark">*</span>
            <span class="text-slate-400 font-normal text-xs ml-1">(identificador estable; afecta seeders y backfills)</span>
        </label>
        <input type="text" name="slug" value="{{ $values['slug'] }}" required maxlength="80"
               pattern="[a-z0-9-]+" placeholder="cake" class="form-input font-mono">
        @error('slug') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="form-label">Descripción interna</label>
        <textarea name="description" maxlength="5000" rows="2" class="form-input"
                  placeholder="Notas para el equipo super-admin (opcional).">{{ $values['description'] }}</textarea>
        @error('description') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

{{-- ── Atributos ──────────────────────────────────────────────────────── --}}
<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Atributos</h3>
        <p class="form-card-section-subtitle">
            Campos extra que aparecen en el form de producto del tenant.
            Los campos comunes (nombre, slug, sku, precio, categoría, imágenes)
            ya están en todos los productos — no los agregues aquí.
        </p>
    </div>

    @error('attributes_schema') <p class="form-error">{{ $message }}</p> @enderror

    <div id="attr-rows" class="space-y-3">
        @foreach($rows as $i => $row)
            <div data-attr-row class="rounded-lg border border-slate-200 bg-slate-50/40 p-4">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-3">
                        <label class="form-label text-xs">
                            Identificador <span class="required-mark">*</span>
                        </label>
                        <input type="text" name="attributes_schema[{{ $i }}][key]" value="{{ $row['key'] }}"
                               pattern="[a-z][a-z0-9_]*" maxlength="60"
                               placeholder="ingredients" class="form-input font-mono text-sm">
                        @error("attributes_schema.$i.key") <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label class="form-label text-xs">
                            Etiqueta <span class="required-mark">*</span>
                        </label>
                        <input type="text" name="attributes_schema[{{ $i }}][label]" value="{{ $row['label'] }}"
                               maxlength="120" placeholder="Ingredientes" class="form-input text-sm">
                        @error("attributes_schema.$i.label") <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="form-label text-xs">Tipo <span class="required-mark">*</span></label>
                        <select name="attributes_schema[{{ $i }}][type]" data-type-select class="form-select text-sm">
                            @foreach($supportedTypes as $t)
                                <option value="{{ $t }}" @selected($row['type'] === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="form-label text-xs">Grupo</label>
                        <input type="text" name="attributes_schema[{{ $i }}][group]" value="{{ $row['group'] }}"
                               maxlength="60" placeholder="composición" class="form-input text-sm">
                    </div>

                    <div class="sm:col-span-2 flex items-end gap-2">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer pb-2">
                            <input type="hidden" name="attributes_schema[{{ $i }}][required]" value="0">
                            <input type="checkbox" name="attributes_schema[{{ $i }}][required]" value="1"
                                   @checked($row['required']) class="rounded border-slate-300">
                            Obligatorio
                        </label>
                        <button type="button" data-remove-row
                                class="ml-auto text-xs text-red-600 hover:text-red-700 underline pb-2">
                            quitar
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="form-label text-xs">Ayuda</label>
                        <input type="text" name="attributes_schema[{{ $i }}][help]" value="{{ $row['help'] }}"
                               maxlength="300" placeholder="Texto de ayuda bajo el campo (opcional)" class="form-input text-sm">
                    </div>

                    <div data-options-block style="display: {{ in_array($row['type'], ['select','multiselect'], true) ? 'block' : 'none' }};">
                        <label class="form-label text-xs">
                            Opciones
                            <span class="text-slate-400 font-normal ml-1">(una por línea, formato: <code class="text-[11px]">value:Label</code>)</span>
                        </label>
                        <textarea name="attributes_schema[{{ $i }}][options_text]" rows="3"
                                  class="form-input text-sm font-mono"
                                  placeholder="gluten:Gluten&#10;lactose:Lactosa">{{ $row['options_text'] }}</textarea>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <button type="button" id="attr-add-btn"
            class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 rounded-md text-sm font-medium
                   text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 transition-colors">
        + Agregar atributo
    </button>
</div>

{{-- Template para nuevas filas (no se renderiza, se clona via JS) --}}
<template id="attr-row-template">
    <div data-attr-row class="rounded-lg border border-slate-200 bg-slate-50/40 p-4">
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-3">
                <label class="form-label text-xs">Identificador <span class="required-mark">*</span></label>
                <input type="text" data-name="key" pattern="[a-z][a-z0-9_]*" maxlength="60"
                       placeholder="ingredients" class="form-input font-mono text-sm">
            </div>
            <div class="sm:col-span-3">
                <label class="form-label text-xs">Etiqueta <span class="required-mark">*</span></label>
                <input type="text" data-name="label" maxlength="120" placeholder="Ingredientes" class="form-input text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="form-label text-xs">Tipo <span class="required-mark">*</span></label>
                <select data-name="type" data-type-select class="form-select text-sm">
                    @foreach($supportedTypes as $t)
                        <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="form-label text-xs">Grupo</label>
                <input type="text" data-name="group" maxlength="60" placeholder="composición" class="form-input text-sm">
            </div>
            <div class="sm:col-span-2 flex items-end gap-2">
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer pb-2">
                    <input type="hidden" data-name="required-hidden" value="0">
                    <input type="checkbox" data-name="required" value="1" class="rounded border-slate-300">
                    Obligatorio
                </label>
                <button type="button" data-remove-row class="ml-auto text-xs text-red-600 hover:text-red-700 underline pb-2">quitar</button>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
            <div>
                <label class="form-label text-xs">Ayuda</label>
                <input type="text" data-name="help" maxlength="300" placeholder="Texto de ayuda bajo el campo (opcional)" class="form-input text-sm">
            </div>
            <div data-options-block style="display:none;">
                <label class="form-label text-xs">Opciones <span class="text-slate-400 font-normal ml-1">(una por línea, <code class="text-[11px]">value:Label</code>)</span></label>
                <textarea data-name="options_text" rows="3" class="form-input text-sm font-mono"
                          placeholder="gluten:Gluten&#10;lactose:Lactosa"></textarea>
            </div>
        </div>
    </div>
</template>

<script>
(function () {
    const container = document.getElementById('attr-rows');
    const addBtn    = document.getElementById('attr-add-btn');
    const tpl       = document.getElementById('attr-row-template');

    function nextIndex() {
        return container.querySelectorAll('[data-attr-row]').length;
    }

    function applyNames(row, idx) {
        // Reescribe los `name` de cada input según el índice actual.
        const map = {
            'key':              `attributes_schema[${idx}][key]`,
            'label':            `attributes_schema[${idx}][label]`,
            'type':             `attributes_schema[${idx}][type]`,
            'group':            `attributes_schema[${idx}][group]`,
            'help':             `attributes_schema[${idx}][help]`,
            'required':         `attributes_schema[${idx}][required]`,
            'required-hidden':  `attributes_schema[${idx}][required]`,
            'options_text':     `attributes_schema[${idx}][options_text]`,
        };
        Object.entries(map).forEach(([dataName, name]) => {
            const el = row.querySelector(`[data-name="${dataName}"]`);
            if (el) el.setAttribute('name', name);
        });
    }

    function bindRow(row) {
        // Toggle del options textarea según select de tipo.
        const select = row.querySelector('[data-type-select]');
        const block  = row.querySelector('[data-options-block]');
        function syncOptions() {
            const t = select.value;
            block.style.display = (t === 'select' || t === 'multiselect') ? 'block' : 'none';
        }
        if (select && block) {
            select.addEventListener('change', syncOptions);
            syncOptions();
        }

        // Botón eliminar.
        const removeBtn = row.querySelector('[data-remove-row]');
        if (removeBtn) {
            removeBtn.addEventListener('click', () => {
                if (container.querySelectorAll('[data-attr-row]').length <= 1) {
                    // No permitir vaciar todo — debe haber al menos 1.
                    return;
                }
                row.remove();
                // Reindexar nombres después de eliminar.
                container.querySelectorAll('[data-attr-row]').forEach((r, i) => {
                    Array.from(r.querySelectorAll('input, select, textarea')).forEach((inp) => {
                        const m = (inp.getAttribute('name') || '').match(/^attributes_schema\[(\d+)\](.*)$/);
                        if (m) inp.setAttribute('name', `attributes_schema[${i}]${m[2]}`);
                    });
                });
            });
        }
    }

    addBtn.addEventListener('click', () => {
        const idx = nextIndex();
        const node = tpl.content.firstElementChild.cloneNode(true);
        applyNames(node, idx);
        container.appendChild(node);
        bindRow(node);
    });

    // Bindings iniciales para las filas server-rendered.
    container.querySelectorAll('[data-attr-row]').forEach(bindRow);
})();
</script>
