<?php

namespace App\Http\Requests\Subscriptions;

use App\Enums\LimitValueType;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Límites acordados para esta suscripción. Las reglas salen de los límites
 * que tiene contratados.
 */
class AdjustLimitsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('subscription'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'limits' => ['required', 'array'],
            'reason' => ['required', 'string', 'max:200'],
        ];

        foreach ($this->route('subscription')->limits as $limit) {
            $rules["limits.{$limit->key}.is_unlimited"] = ['required', 'boolean'];
            $rules["limits.{$limit->key}.value"] = [
                'nullable',
                "required_if:limits.{$limit->key}.is_unlimited,false,0",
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
        return [
            'reason' => 'motivo',
            ...$this->route('subscription')->limits->mapWithKeys(fn ($limit) => ["limits.{$limit->key}.value" => $limit->name])->all(),
        ];
    }

    /**
     * @return array<string, array{is_unlimited: bool, value: string|null}>
     */
    public function limits(): array
    {
        return array_map(fn (array $limit) => [
            'is_unlimited' => (bool) $limit['is_unlimited'],
            'value' => isset($limit['value']) ? (string) $limit['value'] : null,
        ], $this->validated('limits'));
    }

    public function messages(): array
    {
        return ['limits.*.value.required_if' => 'Indica la cantidad o marca “ilimitado”.'];
    }
}
