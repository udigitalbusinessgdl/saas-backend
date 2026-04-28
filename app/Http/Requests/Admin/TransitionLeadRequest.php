<?php

namespace App\Http\Requests\Admin;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TransitionLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('lead'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(LeadStatus::values())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var Lead|null $lead */
            $lead = $this->route('lead');
            if (! $lead) {
                return;
            }

            $target  = LeadStatus::from((string) $this->input('status'));
            $allowed = $lead->status->allowedTransitionsFromAdmin();

            if (! in_array($target, $allowed, true)) {
                $v->errors()->add('status',
                    "Transición no permitida desde '{$lead->status->label()}' a '{$target->label()}'.");
            }
        });
    }
}
