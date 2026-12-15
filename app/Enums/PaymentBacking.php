<?php

namespace App\Enums;

/**
 * Qué respalda la activación o renovación de un período. Lo registra una
 * persona: ninguna notificación externa activa una suscripción.
 */
enum PaymentBacking: string
{
    case Paid = 'pagado';
    case Authorized = 'autorizado';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Pago verificado',
            self::Authorized => 'Autorizado sin pago',
        };
    }
}
