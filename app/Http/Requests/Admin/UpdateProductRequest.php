<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslationPayload;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\Translation\TranslationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    use NormalizesTranslationPayload;

    protected function translatableFields(): array
    {
        return ['name', 'description'];
    }

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    /** Normaliza i18n legacy + multiselect/boolean del schema del tipo. */
    protected function prepareForValidation(): void
    {
        $this->normalizeTranslationPayload();

        $type = $this->resolveType();
        if (! $type) {
            return;
        }

        $attrs = $this->input('attributes', []);
        if (! is_array($attrs)) {
            $attrs = [];
        }

        foreach ($type->attributes_schema ?? [] as $def) {
            $key = $def['key'] ?? null;
            if (! $key) {
                continue;
            }

            if (($def['type'] ?? null) === 'multiselect') {
                if (! isset($attrs[$key]) || ! is_array($attrs[$key])) {
                    $attrs[$key] = [];
                }
            }
            if (($def['type'] ?? null) === 'boolean') {
                $attrs[$key] = ! empty($attrs[$key]) ? true : false;
            }
        }

        $this->merge(['attributes' => $attrs]);
    }

    public function rules(): array
    {
        // El tipo NO se cambia en update — viene del producto existente.
        $type = $this->resolveType();

        $rules = [
            ...TranslationRules::for([
                'name'        => ['required', 'string', 'max:200'],
                'description' => ['nullable', 'string', 'max:5000'],
            ]),
            'slug'                => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'sku'                 => ['nullable', 'string', 'max:80'],
            // El precio no se actualiza desde el formulario de edición general.
            'product_category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'sort_order'          => ['nullable', 'integer', 'min:0', 'max:9999'],
            'attributes'          => ['array'],
        ];

        if ($type) {
            foreach ($type->attributes_schema ?? [] as $def) {
                foreach ($this->buildAttributeRules($def) as $field => $rule) {
                    $rules[$field] = $rule;
                }
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            ...TranslationRules::attributesFor([
                'name'        => 'nombre',
                'description' => 'descripción',
            ]),
            'slug'                => 'slug',
            'sku'                 => 'SKU',
            'product_category_id' => 'categoría',
            'sort_order'          => 'orden',
        ];
    }

    private function buildAttributeRules(array $def): array
    {
        $key = $def['key'] ?? null;
        if (! $key) {
            return [];
        }

        $field    = "attributes.{$key}";
        $required = ! empty($def['required']);
        $head     = $required ? 'required' : 'nullable';

        switch ($def['type'] ?? 'string') {
            case 'string':      return [$field => [$head, 'string', 'max:500']];
            case 'text':        return [$field => [$head, 'string', 'max:5000']];
            case 'number':      return [$field => [$head, 'numeric']];
            case 'boolean':     return [$field => [$head, 'boolean']];
            case 'date':        return [$field => [$head, 'date']];
            case 'select':
                $values = collect($def['options'] ?? [])->pluck('value')->all();
                return [$field => [$head, Rule::in($values)]];
            case 'multiselect':
                $values = collect($def['options'] ?? [])->pluck('value')->all();
                return [
                    $field        => [$head, 'array'],
                    "{$field}.*"  => ['string', Rule::in($values)],
                ];
            default:            return [];
        }
    }

    private function resolveType(): ?ProductType
    {
        $product = $this->route('product');

        return $product instanceof Product ? $product->productType : null;
    }
}
