<?php

namespace App\Support;

use App\Enums\BillingPeriod;
use Carbon\CarbonInterface;

/**
 * Cálculo de las fechas de un período de suscripción.
 */
final class SubscriptionPeriod
{
    /**
     * Último día (incluido) del período que empieza en $start.
     *
     * Se cuenta desde la fecha de referencia del contrato, no desde el
     * período anterior: uno del 31 de enero sigue venciendo a fin de mes.
     */
    public static function endFor(CarbonInterface $anchor, CarbonInterface $start, BillingPeriod $period): CarbonInterface
    {
        $months = $period->months();

        do {
            $next = $anchor->copy()->addMonthsNoOverflow($months);
            $months += $period->months();
        } while ($next->lessThanOrEqualTo($start));

        return $next->subDay();
    }
}
