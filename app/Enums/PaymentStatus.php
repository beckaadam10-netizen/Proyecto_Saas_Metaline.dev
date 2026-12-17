<?php

namespace App\Enums;

/**
 * Estado de un pago recibido.
 */
enum PaymentStatus: string
{
    case Pending = 'pendiente';
    case Confirmed = 'confirmado';
    case Rejected = 'rechazado';
    case Voided = 'anulado';
    case PartiallyRefunded = 'reembolsado_parcial';
    case Refunded = 'reembolsado';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Confirmed => 'Confirmado',
            self::Rejected => 'Rechazado',
            self::Voided => 'Anulado',
            self::PartiallyRefunded => 'Reembolsado parcialmente',
            self::Refunded => 'Reembolsado',
        };
    }

    /**
     * El dinero se recibió: cuenta para los saldos (menos lo reembolsado).
     */
    public function isReceived(): bool
    {
        return in_array($this, self::received(), true);
    }

    /**
     * @return list<self>
     */
    public static function received(): array
    {
        return [self::Confirmed, self::PartiallyRefunded, self::Refunded];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
