<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslationPayload;
use App\Models\ProductType;
use App\Services\Media\MediaConstraints;
use App\Services\Translation\TranslationRules;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    use NormalizesTranslationPayload;

    protected function translatableFields(): array
    {
        return ['name', 'description'];
    }

    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Product::class);
    }

    /**
     * Normaliza attributes según el schema del tipo seleccionado:
     *   - multiselect ausente → array vacío.
     *   - boolean → coerced a 0/1.
     *
     * Esto evita que un checkbox de tipo boolean unchecked rompa la regla
     * `boolean`, y que un multiselect sin selección haga fallar `array`.
     */
    protected function prepareForValidation(): void
    {
        // Compat legacy: payload con `name`/`description` sueltos → `translations[primary][...]`.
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
        $type              = $this->resolveType();
        $allowedCurrencies = config('currencies.supported', ['MXN']);

        $rules = [
            // Campos traducibles. Genera translations.{locale}.{name|description}
            // con required degradado a nullable para locales no-primarios.
            ...TranslationRules::for([
                'name'        => ['required', 'string', 'max:200'],
                'description' => ['nullable', 'string', 'max:5000'],
            ]),
            'slug'                => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'sku'                 => ['nullable', 'string', 'max:80'],
            // max coincide con la columna decimal(14,2) — soporta inmuebles
            // de alto valor sin truncar. La migración 000004 amplió la columna.
            'price'               => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'currency_code'       => ['nullable', Rule::in($allowedCurrencies)],
            'product_category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'product_type_id'     => ['required', 'integer', $this->tenantTypeRule()],
            'sort_order'          => ['nullable', 'integer', 'min:0', 'max:9999'],

            // Producto: solo imágenes, máx 8 por producto, cada una hasta 10 MB.
            'media_files'   => ['nullable', 'array', 'max:'.MediaConstraints::MAX_PRODUCT_GALLERY_IMAGES],
            'media_files.*' => [
                'file',
                'mimetypes:'.implode(',', MediaConstraints::ALLOWED_IMAGE_MIMES),
                'max:'.MediaConstraints::MAX_IMAGE_SIZE_KB,
            ],

            'attributes' => ['array'],
        ];

        // Reglas dinámicas según el schema del tipo.
        if ($type) {
            foreach ($type->attributes_schema ?? [] as $def) {
                foreach ($this->buildAttributeRules($def) as $field => $rule) {
                    $rules[$field] = $rule;
                }
            }
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $files = $this->file('media_files', []);
            if (empty($files)) {
                return;
            }

            $available = MediaConstraints::tenantRemainingSlots();
            if (count($files) > $available) {
                $v->errors()->add('media_files',
                    "Estás subiendo ".count($files)." archivos pero solo te quedan {$available} slots libres en tu librería.");
            }
        });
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
            'price'               => 'precio',
            'currency_code'       => 'moneda',
            'product_category_id' => 'categoría',
            'product_type_id'     => 'tipo de producto',
            'sort_order'          => 'orden',
            'media_files'         => 'imágenes',
        ];
    }

    public function messages(): array
    {
        return [
            'media_files.max'        => 'Máximo '.MediaConstraints::MAX_PRODUCT_GALLERY_IMAGES.' imágenes por producto.',
            'media_files.*.mimetypes' => 'Solo se permiten imágenes (JPG, PNG, WebP, GIF, AVIF).',
            'media_files.*.max'       => 'Cada imagen no puede superar '.(MediaConstraints::MAX_IMAGE_SIZE_KB / 1024).' MB.',
        ];
    }

    /**
     * Closure rule: el tipo seleccionado debe estar asignado al tenant del
     * request (vía pivot tenant_product_types).
     */
    private function tenantTypeRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $tenant = app()->bound('tenant') ? app('tenant') : null;
            if (! $tenant) {
                $fail('No se pudo resolver el tenant del request.');
                return;
            }
            $assigned = $tenant->productTypes()->where('product_types.id', $value)->exists();
            if (! $assigned) {
                $fail('El tipo de producto seleccionado no está asignado a este tenant.');
            }
        };
    }

    /**
     * Construye las reglas de validación para un atributo según su definición.
     * Devuelve un array de [field => rules]. Multiselect agrega regla extra
     * para cada item del array.
     */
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

    private function resolveType(): ?ProductType
    {
        $id = $this->input('product_type_id');
        if (! $id) {
            return null;
        }

        return ProductType::find($id);
    }
}
