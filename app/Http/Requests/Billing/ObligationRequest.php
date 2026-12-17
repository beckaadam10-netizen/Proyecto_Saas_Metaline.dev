<?php

namespace App\Http\Requests\Billing;

use App\Enums\Currency;
use App\Enums\ServiceType;
use App\Models\FinancialObligation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y corrección de una cuenta por cobrar. El cliente y la moneda solo se eligen al crearla.
 */
class ObligationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('obligation')
            ? $this->user()->can('update', $this->route('obligation'))
            : $this->user()->can('create', FinancialObligation::class);
    }

    public const MAX_AMOUNT = 999999999.99;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $obligation = $this->route('obligation');

        $rules = [
            'service_type' => ['required', Rule::enum(ServiceType::class)],
            'concept' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'amount' => self::amount(),
            'due_on' => ['required', 'date', 'after_or_equal:'.($obligation ? $obligation->issued_on->toDateString() : 'issued_on')],
        ];

        return $obligation ? $rules : [
            ...$rules,
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'currency' => ['required', Rule::enum(Currency::class)],
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function amount(): array
    {
        return ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:'.self::MAX_AMOUNT];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'cliente',
            'service_type' => 'tipo de servicio',
            'concept' => 'concepto',
            'description' => 'descripción',
            'currency' => 'moneda',
            'amount' => 'importe',
            'issued_on' => 'fecha de emisión',
            'due_on' => 'fecha de vencimiento',
        ];
    }

    public function messages(): array
    {
        return ['due_on.after_or_equal' => 'El vencimiento no puede ser anterior a la emisión.'];
    }
}
