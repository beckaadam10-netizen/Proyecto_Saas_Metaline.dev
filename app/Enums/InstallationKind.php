<?php

namespace App\Enums;

enum InstallationKind: string
{
    case Saas = 'saas';
    case Custom = 'a_medida';

    public function label(): string
    {
        return match ($this) {
            self::Saas => 'Producto SaaS',
            self::Custom => 'Sistema a la medida',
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
