<?php

namespace App\Http\Requests\Billing;

use App\Enums\PaymentMethodType;
use App\Models\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un método de pago.
 */
class PaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('method')
            ? $this->user()->can('update', $this->route('method'))
            : $this->user()->can('create', PaymentMethod::class);
    }

    /** Una casilla sin marcar no se envía. */
    protected function prepareForValidation(): void
    {
        $this->merge(['requires_reference' => $this->boolean('requires_reference')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('payment_methods', 'name')->ignore($this->route('method'))],
            'type' => ['required', Rule::enum(PaymentMethodType::class)],
            'requires_reference' => ['boolean'],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'account_alias' => ['nullable', 'string', 'max:80', 'not_regex:/\d{6,}/'],
            'account_last4' => ['nullable', 'digits:4'],
            'notes' => ['nullable', 'string', 'max:255', 'not_regex:/\d{6,}/'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'type' => 'tipo',
            'bank_name' => 'banco',
            'account_alias' => 'alias de la cuenta',
            'account_last4' => 'últimos 4 dígitos',
            'notes' => 'notas',
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Ya existe un método de pago con ese nombre.',
            'account_last4.digits' => 'Escribe solo los últimos 4 dígitos.',
            'account_alias.not_regex' => 'No guardes el número de cuenta completo: usa un nombre y los últimos 4 dígitos.',
            'notes.not_regex' => 'No guardes aquí números de cuenta ni de tarjeta.',
        ];
    }
}
