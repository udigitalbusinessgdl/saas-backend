<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AddGalleryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageItems', $this->route('gallery'));
    }

    public function rules(): array
    {
        return [
            'media_asset_id' => ['required', 'integer', 'exists:media_assets,id'],
            'caption'        => ['nullable', 'string', 'max:500'],
            'sort_order'     => ['nullable', 'integer', 'min:0'],
        ];
    }
}
