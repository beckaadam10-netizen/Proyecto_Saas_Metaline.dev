<?php

namespace App\Http\Requests\Products;

use App\Models\ProductCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de una categoría del catálogo.
 */
class ProductCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('category')
            ? $this->user()->can('update', $this->route('category'))
            : $this->user()->can('create', ProductCategory::class);
    }

    /** El slug se deriva siempre del nombre. */
    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::slug((string) $this->input('name'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:80', 'regex:/[\pL\pN]/u', Rule::unique('product_categories', 'name')->ignore($category)],
            'slug' => ['nullable', 'string', 'max:100', Rule::unique('product_categories', 'slug')->ignore($category)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Los errores del slug se muestran en el nombre, que es lo que se escribe.
     */
    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->has('slug') && ! $validator->errors()->has('name')) {
                $validator->errors()->add('name', 'Ya existe una categoría con un nombre equivalente.');
            } elseif (! $this->filled('slug') && ! $validator->errors()->has('name')) {
                $validator->errors()->add('name', 'El nombre debe contener letras o números.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'description' => 'descripción'];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Ya existe una categoría con ese nombre.',
            'name.regex' => 'El nombre debe contener letras o números.',
        ];
    }
}
