<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

/**
 * Construye reglas de validación dinámicas a partir de un `attributes_schema`
 * (mismo shape que ProductType / LeadType / AppointmentType).
 *
 *   - string  → string|max:500
 *   - text    → string|max:5000
 *   - number  → numeric
 *   - boolean → boolean
 *   - date    → date
 *   - select  → Rule::in(opciones)
 *   - multiselect → array + cada item Rule::in(opciones)
 *
 * Compartido entre StoreLeadRequest, StoreAppointmentRequest, etc.
 */
trait ValidatesDynamicAttributes
{
    /**
     * @param  array<int,array<string,mixed>>  $schema
     * @return array<string,array<int,mixed>>
     */
    protected function rulesFromSchema(array $schema): array
    {
        $rules = [];
        foreach ($schema as $def) {
            foreach ($this->buildAttributeRules($def) as $field => $rule) {
                $rules[$field] = $rule;
            }
        }
        return $rules;
    }

    /**
     * Normaliza valores antes de validar:
     *   - boolean: ausente → false, cualquier truthy → true.
     *   - multiselect: ausente o no-array → [].
     *
     * Evita que un checkbox unchecked rompa `boolean` y que un multiselect
     * sin selección rompa `array`.
     *
     * @param  array<int,array<string,mixed>>  $schema
     */
    protected function normalizeAttributesAgainstSchema(array $schema): void
    {
        $attrs = $this->input('attributes', []);
        if (! is_array($attrs)) {
            $attrs = [];
        }

        foreach ($schema as $def) {
            $key = $def['key'] ?? null;
            if (! $key) continue;

            if (($def['type'] ?? null) === 'multiselect') {
                if (! isset($attrs[$key]) || ! is_array($attrs[$key])) {
                    $attrs[$key] = [];
                }
            }
            if (($def['type'] ?? null) === 'boolean') {
                $attrs[$key] = ! empty($attrs[$key]);
            }
        }

        // Drop keys que no están en el schema. Defensa server-side: si el
        // cliente manda atributos no declarados, los descartamos en silencio
        // (no fail). Mismo principio que un schema closed-world.
        $schemaKeys = collect($schema)->pluck('key')->filter()->all();
        $attrs = array_intersect_key($attrs, array_flip($schemaKeys));

        $this->merge(['attributes' => $attrs]);
    }

    /**
     * @return array<string,array<int,mixed>>
     */
    private function buildAttributeRules(array $def): array
    {
        $key = $def['key'] ?? null;
        if (! $key) return [];

        $field    = "attributes.{$key}";
        $required = ! empty($def['required']);
        $head     = $required ? 'required' : 'nullable';

        switch ($def['type'] ?? 'string') {
            case 'string':
                return [$field => [$head, 'string', 'max:500']];
            case 'text':
                return [$field => [$head, 'string', 'max:5000']];
            case 'number':
                return [$field => [$head, 'numeric']];
            case 'boolean':
                return [$field => [$head, 'boolean']];
            case 'date':
                return [$field => [$head, 'date']];
            case 'select':
                $values = collect($def['options'] ?? [])->pluck('value')->all();
                return [$field => [$head, Rule::in($values)]];
            case 'multiselect':
                $values = collect($def['options'] ?? [])->pluck('value')->all();
                return [
                    $field        => [$head, 'array'],
                    "{$field}.*"  => ['string', Rule::in($values)],
                ];
            default:
                return [];
        }
    }
}
