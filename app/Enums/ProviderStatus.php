<?php

namespace App\Enums;

/**
 * Un proveedor inactivo ya no se elige para servidores nuevos, pero se
 * conserva en los registros anteriores.
 */
enum ProviderStatus: string
{
    case Active = 'activo';
    case Inactive = 'inactivo';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Inactive => 'Inactivo',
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
