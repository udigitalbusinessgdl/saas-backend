<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslationPayload;
use App\Models\MediaAsset;
use App\Services\Translation\TranslationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCollaboratorRequest extends FormRequest
{
    use NormalizesTranslationPayload;

    protected function translatableFields(): array
    {
        return ['bio'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTranslationPayload();
    }

    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Collaborator::class);
    }

    public function rules(): array
    {
        return [
            'full_name'      => ['required', 'string', 'max:200'],
            'role_label'     => ['required', 'string', 'max:120'],
            ...TranslationRules::for([
                'bio' => ['nullable', 'string', 'max:2000'],
            ]),
            'slug'           => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9-]+$/'],
            'photo_media_id' => ['nullable', 'integer', Rule::exists((new MediaAsset)->getTable(), 'id')],
            'email'          => ['nullable', 'email', 'max:200'],
            'phone'          => ['nullable', 'string', 'max:50'],
            'social'                 => ['nullable', 'array'],
            'social.facebook'        => ['nullable', 'string', 'url', 'max:255'],
            'social.instagram'       => ['nullable', 'string', 'url', 'max:255'],
            'social.linkedin'        => ['nullable', 'string', 'url', 'max:255'],
            'social.twitter'         => ['nullable', 'string', 'url', 'max:255'],
            'sort_order'     => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return TranslationRules::attributesFor(['bio' => 'biografía']);
    }
}
