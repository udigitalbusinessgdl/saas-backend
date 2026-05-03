<?php

namespace App\Http\Requests\Concerns;

/**
 * Limpia el array `attributes_schema` que llega del form repeater (Blade
 * dinámico) antes de validar:
 *   - Filtra rows vacíos.
 *   - Coerce `required` a bool.
 *   - Parsea `options_text` (textarea "value:label") a array de objetos
 *     `options` para tipos select / multiselect.
 *   - Quita `options` para tipos que no las usan (string/text/number/etc.).
 *
 * Compartido por StoreProductTypeRequest, StoreLeadTypeRequest,
 * StoreAppointmentTypeRequest y sus Update equivalentes.
 */
trait PreparesAttributesSchema
{
    protected function cleanAttributesSchema(): void
    {
        $schema = $this->input('attributes_schema', []);

        $cleaned = collect(is_array($schema) ? $schema : [])
            ->filter(fn ($row) => is_array($row) && (! empty($row['key']) || ! empty($row['label'])))
            ->map(function (array $row) {
                $row['required'] = ! empty($row['required']);

                $type = $row['type'] ?? 'string';

                if (in_array($type, ['select', 'multiselect'], true)) {
                    $row['options'] = $this->parseOptionsText($row['options_text'] ?? '');
                } else {
                    unset($row['options']);
                }

                unset($row['options_text']);

                return $row;
            })
            ->values()
            ->all();

        $this->merge(['attributes_schema' => $cleaned]);
    }

    private function parseOptionsText(string $text): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_contains($line, ':')) {
                [$value, $label] = array_map('trim', explode(':', $line, 2));
            } else {
                $value = $line;
                $label = $line;
            }
            if ($value !== '' || $label !== '') {
                $out[] = ['value' => $value, 'label' => $label];
            }
        }

        return $out;
    }
}
