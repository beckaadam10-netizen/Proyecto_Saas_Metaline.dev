<?php

namespace App\Enums;

/**
 * Situación de una versión de las condiciones contratadas.
 */
enum SubscriptionTermsStatus: string
{
    case Scheduled = 'programada';
    case Current = 'vigente';
    case Replaced = 'reemplazada';
    case Discarded = 'anulada';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Programada',
            self::Current => 'Vigente',
            self::Replaced => 'Anterior',
            self::Discarded => 'Anulada',
        };
    }
}
