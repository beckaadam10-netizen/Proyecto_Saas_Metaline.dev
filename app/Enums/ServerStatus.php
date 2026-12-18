<?php

namespace App\Enums;

/**
 * Estado registrado a mano: no se deduce de ningún monitoreo.
 */
enum ServerStatus: string
{
    case Active = 'activo';
    case Maintenance = 'mantenimiento';
    case Suspended = 'suspendido';
    case Inactive = 'inactivo';
    case Retired = 'retirado';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Maintenance => 'En mantenimiento',
            self::Suspended => 'Suspendido',
            self::Inactive => 'Inactivo',
            self::Retired => 'Retirado',
        };
    }

    /** Puede recibir instalaciones nuevas. */
    public function isUsable(): bool
    {
        return in_array($this, [self::Active, self::Maintenance], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
