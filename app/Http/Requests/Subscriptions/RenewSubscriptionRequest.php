<?php

namespace App\Http\Requests\Subscriptions;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Renovación. starts_on solo se usa si estaba vencida o suspendida; en los
 * demás casos el período continúa al anterior.
 */
class RenewSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('subscription'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'expected_end' => ['required', 'date_format:Y-m-d'],
            'starts_on' => ['nullable', 'date'],
            ...BackingRules::rules($this->user()->can('authorizeUnpaid', $this->route('subscription'))),
        ];
    }

    public function attributes(): array
    {
        return ['starts_on' => 'fecha de inicio', ...BackingRules::attributes()];
    }

    public function messages(): array
    {
        return BackingRules::messages();
    }
}
