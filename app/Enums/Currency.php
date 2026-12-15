<?php

namespace App\Enums;

/**
 * Monedas en las que se puede vender un plan (ISO 4217).
 */
enum Currency: string
{
    case Boliviano = 'BOB';
    case Dollar = 'USD';

    public function label(): string
    {
        return match ($this) {
            self::Boliviano => 'Bolivianos (Bs)',
            self::Dollar => 'Dólares (USD)',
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
