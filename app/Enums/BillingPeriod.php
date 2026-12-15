<?php

namespace App\Enums;

/**
 * Período de facturación. Agregar uno nuevo no requiere cambiar las tablas.
 */
enum BillingPeriod: string
{
    case Monthly = 'mensual';
    case Annual = 'anual';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Mensual',
            self::Annual => 'Anual',
        };
    }

    public function months(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Annual => 12,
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
