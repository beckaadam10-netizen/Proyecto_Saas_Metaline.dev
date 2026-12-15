<?php

namespace App\Http\Requests\Plans;

use App\Enums\BillingPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar el precio de un período. La moneda es siempre la del plan.
 */
class PlanPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('plan'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'billing_period' => ['required', Rule::enum(BillingPeriod::class)],
            'amount' => PlanRequest::amountRules('required'),
            'reason' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['billing_period' => 'período', 'amount' => 'precio', 'reason' => 'motivo'];
    }
}
