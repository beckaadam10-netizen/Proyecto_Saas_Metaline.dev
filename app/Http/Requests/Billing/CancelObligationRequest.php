<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cancelar una cuenta por cobrar exige motivo.
 */
class CancelObligationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cancel', $this->route('obligation'));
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
