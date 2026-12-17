<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Anular un pago confirmado por error: exige motivo y contraseña.
 */
class VoidPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reverse', $this->route('payment'));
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
