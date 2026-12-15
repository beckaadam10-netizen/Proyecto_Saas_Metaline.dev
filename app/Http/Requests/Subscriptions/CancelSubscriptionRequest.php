<?php

namespace App\Http\Requests\Subscriptions;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cancelación: es definitiva, por eso exige motivo y contraseña.
 */
class CancelSubscriptionRequest extends FormRequest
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
            'reason' => ['required', 'string', 'max:230'],
            'password' => ['required', 'current_password'],
        ];
    }

    public function attributes(): array
    {
        return ['reason' => 'motivo'];
    }
}
