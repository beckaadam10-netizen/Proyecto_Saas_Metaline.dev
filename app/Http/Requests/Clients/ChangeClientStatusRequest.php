<?php

namespace App\Http\Requests\Clients;

use App\Enums\ClientStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Activación / suspensión / inactivación. Suspender o inactivar exige motivo.
 */
class ChangeClientStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('client'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ClientStatus::class)],
            'reason' => [
                'nullable',
                Rule::requiredIf(in_array($this->input('status'), [ClientStatus::Suspended->value, ClientStatus::Inactive->value], true)),
                'string',
                'max:500',
            ],
        ];
    }

    public function attributes(): array
    {
        return ClientRules::attributes();
    }

    public function messages(): array
    {
        return ['reason.required' => 'Indica el motivo para suspender o inactivar al cliente.'];
    }
}
