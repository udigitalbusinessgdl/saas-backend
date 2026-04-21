<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\ProductCategory::class);
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'slug'        => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'sort_order'  => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'        => 'nombre',
            'description' => 'descripción',
            'slug'        => 'slug',
            'sort_order'  => 'orden',
        ];
    }
}
