<?php

namespace App\Http\Requests\Products;

use App\Enums\DomainEnvironment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un dominio asociado al producto.
 */
class ProductDomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageDetails', $this->route('product'));
    }

    /** Dominio sin protocolo ni ruta; admite comodín (*.ejemplo.com). */
    public const DOMAIN_PATTERN = '/^(\*\.)?([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]([a-z0-9-]{0,61}[a-z0-9])$/';

    /**
     * Acepta que se pegue una URL completa y se queda solo con el dominio.
     */
    protected function prepareForValidation(): void
    {
        $domain = Str::lower(trim((string) $this->input('domain')));
        $domain = preg_replace('#^https?://#', '', $domain);

        $this->merge(['domain' => rtrim(Str::before($domain, '/'), '.')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'domain' => [
                'required', 'string', 'max:253', 'regex:'.self::DOMAIN_PATTERN,
                Rule::unique('product_domains', 'domain')->ignore($this->route('domain')),
            ],
            'environment' => ['required', Rule::enum(DomainEnvironment::class)],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['domain' => 'dominio', 'environment' => 'uso', 'notes' => 'notas'];
    }

    public function messages(): array
    {
        return [
            'domain.regex' => 'Escribe un dominio válido, como app.ejemplo.com.',
            'domain.unique' => 'Ese dominio ya está asociado a un producto (incluidos los eliminados).',
        ];
    }
}
