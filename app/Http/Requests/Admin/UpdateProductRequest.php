<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    public function rules(): array
    {
        return [
            'name'                => ['required', 'string', 'max:200'],
            'description'         => ['nullable', 'string', 'max:5000'],
            'ingredients'         => ['nullable', 'string', 'max:2000'],
            'slug'                => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'sku'                 => ['nullable', 'string', 'max:80'],
            // El precio no se actualiza desde el formulario de edición general.
            // Los cambios de precio usan la pestaña Precios (/admin/products/{id}/prices).
            'product_category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'sort_order'          => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'                => 'nombre',
            'description'         => 'descripción',
            'ingredients'         => 'ingredientes',
            'slug'                => 'slug',
            'sku'                 => 'SKU',
            'product_category_id' => 'categoría',
            'sort_order'          => 'orden',
        ];
    }
}
