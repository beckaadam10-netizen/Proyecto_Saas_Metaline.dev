<?php

namespace App\Http\Requests\Subscriptions;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Operaciones que exigen motivo (suspender).
 */
class SubscriptionReasonRequest extends FormRequest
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
        return ['reason' => ['required', 'string', 'max:230']];
    }

    public function attributes(): array
    {
        return ['reason' => 'motivo'];
    }
}
