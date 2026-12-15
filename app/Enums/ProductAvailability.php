<?php

namespace App\Enums;

/**
 * Disponibilidad comercial. Independiente del estado, pero solo un producto
 * Activo puede estar Disponible.
 */
enum ProductAvailability: string
{
    case Unavailable = 'no_disponible';
    case ComingSoon = 'proximamente';
    case Available = 'disponible';

    public function label(): string
    {
        return match ($this) {
            self::Unavailable => 'No disponible',
            self::ComingSoon => 'Próximamente',
            self::Available => 'Disponible',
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
