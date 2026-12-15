<?php

namespace App\Enums;

/**
 * Tipo de valor de un límite de uso.
 */
enum LimitValueType: string
{
    case Integer = 'entero';
    case Decimal = 'decimal';

    public function label(): string
    {
        return match ($this) {
            self::Integer => 'Número entero',
            self::Decimal => 'Número con decimales',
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
