<?php

namespace App\Http\Requests\Subscriptions;

use App\Enums\BillingPeriod;
use App\Http\Requests\Plans\PlanRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambio de plan. Cuándo se aplica lo decide SubscriptionTermsService.
 */
class ChangePlanRequest extends FormRequest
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
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->whereNull('deleted_at')],
            'billing_period' => ['required', Rule::enum(BillingPeriod::class)],
            'price' => PlanRequest::amountRules('required'),
            'price_reason' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return [
            'plan_id' => 'plan',
            'billing_period' => 'período de facturación',
            'price' => 'precio acordado',
            'price_reason' => 'motivo del precio',
            'reason' => 'motivo',
        ];
    }
}
