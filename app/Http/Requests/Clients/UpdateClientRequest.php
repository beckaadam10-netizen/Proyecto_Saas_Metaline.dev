<?php

namespace App\Http\Requests\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Edición de los datos generales. El estado se cambia con su propia acción
 * (con confirmación y motivo); contactos y direcciones, en sus pestañas.
 */
class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('client'));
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
        return ClientRules::general($this->route('client')->id);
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
