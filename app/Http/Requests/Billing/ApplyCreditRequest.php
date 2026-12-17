<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Aplicar el saldo a favor de un pago a otras cuentas.
 */
class ApplyCreditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('payment'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return PaymentRequest::allocationRules();
    }

    public function attributes(): array
    {
        return ['allocations.*' => 'importe aplicado'];
    }
}
