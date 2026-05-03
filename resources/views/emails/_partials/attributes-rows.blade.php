{{--
    Renderiza filas de tabla con los `attributes` dinámicos del registro,
    leyendo los labels del schema. Si no hay attributes o no hay schema,
    no emite nada (los `@if` antes de `@include` ya cubren el caso).

    Variables esperadas:
      - $attributes: array<string, mixed>  — los valores guardados.
      - $schema: array<int, array{key,label,type,options?}>  — el schema del tipo.
--}}
@php
    $attributes = $attributes ?? [];
    $schema     = $schema     ?? [];
@endphp
@foreach($schema as $def)
    @php
        $key = $def['key'] ?? null;
        if (! $key) continue;
        if (! array_key_exists($key, $attributes)) continue;

        $value = $attributes[$key];
        $label = $def['label'] ?? $key;
        $type  = $def['type']  ?? 'string';

        // Normaliza el valor para visualización en el correo.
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
    <tr>
        <td style="padding:10px 14px;font-size:13px;color:#64748b;width:120px;border-bottom:1px solid #e2e8f0;vertical-align:top;">{{ $label }}</td>
        <td style="padding:10px 14px;font-size:14px;color:#0f172a;border-bottom:1px solid #e2e8f0;line-height:1.5;">{{ $display }}</td>
    </tr>
@endforeach
