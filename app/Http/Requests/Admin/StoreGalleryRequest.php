<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreGalleryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Gallery::class);
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'slug'        => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9-]+$/'],
            'sort_order'  => ['nullable', 'integer', 'min:0'],
        ];
    }
}
