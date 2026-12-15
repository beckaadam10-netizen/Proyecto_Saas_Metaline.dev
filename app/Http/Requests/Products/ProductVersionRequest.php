<?php

namespace App\Http\Requests\Products;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de una versión del producto.
 */
class ProductVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageDetails', $this->route('product'));
    }

    /** Numeración tipo 1.0.0, con sufijo opcional (1.0.0-beta.1). */
    public const NUMBER_PATTERN = '/^\d{1,5}(\.\d{1,5}){1,3}(-[0-9A-Za-z.-]{1,15})?$/';

    protected function prepareForValidation(): void
    {
        $this->merge([
            'number' => ltrim(trim((string) $this->input('number')), 'vV'),
            'notes' => $this->filled('notes') ? str_replace("\r\n", "\n", (string) $this->input('notes')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'number' => [
                'required', 'string', 'max:40', 'regex:'.self::NUMBER_PATTERN,
                Rule::unique('product_versions', 'number')
                    ->where('product_id', $this->route('product')->id)
                    ->ignore($this->route('version')),
            ],
            'released_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_current' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['number' => 'número de versión', 'released_at' => 'fecha de publicación', 'notes' => 'notas'];
    }

    public function messages(): array
    {
        return [
            'number.regex' => 'Usa un número como 1.0.0 o 1.0.0-beta.1.',
            'number.unique' => 'Este producto ya tiene registrada esa versión.',
        ];
    }
}
