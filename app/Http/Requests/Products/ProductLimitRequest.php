<?php

namespace App\Http\Requests\Products;

use App\Enums\LimitValueType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un límite de uso del producto.
 */
class ProductLimitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageDetails', $this->route('product'));
    }

    /**
     * Una casilla sin marcar no se envía: equivale a "no admite ilimitado".
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['allows_unlimited' => $this->boolean('allows_unlimited')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:80',
                Rule::unique('product_limits', 'name')
                    ->where('product_id', $this->route('product')->id)
                    ->ignore($this->route('limit')),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'value_type' => ['required', Rule::enum(LimitValueType::class)],
            // "usuarios", "GB"… Un número solo suele ser la cantidad, que va en el plan.
            'unit' => ['required', 'string', 'max:40', 'not_regex:/^[\d\s.,]+$/'],
            'allows_unlimited' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'value_type' => 'tipo de valor',
            'unit' => 'unidad de medida',
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Este producto ya tiene un límite con ese nombre.',
            'unit.not_regex' => 'Escribe la unidad (usuarios, GB…), no la cantidad: esa se indica en cada plan.',
        ];
    }
}
