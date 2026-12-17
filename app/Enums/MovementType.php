<?php

namespace App\Enums;

/**
 * Tipo de movimiento del libro financiero.
 */
enum MovementType: string
{
    case Income = 'ingreso';
    case Refund = 'reembolso';
    case Void = 'anulacion';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Ingreso',
            self::Refund => 'Reembolso',
            self::Void => 'Anulación',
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
