<?php

namespace App\Enums;

/**
 * Respuesta del cliente a una versión entregada.
 */
enum VersionStatus: string
{
    case InReview = 'en_revision';
    case Approved = 'aprobada';
    case Rejected = 'rechazada';

    public function label(): string
    {
        return match ($this) {
            self::InReview => 'En revisión',
            self::Approved => 'Aprobada',
            self::Rejected => 'Rechazada',
        };
    }
}
