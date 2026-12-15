<?php

namespace App\Http\Requests\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Eliminación lógica: solo prospectos sin servicios (ClientPolicy::delete)
 * y con confirmación de la contraseña actual.
 */
class DestroyClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->route('client'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['password' => ['required', 'current_password']];
    }
}
