<?php

namespace App\Support;

use App\Models\BillingIssuer;
use App\Models\ProjectQuotation;

/**
 * PDF de una cotización. El de un borrador se arma con los datos actuales;
 * al enviarla se guarda y ya no se vuelve a generar.
 */
final class QuotationPdf
{
    public static function render(ProjectQuotation $quotation): string
    {
        return DocumentPdf::output('documents.quotation', [
            'quotation' => $quotation,
            'issuer' => $quotation->issuer ?? BillingIssuer::current()->only(BillingIssuer::FIELDS),
            'recipient' => $quotation->recipient ?? ClientSnapshot::take($quotation->client_id),
            'money' => fn (string|float|null $amount) => DocumentPdf::money($amount, $quotation->currency),
            'words' => DocumentPdf::words($quotation->total, $quotation->currency),
        ]);
    }

    public static function fileName(ProjectQuotation $quotation): string
    {
        return str_replace([' ', '.'], ['-', ''], $quotation->reference()).'.pdf';
    }
}
