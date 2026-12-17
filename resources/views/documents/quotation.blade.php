@php
    /** @var \App\Models\ProjectQuotation $quotation */
    $quantity = fn (string $value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
    $adjusted = (float) $quotation->discount > 0 || (float) $quotation->tax > 0;
    $module = null;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->reference() }}</title>
    @include('documents.partials.styles')
</head>
<body>
    @if ($quotation->status === \App\Enums\QuotationStatus::Draft)
        <div class="void">BORRADOR</div>
    @endif

    <div class="footer">
        <strong>Sin valor fiscal.</strong>
        Esta cotización es una propuesta comercial; no es una factura.
    </div>
    <div class="band"></div>

    <table>
        <tr>
            <td style="width: 58%">@include('documents.partials.issuer')</td>
            <td class="right">
                <div class="type">Cotización</div>
                <div style="font-size: 12pt; padding-top: 3px">{{ $quotation->reference() }}</div>
                <div class="muted" style="padding-top: 4px">
                    Fecha: {{ ($quotation->issued_on ?? today())->format('d/m/Y') }}<br>
                    Válida hasta: {{ $quotation->valid_until->format('d/m/Y') }}
                </div>
            </td>
        </tr>
    </table>

    <table class="box">
        <tr>
            <td style="width: 50%">
                <div class="label">Cliente</div>
                @include('documents.partials.recipient')
            </td>
            <td>
                <div class="label">Proyecto</div>
                <strong>{{ $quotation->project_name }}</strong>
                <div class="muted">{{ $quotation->system_type->label() }}</div>
            </td>
        </tr>
    </table>

    @if ($quotation->description)
        <div style="margin-top: 20px; line-height: 1.45">{!! nl2br(e($quotation->description)) !!}</div>
    @endif

    <table class="items">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="right">Cantidad</th>
                <th class="right">Precio unitario</th>
                <th class="right">Importe</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($quotation->items as $item)
                @if ($item->module && $item->module !== $module)
                    <tr style="page-break-after: avoid"><td colspan="4" style="background: #f4f4f5; font-weight: bold; color: #6A0D25; padding: 7px 10px">{{ $item->module }}</td></tr>
                @endif
                @php($module = $item->module)
                <tr>
                    <td>{!! nl2br(e($item->description)) !!}</td>
                    <td class="right">{{ $quantity($item->quantity) }}</td>
                    <td class="right">{{ $money($item->unit_price) }}</td>
                    <td class="right">{{ $money($item->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        @if ($adjusted)
            <tr><td>Subtotal</td><td class="right">{{ $money($quotation->subtotal) }}</td></tr>
        @endif
        @if ((float) $quotation->discount > 0)
            <tr><td>Descuento</td><td class="right">- {{ $money($quotation->discount) }}</td></tr>
        @endif
        @if ((float) $quotation->tax > 0)
            <tr><td>Impuestos ({{ $quantity($quotation->tax_rate) }} %)</td><td class="right">{{ $money($quotation->tax) }}</td></tr>
        @endif
        <tr class="final"><td>Total</td><td class="right">{{ $money($quotation->total) }}</td></tr>
    </table>

    <div class="words"><span class="muted">Son:</span> {{ $words }}.</div>

    @if ($quotation->terms)
        <div class="notes"><strong>Condiciones</strong><br>{!! nl2br(e($quotation->terms)) !!}</div>
    @endif

    <div class="signature" style="page-break-inside: avoid">Aceptado por el cliente: nombre, firma y fecha</div>
</body>
</html>
