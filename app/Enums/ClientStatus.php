<?php

namespace App\Enums;

enum ClientStatus: string
{
    case Prospect = 'prospecto';
    case Active = 'activo';
    case Suspended = 'suspendido';
    case Inactive = 'inactivo';

    public function label(): string
    {
        return match ($this) {
            self::Prospect => 'Prospecto',
            self::Active => 'Activo',
            self::Suspended => 'Suspendido',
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
