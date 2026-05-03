{{--
    Card admin con la lista de atributos dinámicos del registro, leyendo
    labels y opciones desde el schema. Renderiza nada si no hay schema o
    no hay attributes.

    Variables esperadas:
      - $attributes: array<string, mixed>
      - $schema: array<int, array{key,label,type,options?,group?}>
      - $title: string (opcional, default "Información adicional")
--}}
@php
    $attributes = $attributes ?? [];
    $schema     = $schema     ?? [];
    $title      = $title      ?? 'Información adicional';

    // Filtramos definiciones que tienen valor en el registro. No mostrar
    // claves del schema que no fueron capturadas (puede pasar si el schema
    // se editó después de crear el registro).
    $entries = collect($schema)
        ->filter(function ($def) use ($attributes) {
            $key = $def['key'] ?? null;
            return $key && array_key_exists($key, $attributes);
        })
        ->values();
@endphp

@if($entries->isNotEmpty())
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">{{ $title }}</h3>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
            @foreach($entries as $def)
                @php
                    $key   = $def['key'];
                    $label = $def['label'] ?? $key;
                    $type  = $def['type']  ?? 'string';
                    $value = $attributes[$key];

                    if ($type === 'boolean') {
                        $display = $value ? 'Sí' : 'No';
                    } elseif ($type === 'multiselect') {
                        $opts = collect($def['options'] ?? [])->keyBy('value');
                        $display = collect(is_array($value) ? $value : [])
                            ->map(fn ($v) => $opts[$v]['label'] ?? (string) $v)
                            ->join(', ');
                    } elseif ($type === 'select') {
                        $opts = collect($def['options'] ?? [])->keyBy('value');
                        $display = $opts[$value]['label'] ?? (string) $value;
                    } elseif ($value === null || $value === '' || (is_array($value) && empty($value))) {
                        $display = '—';
                    } else {
                        $display = (string) $value;
                    }
                @endphp
                <div class="@if($type === 'text') sm:col-span-2 @endif">
                    <dt class="text-xs font-medium text-slate-500">{{ $label }}</dt>
                    <dd class="text-sm text-slate-800 mt-0.5 whitespace-pre-line">{{ $display }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
@endif
