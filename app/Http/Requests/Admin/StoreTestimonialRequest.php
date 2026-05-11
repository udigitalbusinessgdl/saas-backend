<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslationPayload;
use App\Models\MediaAsset;
use App\Services\Translation\TranslationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTestimonialRequest extends FormRequest
{
    use NormalizesTranslationPayload;

    protected function translatableFields(): array
    {
        return ['body'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTranslationPayload();
    }

    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Testimonial::class);
    }

    public function rules(): array
    {
        return [
            'customer_name'   => ['required', 'string', 'max:200'],
            'customer_title'  => ['nullable', 'string', 'max:200'],
            'rating'          => ['nullable', 'integer', 'min:1', 'max:5'],
            ...TranslationRules::for([
                'body' => ['required', 'string', 'max:2000'],
            ]),
            'avatar_media_id' => ['nullable', 'integer', Rule::exists((new MediaAsset)->getTable(), 'id')],
            'sort_order'      => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return TranslationRules::attributesFor(['body' => 'testimonio']);
    }
}
