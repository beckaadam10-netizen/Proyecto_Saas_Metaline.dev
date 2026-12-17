<?php

namespace App\Enums;

/**
 * Documentos comerciales. Ninguno es una factura fiscal emitida por el
 * sistema: las facturas solo se registran.
 */
enum DocumentType: string
{
    case Proforma = 'proforma';
    case Receipt = 'recibo';
    case Invoice = 'factura';

    public function label(): string
    {
        return match ($this) {
            self::Proforma => 'Proforma',
            self::Receipt => 'Recibo',
            self::Invoice => 'Factura registrada',
        };
    }

    public function prefix(): string
    {
        return match ($this) {
            self::Proforma => 'PRF-',
            self::Receipt => 'REC-',
            self::Invoice => 'FAC-',
        };
    }

    /** El sistema genera su PDF; el de una factura se adjunta. */
    public function isGenerated(): bool
    {
        return $this !== self::Invoice;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
