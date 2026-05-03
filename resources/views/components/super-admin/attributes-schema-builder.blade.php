@props([
    'schema' => [],
    'supportedTypes' => [],
    'reservedKeys' => [],
    'subtitle' => 'Campos extra que aparecen en el form. Los campos comunes ya están en todos los registros — no los agregues aquí.',
])

@php
    if (! is_array($schema)) {
        $schema = [];
    }

    // Convertimos `options` (array de objetos) a `options_text` ("value:label\n...")
    // para alimentar el textarea. old() puede traer ya `options_text` directo
    // tras un fail de validación — en ese caso prevalece.
    $rows = [];
    foreach ($schema as $row) {
        if (! is_array($row)) continue;
        $optionsText = '';
        if (in_array($row['type'] ?? '', ['select', 'multiselect'], true)) {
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

    $typeLabels = [
        'string'      => 'Texto corto',
        'text'        => 'Texto largo',
        'number'      => 'Número',
        'boolean'     => 'Sí / No',
        'date'        => 'Fecha',
        'select'      => 'Selección única',
        'multiselect' => 'Selección múltiple',
    ];
@endphp

<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Atributos</h3>
        <p class="form-card-section-subtitle">{{ $subtitle }}</p>
        @if(! empty($reservedKeys))
            <p class="form-card-section-subtitle text-xs text-slate-400 mt-1">
                Identificadores reservados (no usar):
                <code class="font-mono text-[11px]">{{ implode(', ', $reservedKeys) }}</code>
            </p>
        @endif
    </div>

    @error('attributes_schema') <p class="form-error">{{ $message }}</p> @enderror

    <div id="attr-rows" class="space-y-3">
        @foreach($rows as $i => $row)
            <div data-attr-row class="rounded-lg border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="flex items-stretch border-b border-slate-100 bg-slate-50/50">
                    <div class="flex flex-col border-r border-slate-100 shrink-0">
                        <button type="button" data-row-up class="px-2 py-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors" title="Subir">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5"/>
                            </svg>
                        </button>
                        <button type="button" data-row-down class="px-2 py-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors border-t border-slate-100" title="Bajar">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                            </svg>
                        </button>
                    </div>

                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-12 gap-2 p-3">
                        <div class="sm:col-span-3">
                            <label class="form-label text-[11px] mb-0.5">Identificador <span class="required-mark">*</span></label>
                            <input type="text" name="attributes_schema[{{ $i }}][key]" value="{{ $row['key'] }}"
                                   pattern="[a-z][a-z0-9_]*" maxlength="60"
                                   placeholder="key" class="form-input font-mono text-sm">
                            @error("attributes_schema.$i.key") <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-4">
                            <label class="form-label text-[11px] mb-0.5">Etiqueta <span class="required-mark">*</span></label>
                            <input type="text" name="attributes_schema[{{ $i }}][label]" value="{{ $row['label'] }}"
                                   maxlength="120" placeholder="Etiqueta visible" class="form-input text-sm">
                            @error("attributes_schema.$i.label") <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-3">
                            <label class="form-label text-[11px] mb-0.5">Tipo <span class="required-mark">*</span></label>
                            <select name="attributes_schema[{{ $i }}][type]" data-type-select class="form-select text-sm">
                                @foreach($supportedTypes as $t)
                                    <option value="{{ $t }}" @selected($row['type'] === $t)>{{ $typeLabels[$t] ?? $t }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2 flex items-end pb-0.5">
                            <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full border text-xs cursor-pointer transition-colors w-full justify-center
                                          border-slate-300 text-slate-600 hover:bg-slate-50
                                          has-[:checked]:bg-violet-50 has-[:checked]:border-violet-300 has-[:checked]:text-violet-700">
                                <input type="hidden" name="attributes_schema[{{ $i }}][required]" value="0">
                                <input type="checkbox" name="attributes_schema[{{ $i }}][required]" value="1"
                                       @checked($row['required']) class="rounded border-slate-300 text-violet-600 focus:ring-violet-500/30">
                                Obligatorio
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center gap-0.5 px-2 border-l border-slate-100 shrink-0">
                        <button type="button" data-row-duplicate class="row-action row-action--info" title="Duplicar atributo">
                            <svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m11.25 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75"/>
                            </svg>
                        </button>
                        <button type="button" data-remove-row class="row-action row-action--danger" title="Quitar atributo">
                            <svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="p-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="form-label text-xs">Grupo</label>
                        <input type="text" name="attributes_schema[{{ $i }}][group]" value="{{ $row['group'] }}"
                               maxlength="60" placeholder="(opcional)" list="attr-groups" data-group-input
                               class="form-input text-sm">
                        <p class="form-help text-[11px]">Para agrupar atributos relacionados (opcional).</p>
                    </div>
                    <div>
                        <label class="form-label text-xs">Texto de ayuda</label>
                        <input type="text" name="attributes_schema[{{ $i }}][help]" value="{{ $row['help'] }}"
                               maxlength="300" placeholder="Aparece bajo el campo en el form" class="form-input text-sm">
                    </div>
                </div>

                <div data-options-block class="px-3 pb-3"
                     style="display: {{ in_array($row['type'], ['select','multiselect'], true) ? 'block' : 'none' }};">
                    <label class="form-label text-xs">
                        Opciones
                        <span class="text-slate-400 font-normal ml-1">una por línea, formato <code class="text-[11px]">value:Label</code></span>
                    </label>
                    <textarea name="attributes_schema[{{ $i }}][options_text]" rows="3"
                              class="form-textarea text-sm font-mono"
                              placeholder="value1:Etiqueta 1&#10;value2:Etiqueta 2">{{ $row['options_text'] }}</textarea>
                    <p data-options-warning class="text-xs text-amber-600 mt-1.5 flex items-center gap-1"
                       style="display: {{ in_array($row['type'], ['select','multiselect'], true) && trim($row['options_text']) === '' ? 'flex' : 'none' }};">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
                        </svg>
                        Este tipo necesita al menos una opción.
                    </p>
                </div>
            </div>
        @endforeach

        <div data-empty-state class="rounded-lg border-2 border-dashed border-slate-200 p-8 text-center"
             style="display: {{ empty($rows) ? 'block' : 'none' }};">
            <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-sm text-slate-500">Aún no hay atributos definidos.</p>
            <p class="text-xs text-slate-400 mt-1">Si lo dejas vacío, el form solo expone los campos comunes.</p>
        </div>
    </div>

    <datalist id="attr-groups"></datalist>

    <button type="button" id="attr-add-btn"
            class="mt-3 w-full rounded-lg border-2 border-dashed border-slate-300 hover:border-violet-400 hover:bg-violet-50/30
                   px-4 py-3 text-sm font-medium text-slate-600 hover:text-violet-700 transition-colors
                   inline-flex items-center justify-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
        </svg>
        Agregar atributo
    </button>
</div>

<template id="attr-row-template">
    <div data-attr-row class="rounded-lg border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="flex items-stretch border-b border-slate-100 bg-slate-50/50">
            <div class="flex flex-col border-r border-slate-100 shrink-0">
                <button type="button" data-row-up class="px-2 py-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors" title="Subir">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5"/>
                    </svg>
                </button>
                <button type="button" data-row-down class="px-2 py-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors border-t border-slate-100" title="Bajar">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                    </svg>
                </button>
            </div>

            <div class="flex-1 grid grid-cols-1 sm:grid-cols-12 gap-2 p-3">
                <div class="sm:col-span-3">
                    <label class="form-label text-[11px] mb-0.5">Identificador <span class="required-mark">*</span></label>
                    <input type="text" data-name="key" pattern="[a-z][a-z0-9_]*" maxlength="60"
                           placeholder="key" class="form-input font-mono text-sm">
                </div>
                <div class="sm:col-span-4">
                    <label class="form-label text-[11px] mb-0.5">Etiqueta <span class="required-mark">*</span></label>
                    <input type="text" data-name="label" maxlength="120" placeholder="Etiqueta visible" class="form-input text-sm">
                </div>
                <div class="sm:col-span-3">
                    <label class="form-label text-[11px] mb-0.5">Tipo <span class="required-mark">*</span></label>
                    <select data-name="type" data-type-select class="form-select text-sm">
                        @foreach($supportedTypes as $t)
                            <option value="{{ $t }}">{{ $typeLabels[$t] ?? $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 flex items-end pb-0.5">
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full border text-xs cursor-pointer transition-colors w-full justify-center
                                  border-slate-300 text-slate-600 hover:bg-slate-50
                                  has-[:checked]:bg-violet-50 has-[:checked]:border-violet-300 has-[:checked]:text-violet-700">
                        <input type="hidden" data-name="required-hidden" value="0">
                        <input type="checkbox" data-name="required" value="1" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500/30">
                        Obligatorio
                    </label>
                </div>
            </div>

            <div class="flex items-center gap-0.5 px-2 border-l border-slate-100 shrink-0">
                <button type="button" data-row-duplicate class="row-action row-action--info" title="Duplicar atributo">
                    <svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m11.25 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75"/>
                    </svg>
                </button>
                <button type="button" data-remove-row class="row-action row-action--danger" title="Quitar atributo">
                    <svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="p-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="form-label text-xs">Grupo</label>
                <input type="text" data-name="group" maxlength="60" placeholder="(opcional)"
                       list="attr-groups" data-group-input class="form-input text-sm">
                <p class="form-help text-[11px]">Para agrupar atributos relacionados (opcional).</p>
            </div>
            <div>
                <label class="form-label text-xs">Texto de ayuda</label>
                <input type="text" data-name="help" maxlength="300"
                       placeholder="Aparece bajo el campo en el form" class="form-input text-sm">
            </div>
        </div>

        <div data-options-block class="px-3 pb-3" style="display: none;">
            <label class="form-label text-xs">
                Opciones
                <span class="text-slate-400 font-normal ml-1">una por línea, formato <code class="text-[11px]">value:Label</code></span>
            </label>
            <textarea data-name="options_text" rows="3" class="form-textarea text-sm font-mono"
                      placeholder="value1:Etiqueta 1&#10;value2:Etiqueta 2"></textarea>
            <p data-options-warning class="text-xs text-amber-600 mt-1.5 flex items-center gap-1" style="display: none;">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
                </svg>
                Este tipo necesita al menos una opción.
            </p>
        </div>
    </div>
</template>

<script>
(function () {
    const container  = document.getElementById('attr-rows');
    const addBtn     = document.getElementById('attr-add-btn');
    const tpl        = document.getElementById('attr-row-template');
    if (! container || ! addBtn || ! tpl) return;

    const emptyState = container.querySelector('[data-empty-state]');
    const datalist   = document.getElementById('attr-groups');

    function rows() {
        return Array.from(container.querySelectorAll('[data-attr-row]'));
    }

    function reindex() {
        rows().forEach((r, i) => {
            Array.from(r.querySelectorAll('input, select, textarea')).forEach((inp) => {
                const name = inp.getAttribute('name');
                if (! name) return;
                const m = name.match(/^attributes_schema\[(\d+)\](.*)$/);
                if (m) inp.setAttribute('name', `attributes_schema[${i}]${m[2]}`);
            });
        });
        toggleEmptyState();
    }

    function toggleEmptyState() {
        if (emptyState) {
            emptyState.style.display = rows().length === 0 ? 'block' : 'none';
        }
    }

    function applyNames(row, idx) {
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

    function syncGroupsDatalist() {
        const groups = new Set();
        container.querySelectorAll('[data-group-input]').forEach((inp) => {
            const v = (inp.value || '').trim();
            if (v) groups.add(v);
        });
        if (! datalist) return;
        datalist.innerHTML = '';
        groups.forEach((g) => {
            const opt = document.createElement('option');
            opt.value = g;
            datalist.appendChild(opt);
        });
    }

    function syncOptionsBlock(row) {
        const select = row.querySelector('[data-type-select]');
        const block  = row.querySelector('[data-options-block]');
        const warn   = row.querySelector('[data-options-warning]');
        const ta     = row.querySelector('textarea[data-name="options_text"], textarea[name$="[options_text]"]');
        if (! select || ! block) return;
        const t = select.value;
        const isOptionType = t === 'select' || t === 'multiselect';
        block.style.display = isOptionType ? 'block' : 'none';
        if (warn && ta) {
            warn.style.display = (isOptionType && ta.value.trim() === '') ? 'flex' : 'none';
        }
    }

    function bindRow(row) {
        const select = row.querySelector('[data-type-select]');
        const ta     = row.querySelector('textarea[name$="[options_text]"], textarea[data-name="options_text"]');
        if (select) select.addEventListener('change', () => syncOptionsBlock(row));
        if (ta)     ta.addEventListener('input', () => syncOptionsBlock(row));
        syncOptionsBlock(row);

        const groupInput = row.querySelector('[data-group-input]');
        if (groupInput) groupInput.addEventListener('input', syncGroupsDatalist);

        const removeBtn = row.querySelector('[data-remove-row]');
        if (removeBtn) {
            removeBtn.addEventListener('click', () => {
                row.remove();
                reindex();
                syncGroupsDatalist();
            });
        }

        const upBtn = row.querySelector('[data-row-up]');
        if (upBtn) {
            upBtn.addEventListener('click', () => {
                const prev = row.previousElementSibling;
                if (prev && prev.matches('[data-attr-row]')) {
                    container.insertBefore(row, prev);
                    reindex();
                }
            });
        }

        const downBtn = row.querySelector('[data-row-down]');
        if (downBtn) {
            downBtn.addEventListener('click', () => {
                const next = row.nextElementSibling;
                if (next && next.matches('[data-attr-row]')) {
                    container.insertBefore(next, row);
                    reindex();
                }
            });
        }

        const dupBtn = row.querySelector('[data-row-duplicate]');
        if (dupBtn) {
            dupBtn.addEventListener('click', () => {
                const clone = cloneRowWithValues(row);
                row.parentNode.insertBefore(clone, row.nextSibling);
                bindRow(clone);
                reindex();
                syncGroupsDatalist();
            });
        }
    }

    function cloneRowWithValues(row) {
        const clone = row.cloneNode(true);
        const origInputs  = row.querySelectorAll('input, select, textarea');
        const cloneInputs = clone.querySelectorAll('input, select, textarea');
        origInputs.forEach((inp, i) => {
            const cinp = cloneInputs[i];
            if (! cinp) return;
            if (inp.type === 'checkbox' || inp.type === 'radio') {
                cinp.checked = inp.checked;
            } else {
                cinp.value = inp.value;
            }
        });
        return clone;
    }

    addBtn.addEventListener('click', () => {
        const node = tpl.content.firstElementChild.cloneNode(true);
        applyNames(node, rows().length);
        container.appendChild(node);
        bindRow(node);
        reindex();
        const firstInput = node.querySelector('input[name$="[key]"]');
        if (firstInput) firstInput.focus();
    });

    rows().forEach(bindRow);
    syncGroupsDatalist();
    toggleEmptyState();
})();
</script>
