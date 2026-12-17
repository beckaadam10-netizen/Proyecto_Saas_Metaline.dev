<?php

namespace App\Support;

use App\Enums\Currency;
use App\Models\BillingDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use NumberFormatter;

/**
 * PDF de una proforma o de un recibo. Se arma con la copia de los datos que
 * guardó el documento: siempre sale igual.
 */
final class DocumentPdf
{
    public static function render(BillingDocument $document): string
    {
        return self::output('documents.pdf', [
            'document' => $document,
            'money' => fn (string|float|null $amount) => self::money($amount, $document->currency),
            'words' => self::words($document->total, $document->currency),
            'voided' => $document->isVoid(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function output(string $view, array $data, string $orientation = 'portrait'): string
    {
        return Pdf::loadView($view, $data)
            ->setPaper('letter', $orientation)
            ->setOption(['defaultFont' => 'Helvetica', 'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false])
            ->output();
    }

    public static function money(string|float|null $amount, Currency $currency): string
    {
        $symbol = $currency === Currency::Boliviano ? 'Bs' : 'USD';

        return $symbol.' '.number_format((float) $amount, 2, ',', '.');
    }

    /** "Setecientos cincuenta 00/100 bolivianos". */
    public static function words(string $total, Currency $currency): string
    {
        $cents = Money::cents($total);
        $spelled = (string) (new NumberFormatter('es', NumberFormatter::SPELLOUT))->format(intdiv($cents, 100));

        return sprintf('%s %02d/100 %s', Str::ucfirst($spelled), $cents % 100, $currency === Currency::Boliviano ? 'bolivianos' : 'dólares');
    }
}
