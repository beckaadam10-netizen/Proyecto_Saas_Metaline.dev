<?php

namespace App\Http\Requests\Plans;

use App\Enums\LimitValueType;
use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\ProductLimit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cantidades de los límites de un plan. Las reglas se generan a partir de
 * los límites definidos en el producto: no hay ninguno fijo en el código.
 */
class PlanLimitsRequest extends FormRequest
{
    /** @var Collection<int, ProductLimit>|null */
    private ?Collection $productLimits = null;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('plan'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $required = $this->plan()->status !== PlanStatus::Draft;
        $rules = ['limits' => ['present', 'array']];

        foreach ($this->productLimits() as $limit) {
            $unlimited = $this->boolean("limits.{$limit->id}.is_unlimited");

            $rules["limits.{$limit->id}.is_unlimited"] = [
                'sometimes', 'boolean',
                ...($limit->allows_unlimited ? [] : ['declined']),
            ];
            $rules["limits.{$limit->id}.value"] = [
                'nullable',
                Rule::requiredIf($required && ! $unlimited),
                'numeric',
                $limit->value_type === LimitValueType::Integer ? 'integer' : 'decimal:0,2',
                'min:0',
                'max:999999999999',
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return $this->productLimits()
            ->flatMap(fn (ProductLimit $limit) => [
                "limits.{$limit->id}.value" => $limit->name,
                "limits.{$limit->id}.is_unlimited" => $limit->name,
            ])
            ->all();
    }

    public function messages(): array
    {
        return [
            'limits.*.is_unlimited.declined' => 'Este límite no admite “ilimitado”.',
            'limits.*.value.integer' => 'Escribe un número entero.',
            'limits.*.value.decimal' => 'Usa como máximo 2 decimales.',
        ];
    }

    private function plan(): Plan
    {
        return $this->route('plan');
    }

    /**
     * @return Collection<int, ProductLimit>
     */
    private function productLimits(): Collection
    {
        return $this->productLimits ??= $this->plan()->product->limits()->get();
    }
}
