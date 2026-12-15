<?php

namespace App\Enums;

/**
 * Motivo por el que existe una versión de las condiciones contratadas.
 */
enum SubscriptionChangeType: string
{
    case Contract = 'contratacion';
    case Upgrade = 'mejora';
    case Downgrade = 'reduccion';
    case Switch = 'cambio';
    case Price = 'precio';
    case Limits = 'limites';

    public function label(): string
    {
        return match ($this) {
            self::Contract => 'Contratación',
            self::Upgrade => 'Mejora de plan',
            self::Downgrade => 'Reducción de plan',
            self::Switch => 'Cambio de plan',
            self::Price => 'Cambio de precio',
            self::Limits => 'Ajuste de límites',
        };
    }
}
