<?php

namespace App\Http\Requests\Plans;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Eliminación lógica: solo en Borrador (PlanPolicy::delete) y con la
 * contraseña actual.
 */
class DestroyPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->route('plan'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['password' => ['required', 'current_password']];
    }
}
