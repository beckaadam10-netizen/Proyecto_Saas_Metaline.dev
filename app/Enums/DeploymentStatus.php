<?php

namespace App\Enums;

/**
 * Estado de una instalación.
 */
enum DeploymentStatus: string
{
    case Active = 'activo';
    case Failed = 'fallido';
    case Retired = 'retirado';
    case Replaced = 'reemplazado';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Failed => 'Fallido',
            self::Retired => 'Retirado',
            self::Replaced => 'Reemplazado',
        };
    }

    /**
     * "Reemplazado" lo pone el sistema al instalar otra versión.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], [self::Active, self::Failed, self::Retired]);
    }
}
