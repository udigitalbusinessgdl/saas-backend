<?php

namespace App\Http\Requests\Admin;

use App\Models\Promotion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('promotion'));
    }

    public function rules(): array
    {
        $promotionId = $this->route('promotion')?->id;

        return [
            'title'        => ['required', 'string', 'max:200'],
            'subtitle'     => ['nullable', 'string', 'max:300'],
            'description'  => ['nullable', 'string', 'max:5000'],

            'slug'     => [
                'nullable', 'string', 'max:160',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('promotions', 'slug')->ignore($promotionId),
            ],
            'priority' => ['nullable', 'integer', 'min:0', 'max:255'],
            'kind'     => ['nullable', 'string', 'max:50'],

            'cta_url'      => ['nullable', 'url', 'max:500'],
            'button_label' => ['nullable', 'string', 'max:100'],

            'start_at' => ['nullable', 'date'],
            'end_at'   => ['nullable', 'date', Rule::when(
                $this->filled('start_at'),
                ['after:start_at'],
            )],

            'media_id' => [
                'nullable',
                'integer',
                Rule::exists('media_assets', 'id')->whereNull('deleted_at'),
            ],

            'product_ids'   => ['nullable', 'array'],
            'product_ids.*' => [
                'integer',
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'title'        => 'título',
            'subtitle'     => 'subtítulo',
            'description'  => 'descripción',
            'slug'         => 'slug',
            'priority'     => 'prioridad',
            'kind'         => 'tipo',
            'cta_url'      => 'URL del enlace',
            'button_label' => 'texto del botón',
            'start_at'     => 'inicio de vigencia',
            'end_at'       => 'fin de vigencia',
            'media_id'     => 'imagen/media',
            'product_ids'  => 'productos vinculados',
        ];
    }
}
