@php
    /** @var \App\Models\BillingDocument $document */
    $receipt = $document->type === \App\Enums\DocumentType::Receipt;
    $details = $document->details;
    $issuer = $document->issuer;
    $recipient = $document->recipient;
    $date = fn (?string $value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : null;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $document->code }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: Helvetica, sans-serif; font-size: 10.5pt; color: #333333; }
        .band { height: 10px; background: #2B000B; }
        .page { padding: 34px 48px 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; padding: 0; }
        .right { text-align: right; }
        .brand { font-size: 19pt; font-weight: bold; color: #2B000B; }
        .muted { color: #6f7174; font-size: 9pt; line-height: 1.45; }
        .type { font-size: 15pt; font-weight: bold; color: #6A0D25; text-transform: uppercase; }
        .label { font-size: 8pt; color: #6f7174; text-transform: uppercase; padding-bottom: 3px; }
        .box { margin-top: 26px; border-top: 1px solid #AEB0B3; border-bottom: 1px solid #AEB0B3; }
        .box td { padding: 12px 12px 12px 0; }
        .items { margin-top: 24px; }
        .items th { background: #2B000B; color: #ffffff; font-size: 8.5pt; padding: 8px 10px; }
        .items td { padding: 9px 10px; border-bottom: 1px solid #dcdddf; }
        .items th.right, .items td.right { text-align: right; white-space: nowrap; }
        .totals { width: 46%; margin: 16px 0 0 54%; }
        .totals td { padding: 5px 10px; }
        .totals .final td { border-top: 2px solid #6A0D25; font-size: 13pt; font-weight: bold; color: #2B000B; padding-top: 9px; }
        .words { margin-top: 22px; }
        .notes { margin-top: 22px; padding: 10px 12px; background: #f4f4f5; font-size: 9.5pt; }
        .signature { margin-top: 80px; width: 42%; border-top: 1px solid #333333; text-align: center; padding-top: 5px; font-size: 9pt; }
        .footer { position: fixed; bottom: 28px; left: 48px; right: 48px; border-top: 1px solid #AEB0B3; padding-top: 8px; font-size: 8.5pt; color: #6f7174; }
        .footer strong { color: #6A0D25; }
        .void { position: fixed; top: 330px; left: 0; right: 0; text-align: center; font-size: 84pt; font-weight: bold; color: #6A0D25; opacity: 0.18; transform: rotate(-24deg); }
    </style>
</head>
<body>
    @if ($voided)
        <div class="void">ANULADO</div>
    @endif

    <div class="footer">
        <strong>Sin valor fiscal.</strong>
        {{ $receipt ? 'Este recibo deja constancia del pago; no es una factura.' : 'Esta proforma informa un importe por pagar; no es una factura ni prueba un pago.' }}
    </div>

    <div class="band"></div>
    <div class="page">
        <table>
            <tr>
                <td style="width: 58%">
                    <div class="brand">{{ $issuer['name'] }}</div>
                    <div class="muted">
                        @foreach ([
                            $issuer['legal_name'],
                            $issuer['tax_id'] ? "NIT {$issuer['tax_id']}" : null,
                            collect([$issuer['address'], $issuer['city']])->filter()->implode(', '),
                            collect([$issuer['phone'], $issuer['email']])->filter()->implode(' · '),
                        ] as $line)
                            @if ($line){{ $line }}<br>@endif
                        @endforeach
                    </div>
                </td>
                <td class="right">
                    <div class="type">{{ $receipt ? 'Recibo' : 'Proforma' }}</div>
                    <div style="font-size: 12pt; padding-top: 3px">{{ $document->code }}</div>
                    <div class="muted" style="padding-top: 4px">
                        Fecha: {{ $document->issued_on->format('d/m/Y') }}
                        @if ($document->due_on)<br>Válida hasta: {{ $document->due_on->format('d/m/Y') }}@endif
                    </div>
                </td>
            </tr>
        </table>

        <table class="box">
            <tr>
                <td style="width: 58%">
                    <div class="label">{{ $receipt ? 'Recibido de' : 'Cliente' }}</div>
                    <strong>{{ $recipient['legal_name'] ?: $recipient['name'] }}</strong>
                    <div class="muted">
                        @if ($recipient['legal_name'] && $recipient['legal_name'] !== $recipient['name']){{ $recipient['name'] }}<br>@endif
                        @if ($recipient['tax_id'])NIT {{ $recipient['tax_id'] }}<br>@endif
                        {{ $recipient['address'] }}
                    </div>
                </td>
                <td>
                    @if ($receipt)
                        <div class="label">Pago</div>
                        {{ $details['payment'] }}, del {{ $date($details['paid_on']) }}
                        <div class="muted">{{ $details['method'] }}@if ($details['reference'])<br>Referencia: {{ $details['reference'] }}@endif</div>
                    @else
                        <div class="label">Cuenta por cobrar</div>
                        {{ $details['obligation'] }}
                    @endif
                </td>
            </tr>
        </table>

        <table class="items">
            <tr>
                <th>Concepto</th>
                <th class="right">Importe</th>
            </tr>
            @if ($receipt)
                @foreach ($details['allocations'] as $item)
                    <tr>
                        <td>{{ $item['concept'] }}<div class="muted">{{ $item['code'] }}</div></td>
                        <td class="right">{{ $money($item['amount']) }}</td>
                    </tr>
                @endforeach
                @if ((float) $details['credit'] > 0 || $details['allocations'] === [])
                    <tr>
                        <td>{{ $details['allocations'] === [] ? $document->concept : 'Saldo a favor del cliente' }}
                            @if ($details['allocations'] === [])<div class="muted">Saldo a favor del cliente</div>@endif
                        </td>
                        <td class="right">{{ $money($details['allocations'] === [] ? $document->total : $details['credit']) }}</td>
                    </tr>
                @endif
            @else
                <tr>
                    <td>{{ $document->concept }}@if ($details['description'])<div class="muted">{!! nl2br(e($details['description'])) !!}</div>@endif</td>
                    <td class="right">{{ $money($details['amount']) }}</td>
                </tr>
            @endif
        </table>

        <table class="totals">
            @if (! $receipt && (float) $details['paid'] > 0)
                <tr><td>Ya pagado</td><td class="right">- {{ $money($details['paid']) }}</td></tr>
            @endif
            <tr class="final">
                <td>{{ $receipt ? 'Total recibido' : 'Total a pagar' }}</td>
                <td class="right">{{ $money($document->total) }}</td>
            </tr>
            @if ($receipt && (float) $details['refunded'] > 0)
                <tr><td class="muted">Devuelto a la fecha</td><td class="right muted">{{ $money($details['refunded']) }}</td></tr>
            @endif
        </table>

        <div class="words"><span class="muted">Son:</span> {{ $words }}.</div>

        @if ($document->notes)
            <div class="notes">{!! nl2br(e($document->notes)) !!}</div>
        @endif

        @if ($receipt)
            <div class="signature">Firma y sello</div>
        @endif
    </div>
</body>
</html>
