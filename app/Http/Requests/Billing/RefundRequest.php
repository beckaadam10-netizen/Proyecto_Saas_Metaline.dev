<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Reembolso parcial o total: exige motivo y contraseña.
 */
class RefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reverse', $this->route('payment'));
    }

    /**
     * "credito" es el saldo a favor; cualquier otro valor, una distribución.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('allocation_id') === 'credito') {
            $this->merge(['allocation_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'submission_id' => ['required', 'uuid'],
            'allocation_id' => ['present', 'nullable', 'integer'],
            'payment_method_id' => ['required', 'integer', Rule::exists('payment_methods', 'id')->where('is_active', true)],
            'amount' => ObligationRequest::amount(),
            'refunded_on' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:100'],
            'reason' => ['required', 'string', 'max:230'],
            'password' => ['required', 'current_password'],
        ];
    }

    public function attributes(): array
    {
        return [
            'allocation_id' => 'origen del reembolso',
            'payment_method_id' => 'método de pago',
            'amount' => 'importe',
            'refunded_on' => 'fecha del reembolso',
            'reference' => 'referencia',
            'reason' => 'motivo',
        ];
    }
}
