<?php

namespace App\Enums;

/**
 * Uso del dominio asociado a un producto.
 */
enum DomainEnvironment: string
{
    case Production = 'produccion';
    case Staging = 'pruebas';
    case Demo = 'demo';

    public function label(): string
    {
        return match ($this) {
            self::Production => 'Producción',
            self::Staging => 'Pruebas',
            self::Demo => 'Demostración',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
