<?php

namespace App\Http\Requests\Admin;

use App\Services\Media\MediaConstraints;
use Illuminate\Contracts\Validation\Validator;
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

            // Producto: solo imágenes, máx 8 por producto, cada una hasta 10 MB.
            'media_files'   => ['nullable', 'array', 'max:'.MediaConstraints::MAX_PRODUCT_GALLERY_IMAGES],
            'media_files.*' => [
                'file',
                'mimetypes:'.implode(',', MediaConstraints::ALLOWED_IMAGE_MIMES),
                'max:'.MediaConstraints::MAX_IMAGE_SIZE_KB,
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $files = $this->file('media_files', []);
            if (empty($files)) {
                return;
            }

            // Verifica que el batch no exceda el cap del tenant.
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
            'name'                => 'nombre',
            'description'         => 'descripción',
            'ingredients'         => 'ingredientes',
            'slug'                => 'slug',
            'sku'                 => 'SKU',
            'price'               => 'precio',
            'product_category_id' => 'categoría',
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
}
