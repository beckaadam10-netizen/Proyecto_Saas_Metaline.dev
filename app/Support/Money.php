<?php

namespace App\Support;

/**
 * Cálculos con importes en centavos enteros, para no arrastrar errores de
 * los números decimales.
 */
final class Money
{
    public static function cents(string|int|float|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    /** Importe con dos decimales, como se guarda en la base de datos. */
    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
