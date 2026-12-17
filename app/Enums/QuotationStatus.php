<?php

namespace App\Enums;

/**
 * Estado de una cotización. "Vencida" no se guarda: es una enviada cuya
 * validez ya pasó.
 */
enum QuotationStatus: string
{
    case Draft = 'borrador';
    case Sent = 'enviada';
    case Approved = 'aprobada';
    case Rejected = 'rechazada';
    case Expired = 'vencida';
    case Replaced = 'reemplazada';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Sent => 'Enviada',
            self::Approved => 'Aprobada',
            self::Rejected => 'Rechazada',
            self::Expired => 'Vencida',
            self::Replaced => 'Reemplazada',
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
