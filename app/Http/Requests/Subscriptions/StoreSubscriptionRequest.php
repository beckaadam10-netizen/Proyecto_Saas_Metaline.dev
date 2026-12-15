<?php

namespace App\Http\Requests\Subscriptions;

use App\Enums\BillingPeriod;
use App\Http\Requests\Plans\PlanRequest;
use App\Models\Subscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Contratación. Que el plan se ofrezca y que no esté duplicada lo validan
 * los servicios, dentro de la transacción.
 */
class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Subscription::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->whereNull('deleted_at')],
            'billing_period' => ['required', Rule::enum(BillingPeriod::class)],
            'tenant_name' => ['required', 'string', 'max:120'],
            'price' => PlanRequest::amountRules('required'),
            'price_reason' => ['nullable', 'string', 'max:255'],
            'contracted_on' => ['required', 'date', 'before_or_equal:today'],
            'grace_days' => ['required', 'integer', 'min:0', 'max:'.config('subscriptions.max_grace_days')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'cliente',
            'plan_id' => 'plan',
            'billing_period' => 'período de facturación',
            'tenant_name' => 'empresa',
            'price' => 'precio acordado',
            'price_reason' => 'motivo del precio',
            'contracted_on' => 'fecha de contratación',
            'grace_days' => 'días de gracia',
            'notes' => 'observaciones',
        ];
    }
}
