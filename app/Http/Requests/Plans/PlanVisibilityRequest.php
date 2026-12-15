<?php

namespace App\Http\Requests\Plans;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Publicar u ocultar un plan (solo se publica uno Activo: PlanService).
 */
class PlanVisibilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('plan'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['is_public' => ['required', 'boolean']];
    }
}
