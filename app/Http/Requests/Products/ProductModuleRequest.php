<?php

namespace App\Http\Requests\Products;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un módulo. El nombre no se repite dentro del producto.
 */
class ProductModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageDetails', $this->route('product'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:80',
                Rule::unique('product_modules', 'name')
                    ->where('product_id', $this->route('product')->id)
                    ->ignore($this->route('module')),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'description' => 'descripción'];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Este producto ya tiene un módulo con ese nombre.'];
    }
}
