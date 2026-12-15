<?php

namespace App\Http\Requests\Clients;

use App\Enums\AddressType;
use App\Enums\ClientSource;
use App\Enums\ClientType;
use App\Support\Geography;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Reglas de validación compartidas del módulo de clientes.
 */
final class ClientRules
{
    /** NIT: dígitos, letras (complemento) y guiones; 5 a 20 caracteres. */
    public const TAX_ID_PATTERN = '/^[0-9A-Za-z][0-9A-Za-z-]{4,19}$/';

    /** Teléfono / WhatsApp: dígitos, espacios, +, -, paréntesis. */
    public const PHONE_PATTERN = '/^\+?[0-9][0-9\s()-]{5,28}$/';

    /**
     * Datos generales de la ficha.
     *
     * @return array<string, mixed>
     */
    public static function general(?int $ignoreClientId = null): array
    {
        return [
            'type' => ['required', Rule::enum(ClientType::class)],
            'trade_name' => ['required', 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'tax_country' => ['required', Rule::in(array_keys(Geography::COUNTRIES))],
            'tax_id' => [
                'nullable', 'string', 'max:20', 'regex:'.self::TAX_ID_PATTERN,
                // Único por país entre clientes no eliminados.
                Rule::unique('clients', 'tax_id')
                    ->where(fn ($query) => $query->where('tax_country', request('tax_country'))->whereNull('deleted_at'))
                    ->ignore($ignoreClientId),
            ],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'source' => ['nullable', Rule::enum(ClientSource::class)],
            'registered_at' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function contact(string $prefix = ''): array
    {
        return [
            $prefix.'full_name' => ['required', 'string', 'max:150'],
            $prefix.'position' => ['nullable', 'string', 'max:100'],
            $prefix.'email' => ['nullable', 'email', 'max:255'],
            $prefix.'phone' => ['nullable', 'string', 'regex:'.self::PHONE_PATTERN],
            $prefix.'whatsapp' => ['nullable', 'string', 'regex:'.self::PHONE_PATTERN],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function address(string $prefix = '', bool $required = true): array
    {
        $line = $required ? 'required' : 'nullable';

        return [
            $prefix.'line' => [$line, 'string', 'max:255'],
            $prefix.'type' => ["required_with:{$prefix}line", 'nullable', Rule::enum(AddressType::class)],
            $prefix.'country_code' => ["required_with:{$prefix}line", 'nullable', Rule::in(array_keys(Geography::COUNTRIES))],
            $prefix.'department' => [
                'nullable', 'string', 'max:100',
                // En Bolivia, el departamento debe ser uno de los 9 oficiales.
                function (string $attribute, mixed $value, Closure $fail) use ($prefix) {
                    if ($value && request($prefix ? rtrim($prefix, '.').'.country_code' : 'country_code') === 'BO'
                        && ! in_array($value, Geography::BOLIVIA_DEPARTMENTS, true)) {
                        $fail('Selecciona un departamento válido de Bolivia.');
                    }
                },
            ],
            $prefix.'city' => ['nullable', 'string', 'max:100'],
            $prefix.'reference' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Nombres legibles de los campos para los mensajes de error.
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        $contact = [
            'full_name' => 'nombre completo',
            'position' => 'cargo',
            'email' => 'correo electrónico',
            'phone' => 'teléfono',
            'whatsapp' => 'WhatsApp',
        ];
        $address = [
            'line' => 'dirección',
            'type' => 'tipo de dirección',
            'country_code' => 'país',
            'department' => 'departamento',
            'city' => 'ciudad',
            'reference' => 'referencia',
        ];

        return [
            'type' => 'tipo de cliente',
            'trade_name' => 'nombre comercial',
            'legal_name' => 'razón social',
            'tax_country' => 'país del NIT',
            'tax_id' => 'NIT',
            'website' => 'sitio web',
            'source' => 'origen',
            'registered_at' => 'fecha de registro',
            'status' => 'estado',
            'reason' => 'motivo',
            'body' => 'observación',
            ...$contact,
            ...$address,
            ...array_combine(array_map(fn ($k) => "contact.{$k}", array_keys($contact)), $contact),
            ...array_combine(array_map(fn ($k) => "address.{$k}", array_keys($address)), $address),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'tax_id.regex' => 'El NIT solo puede contener números, letras y guiones (5 a 20 caracteres).',
            'tax_id.unique' => 'Ya existe un cliente con ese NIT en el mismo país.',
            '*.regex' => 'El formato del campo :attribute no es válido.',
            'phone.regex' => 'El teléfono no tiene un formato válido.',
            'whatsapp.regex' => 'El WhatsApp no tiene un formato válido.',
            'contact.phone.regex' => 'El teléfono no tiene un formato válido.',
            'contact.whatsapp.regex' => 'El WhatsApp no tiene un formato válido.',
        ];
    }
}
