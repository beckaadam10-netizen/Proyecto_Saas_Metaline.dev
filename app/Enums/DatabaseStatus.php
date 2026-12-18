<?php

namespace App\Enums;

/**
 * Estado registrado de una base de datos: lo anota el equipo, no se mide.
 */
enum DatabaseStatus: string
{
    case Active = 'activa';
    case Maintenance = 'mantenimiento';
    case Suspended = 'suspendida';
    case Retired = 'retirada';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activa',
            self::Maintenance => 'En mantenimiento',
            self::Suspended => 'Suspendida',
            self::Retired => 'Retirada',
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
