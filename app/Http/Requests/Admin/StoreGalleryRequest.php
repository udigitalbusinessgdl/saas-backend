<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslationPayload;
use App\Services\Translation\TranslationRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreGalleryRequest extends FormRequest
{
    use NormalizesTranslationPayload;

    protected function translatableFields(): array
    {
        return ['name', 'description'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTranslationPayload();
    }

    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Gallery::class);
    }

    public function rules(): array
    {
        return [
            ...TranslationRules::for([
                'name'        => ['required', 'string', 'max:200'],
                'description' => ['nullable', 'string', 'max:2000'],
            ]),
            'slug'        => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9-]+$/'],
            'sort_order'  => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return TranslationRules::attributesFor([
            'name'        => 'nombre',
            'description' => 'descripción',
        ]);
    }
}
