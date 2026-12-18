<?php

namespace App\Enums;

enum RestoreKind: string
{
    case Test = 'prueba';
    case Real = 'real';

    public function label(): string
    {
        return match ($this) {
            self::Test => 'Prueba de restauración',
            self::Real => 'Restauración real',
        };
    }
}
