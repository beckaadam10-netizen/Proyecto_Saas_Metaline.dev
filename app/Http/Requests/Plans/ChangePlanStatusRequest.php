<?php

namespace App\Http\Requests\Plans;

use App\Enums\PlanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Activar o desactivar un plan. Desactivar exige motivo; la transición y los
 * requisitos los valida PlanService.
 */
class ChangePlanStatusRequest extends FormRequest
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
        return [
            'status' => ['required', Rule::enum(PlanStatus::class)],
            'reason' => ['nullable', Rule::requiredIf($this->input('status') === PlanStatus::Inactive->value), 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['status' => 'estado', 'reason' => 'motivo'];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Indica el motivo para desactivar el plan.'];
    }
}
