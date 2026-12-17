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
    @include('documents.partials.styles')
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
    <div>
        <table>
            <tr>
                <td style="width: 58%">
                    @include('documents.partials.issuer')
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
                    @include('documents.partials.recipient')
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
