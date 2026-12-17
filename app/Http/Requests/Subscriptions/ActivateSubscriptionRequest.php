<?php

namespace App\Http\Requests\Subscriptions;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Activación: inicio del servicio y respaldo del pago.
 */
class ActivateSubscriptionRequest extends FormRequest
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
            'starts_on' => ['required', 'date', 'before_or_equal:today'],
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
