<?php

namespace App\Http\Requests\Subscriptions;

use App\Http\Requests\Plans\PlanRequest;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Cambio del precio acordado, conservando las demás condiciones.
 */
class ChangePriceRequest extends FormRequest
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
            'price' => PlanRequest::amountRules('required'),
            'reason' => ['required', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['price' => 'precio acordado', 'reason' => 'motivo'];
    }
}
