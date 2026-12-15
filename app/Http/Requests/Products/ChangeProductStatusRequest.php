<?php

namespace App\Http\Requests\Products;

use App\Enums\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambio de estado. Pasar a mantenimiento o retirar exige motivo; las transiciones y requisitos los valida ProductService.
 */
class ChangeProductStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('product'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $needsReason = ProductStatus::tryFrom((string) $this->string('status'))?->requiresReason() ?? false;

        return [
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'reason' => ['nullable', Rule::requiredIf($needsReason), 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['status' => 'estado', 'reason' => 'motivo'];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Indica el motivo del cambio de estado.'];
    }
}
