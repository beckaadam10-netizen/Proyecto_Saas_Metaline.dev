<?php

namespace App\Enums;

/**
 * Clase de método de pago.
 */
enum PaymentMethodType: string
{
    case Cash = 'efectivo';
    case Transfer = 'transferencia';
    case Deposit = 'deposito';
    case Card = 'tarjeta';
    case Digital = 'digital';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Efectivo',
            self::Transfer => 'Transferencia bancaria',
            self::Deposit => 'Depósito',
            self::Card => 'Tarjeta',
            self::Digital => 'Pago digital',
            self::Other => 'Otro',
        };
    }

    /** Deja un número de operación que permite comprobarlo. */
    public function usuallyHasReference(): bool
    {
        return ! in_array($this, [self::Cash, self::Other], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
