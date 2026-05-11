<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslationPayload;
use App\Models\MediaAsset;
use App\Services\Translation\TranslationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlogPostRequest extends FormRequest
{
    use NormalizesTranslationPayload;

    protected function translatableFields(): array
    {
        return ['title', 'subtitle', 'body', 'meta_title', 'meta_description'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTranslationPayload();
    }

    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\BlogPost::class);
    }

    public function rules(): array
    {
        return [
            ...TranslationRules::for([
                'title'            => ['required', 'string', 'max:200'],
                'subtitle'         => ['nullable', 'string', 'max:300'],
                'body'             => ['nullable', 'string'],
                'meta_title'       => ['nullable', 'string', 'max:200'],
                'meta_description' => ['nullable', 'string', 'max:500'],
            ]),
            'slug'              => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9-]+$/'],
            'featured_media_id' => ['nullable', 'integer', Rule::exists((new MediaAsset)->getTable(), 'id')],
        ];
    }

    public function attributes(): array
    {
        return TranslationRules::attributesFor([
            'title'            => 'título',
            'subtitle'         => 'subtítulo',
            'body'             => 'cuerpo',
            'meta_title'       => 'meta título',
            'meta_description' => 'meta descripción',
        ]);
    }
}
