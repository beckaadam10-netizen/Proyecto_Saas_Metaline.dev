<?php

namespace App\Http\Requests\Subscriptions;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Consumo actual del cliente, comprobado antes de reducir un límite.
 */
class ConfirmReductionRequest extends FormRequest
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
        return ['usage' => ['required', 'numeric', 'min:0', 'max:999999999999']];
    }

    public function attributes(): array
    {
        return ['usage' => 'consumo actual'];
    }
}
