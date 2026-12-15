<?php

namespace App\Support;

/**
 * Catálogos geográficos para formularios (sin dependencias externas).
 */
final class Geography
{
    public const DEFAULT_COUNTRY = 'BO';

    /** Departamentos de Bolivia. */
    public const BOLIVIA_DEPARTMENTS = [
        'Beni',
        'Chuquisaca',
        'Cochabamba',
        'La Paz',
        'Oruro',
        'Pando',
        'Potosí',
        'Santa Cruz',
        'Tarija',
    ];

    /**
     * Países habituales (ISO 3166-1 alfa-2). Bolivia primero.
     *
     * @var array<string, string>
     */
    public const COUNTRIES = [
        'BO' => 'Bolivia',
        'AR' => 'Argentina',
        'BR' => 'Brasil',
        'CL' => 'Chile',
        'CO' => 'Colombia',
        'CR' => 'Costa Rica',
        'EC' => 'Ecuador',
        'ES' => 'España',
        'US' => 'Estados Unidos',
        'GT' => 'Guatemala',
        'MX' => 'México',
        'PA' => 'Panamá',
        'PY' => 'Paraguay',
        'PE' => 'Perú',
        'DO' => 'República Dominicana',
        'UY' => 'Uruguay',
        'VE' => 'Venezuela',
    ];

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function countryOptions(): array
    {
        return array_map(
            fn (string $code, string $name) => ['value' => $code, 'label' => $name],
            array_keys(self::COUNTRIES),
            self::COUNTRIES,
        );
    }

    public static function countryName(?string $code): ?string
    {
        return $code ? (self::COUNTRIES[$code] ?? $code) : null;
    }
}
