<?php

namespace App\Enums;

enum BackupType: string
{
    case Full = 'completo';
    case Incremental = 'incremental';
    case Differential = 'diferencial';
    case Database = 'base_datos';
    case Files = 'archivos';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Completo',
            self::Incremental => 'Incremental',
            self::Differential => 'Diferencial',
            self::Database => 'Base de datos',
            self::Files => 'Archivos',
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
