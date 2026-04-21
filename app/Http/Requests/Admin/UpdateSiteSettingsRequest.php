<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'phone'     => ['nullable', 'string', 'max:30'],
            'email'     => ['nullable', 'email', 'max:200'],
            'whatsapp'  => ['nullable', 'url', 'max:500'],
            'facebook'  => ['nullable', 'url', 'max:500'],
            'instagram' => ['nullable', 'url', 'max:500'],
            'tiktok'    => ['nullable', 'url', 'max:500'],
            'youtube'   => ['nullable', 'url', 'max:500'],
            'x'         => ['nullable', 'url', 'max:500'],
        ];
    }
}
