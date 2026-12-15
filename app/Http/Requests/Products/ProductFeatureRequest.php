<?php

namespace App\Http\Requests\Products;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de una funcionalidad. El nombre no se repite dentro del módulo.
 */
class ProductFeatureRequest extends FormRequest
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
                'required', 'string', 'max:120',
                Rule::unique('product_features', 'name')
                    ->where('module_id', $this->route('module')->id)
                    ->ignore($this->route('feature')),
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
        return ['name.unique' => 'Este módulo ya tiene una funcionalidad con ese nombre.'];
    }
}
