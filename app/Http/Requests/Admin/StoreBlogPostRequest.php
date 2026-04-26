<?php

namespace App\Http\Requests\Admin;

use App\Models\MediaAsset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlogPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\BlogPost::class);
    }

    public function rules(): array
    {
        return [
            'title'             => ['required', 'string', 'max:200'],
            'subtitle'          => ['nullable', 'string', 'max:300'],
            'body'              => ['nullable', 'string'],
            'slug'              => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9-]+$/'],
            'featured_media_id' => ['nullable', 'integer', Rule::exists((new MediaAsset)->getTable(), 'id')],
            'meta_title'        => ['nullable', 'string', 'max:200'],
            'meta_description'  => ['nullable', 'string', 'max:500'],
        ];
    }
}
