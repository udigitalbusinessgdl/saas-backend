<?php

namespace App\Http\Requests\SuperAdmin;

use App\Models\ProductType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    /** Idéntico a StoreProductTypeRequest::prepareForValidation. */
    protected function prepareForValidation(): void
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

    public function rules(): array
    {
        $typeId = $this->route('product_type')?->id;

        return [
            // Slug editable pero no debería cambiar (afecta seeds y backfills).
            // Lo permito con nota — la UI ofrece advertencia.
            'slug'           => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/',
                                 Rule::unique('product_types', 'slug')->ignore($typeId)],
            'label'          => ['required', 'string', 'max:120'],
            'singular_label' => ['required', 'string', 'max:80'],
            'plural_label'   => ['required', 'string', 'max:80'],
            'description'    => ['nullable', 'string', 'max:5000'],

            'attributes_schema'                   => ['required', 'array', 'min:1'],
            'attributes_schema.*.key'             => ['required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9_]*$/', 'distinct'],
            'attributes_schema.*.label'           => ['required', 'string', 'max:120'],
            'attributes_schema.*.type'            => ['required', Rule::in(ProductType::SUPPORTED_ATTRIBUTE_TYPES)],
            'attributes_schema.*.required'        => ['boolean'],
            'attributes_schema.*.help'            => ['nullable', 'string', 'max:300'],
            'attributes_schema.*.group'           => ['nullable', 'string', 'max:60'],
            'attributes_schema.*.options'         => ['nullable', 'array'],
            'attributes_schema.*.options.*.value' => ['required_with:attributes_schema.*.options.*.label', 'string', 'max:60'],
            'attributes_schema.*.options.*.label' => ['required_with:attributes_schema.*.options.*.value', 'string', 'max:120'],
        ];
    }

    /** Parsea "value:label" por línea a array de objetos. */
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

    public function messages(): array
    {
        return [
            'slug.regex'                       => 'El slug solo admite minúsculas, números y guiones.',
            'attributes_schema.required'       => 'Debes definir al menos un atributo.',
            'attributes_schema.min'            => 'Debes definir al menos un atributo.',
            'attributes_schema.*.key.regex'    => 'El identificador del atributo solo admite minúsculas, números y guion bajo, y debe empezar con letra.',
            'attributes_schema.*.key.distinct' => 'Los identificadores de atributos deben ser únicos dentro del tipo.',
        ];
    }
}
