<?php

namespace App\Http\Requests\Admin;

use App\Models\MediaAsset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTestimonialRequest extends FormRequest
{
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
            'body'            => ['required', 'string', 'max:2000'],
            'avatar_media_id' => ['nullable', 'integer', Rule::exists((new MediaAsset)->getTable(), 'id')],
            'sort_order'      => ['nullable', 'integer', 'min:0'],
        ];
    }
}
