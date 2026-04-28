@props(['type' => null, 'values' => []])

@php
    /**
     * Renderiza los atributos específicos del tipo del producto.
     * `$type` debe ser un App\Models\ProductType (o null, en cuyo caso no
     * renderiza nada — útil cuando aún no hay tipo seleccionado).
     */
    if (! $type) {
        $schema = [];
    } else {
        $schema = $type->attributes_schema ?? [];
        if (! is_array($schema)) {
            $schema = [];
        }
    }
@endphp

@if(! empty($schema))
    <div class="space-y-5">
        @foreach($schema as $def)
            @php
                $key      = $def['key']      ?? null;
                $label    = $def['label']    ?? $key;
                $kind     = $def['type']     ?? 'string';
                $required = ! empty($def['required']);
                $help     = $def['help']     ?? null;
                $options  = $def['options']  ?? [];

                // El valor existente prevalece sobre old() solo si NO hay old().
                $existing = $values[$key] ?? null;
                $current  = old("attributes.$key", $existing);
            @endphp

            @if(! $key) @continue @endif

            <div>
                <label for="attr_{{ $key }}" class="block text-sm font-medium text-slate-700 mb-1.5">
                    {{ $label }}
                    @if($required) <span class="text-red-500">*</span> @endif
                </label>

                @switch($kind)
                    @case('text')
                        <textarea id="attr_{{ $key }}" name="attributes[{{ $key }}]" rows="3"
                                  @if($required) required @endif
                                  class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                         text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                         focus:ring-indigo-500 focus:border-indigo-500 transition">{{ $current }}</textarea>
                        @break

                    @case('number')
                        <input id="attr_{{ $key }}" type="number" name="attributes[{{ $key }}]"
                               value="{{ $current }}" step="0.01"
                               @if($required) required @endif
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                      text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                      focus:ring-indigo-500 focus:border-indigo-500 transition">
                        @break

                    @case('boolean')
                        {{-- Hidden 0 + checkbox 1: si NO se marca, llega 0 al server. --}}
                        <input type="hidden" name="attributes[{{ $key }}]" value="0">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input id="attr_{{ $key }}" type="checkbox" name="attributes[{{ $key }}]" value="1"
                                   @checked(! empty($current))
                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-sm text-slate-600">Sí</span>
                        </label>
                        @break

                    @case('date')
                        <input id="attr_{{ $key }}" type="date" name="attributes[{{ $key }}]"
                               value="{{ $current }}"
                               @if($required) required @endif
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                      text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                      focus:ring-indigo-500 focus:border-indigo-500 transition">
                        @break

                    @case('select')
                        <select id="attr_{{ $key }}" name="attributes[{{ $key }}]"
                                @if($required) required @endif
                                class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                       text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                       focus:ring-indigo-500 focus:border-indigo-500 transition">
                            <option value="">— Selecciona —</option>
                            @foreach($options as $opt)
                                <option value="{{ $opt['value'] ?? '' }}"
                                        @selected((string) $current === (string) ($opt['value'] ?? ''))>
                                    {{ $opt['label'] ?? ($opt['value'] ?? '') }}
                                </option>
                            @endforeach
                        </select>
                        @break

                    @case('multiselect')
                        @php
                            $selected = is_array($current) ? array_map('strval', $current) : [];
                        @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1 rounded-lg border border-slate-200 bg-slate-50/40 p-3">
                            @foreach($options as $opt)
                                @php
                                    $val = (string) ($opt['value'] ?? '');
                                    $lbl = $opt['label'] ?? $val;
                                @endphp
                                <label class="inline-flex items-center gap-2 px-2 py-1.5 rounded-md hover:bg-white cursor-pointer">
                                    <input type="checkbox" name="attributes[{{ $key }}][]" value="{{ $val }}"
                                           @checked(in_array($val, $selected, true))
                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-sm text-slate-700">{{ $lbl }}</span>
                                </label>
                            @endforeach
                        </div>
                        @break

                    @default {{-- string --}}
                        <input id="attr_{{ $key }}" type="text" name="attributes[{{ $key }}]"
                               value="{{ $current }}" maxlength="500"
                               @if($required) required @endif
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                      text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                      focus:ring-indigo-500 focus:border-indigo-500 transition">
                @endswitch

                @if($help)
                    <p class="mt-1 text-xs text-slate-500">{{ $help }}</p>
                @endif

                @error("attributes.$key")
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
                @error("attributes.$key.*")
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
    </div>
@endif
