<?php

namespace App\Http\Requests\Clients;

use Illuminate\Foundation\Http\FormRequest;

class ClientAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageDetails', $this->route('client'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...ClientRules::address(),
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ClientRules::attributes();
    }
}
