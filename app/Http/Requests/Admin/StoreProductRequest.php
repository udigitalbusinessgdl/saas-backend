<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Product::class);
    }

    public function rules(): array
    {
        return [
            'name'                => ['required', 'string', 'max:200'],
            'description'         => ['nullable', 'string', 'max:5000'],
            'ingredients'         => ['nullable', 'string', 'max:2000'],
            'slug'                => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'sku'                 => ['nullable', 'string', 'max:80'],
            'price'               => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'product_category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'sort_order'          => ['nullable', 'integer', 'min:0', 'max:9999'],
            'media_files'         => ['nullable', 'array', 'max:10'],
            'media_files.*'       => ['file', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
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
            'price'               => 'precio',
            'product_category_id' => 'categoría',
            'sort_order'          => 'orden',
            'media_files'         => 'imágenes relacionadas',
        ];
    }
}
