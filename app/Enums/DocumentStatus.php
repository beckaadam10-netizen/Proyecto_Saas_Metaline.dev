<?php

namespace App\Enums;

/**
 * Estado de un documento. Solo se guarda si fue anulado: lo demás sale de
 * la cuenta o del pago al que corresponde.
 */
enum DocumentStatus: string
{
    case Issued = 'emitida';
    case Partial = 'parcial';
    case Paid = 'pagada';
    case Overdue = 'vencida';
    case Voided = 'anulada';

    public function label(): string
    {
        return match ($this) {
            self::Issued => 'Emitido',
            self::Partial => 'Parcialmente pagado',
            self::Paid => 'Pagado',
            self::Overdue => 'Vencido',
            self::Voided => 'Anulado',
        };
    }
}
