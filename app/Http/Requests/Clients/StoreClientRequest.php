<?php

namespace App\Http\Requests\Clients;

use App\Enums\ClientStatus;
use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta de cliente: datos generales + contacto principal + dirección principal (opcional).
 */
class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Client::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tax_id' => $this->filled('tax_id') ? strtoupper(trim((string) $this->input('tax_id'))) : null,
            'tax_country' => $this->input('tax_country') ?: 'BO',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...ClientRules::general(),
            // Al dar de alta, un cliente solo puede ser prospecto o activo.
            'status' => ['required', Rule::in([ClientStatus::Prospect->value, ClientStatus::Active->value])],
            'contact' => ['required', 'array'],
            ...ClientRules::contact('contact.'),
            'address' => ['nullable', 'array'],
            ...ClientRules::address('address.', required: false),
        ];
    }

    public function attributes(): array
    {
        return ClientRules::attributes();
    }

    public function messages(): array
    {
        return ClientRules::messages();
    }
}
