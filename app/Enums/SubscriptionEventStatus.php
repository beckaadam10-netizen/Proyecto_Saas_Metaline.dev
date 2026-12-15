<?php

namespace App\Enums;

enum SubscriptionEventStatus: string
{
    case Pending = 'pendiente';
    case Delivered = 'entregado';
    case Failed = 'fallido';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de envío',
            self::Delivered => 'Entregado',
            self::Failed => 'Fallido',
        };
    }
}
