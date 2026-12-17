<?php

namespace App\Enums;

/**
 * Situación de una cuenta por cobrar. Se calcula, no se guarda.
 */
enum ObligationStatus: string
{
    case Pending = 'pendiente';
    case Partial = 'parcial';
    case Overdue = 'vencida';
    case Paid = 'pagada';
    case Cancelled = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Partial => 'Parcialmente pagada',
            self::Overdue => 'Vencida',
            self::Paid => 'Pagada',
            self::Cancelled => 'Cancelada',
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
