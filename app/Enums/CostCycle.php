<?php

namespace App\Enums;

enum CostCycle: string
{
    case Monthly = 'mensual';
    case Quarterly = 'trimestral';
    case Semiannual = 'semestral';
    case Annual = 'anual';
    case Once = 'unico';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Mensual',
            self::Quarterly => 'Trimestral',
            self::Semiannual => 'Semestral',
            self::Annual => 'Anual',
            self::Once => 'Pago único',
        };
    }

    /** Meses que cubre cada pago; null si no se repite. */
    public function months(): ?int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Quarterly => 3,
            self::Semiannual => 6,
            self::Annual => 12,
            self::Once => null,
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
