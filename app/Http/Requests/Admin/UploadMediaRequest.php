<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\MediaAsset::class);
    }

    public function rules(): array
    {
        return [
            'file'       => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'alt_text'   => ['nullable', 'string', 'max:255'],
            'collection' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return [
            'file'       => 'archivo',
            'alt_text'   => 'texto alternativo',
            'collection' => 'colección',
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'Solo se permiten imágenes: JPG, PNG, WebP o GIF.',
            'file.max'   => 'El archivo no puede superar 10 MB.',
        ];
    }
}
