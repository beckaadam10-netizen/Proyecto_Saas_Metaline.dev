<?php

namespace App\Http\Requests\Subscriptions;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Datos que no cambian lo contratado: empresa, días de gracia y
 * observaciones.
 */
class UpdateSubscriptionRequest extends FormRequest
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
            'tenant_name' => ['required', 'string', 'max:120'],
            'grace_days' => ['required', 'integer', 'min:0', 'max:'.config('subscriptions.max_grace_days')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['tenant_name' => 'empresa', 'grace_days' => 'días de gracia', 'notes' => 'observaciones'];
    }
}
