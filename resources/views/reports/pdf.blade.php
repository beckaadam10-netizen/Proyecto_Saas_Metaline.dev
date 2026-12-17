<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $table->title }}</title>
    @include('documents.partials.styles')
    <style>
        @page { margin: 40px 40px 70px; }
        .band { top: -40px; left: -40px; right: -40px; }
        .footer { bottom: -44px; }
        body { font-size: 8.5pt; }
        .items { margin-top: 18px; }
        .items th { font-size: 7.5pt; padding: 6px 6px; }
        .items td { padding: 5px 6px; }
        .items tfoot td { border-top: 2px solid #6A0D25; border-bottom: none; font-weight: bold; color: #2B000B; }
        .notes { font-size: 8pt; }
    </style>
</head>
<body>
    <div class="band"></div>

    <table>
        <tr>
            <td>
                <div class="brand">Metaline.dev</div>
                <div class="muted">Reporte financiero</div>
            </td>
            <td class="right">
                <div class="type">{{ $table->title }}</div>
                @foreach ($filters as $line)
                    <div class="muted">{{ $line }}</div>
                @endforeach
            </td>
        </tr>
    </table>

    @if ($table->rows === [])
        <p class="notes">No hay registros con estos filtros.</p>
    @else
        <table class="items">
            <thead>
                <tr>
                    @foreach ($table->columns as $column)
                        <th class="{{ in_array($column['type'], ['money', 'number'], true) ? 'right' : '' }}">{{ $column['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($table->rows as $row)
                    <tr>
                        @foreach ($table->columns as $column)
                            @php($value = $row[$column['key']] ?? null)
                            @switch($column['type'])
                                @case('money')
                                    <td class="right">{{ $money($value) }}</td>
                                    @break
                                @case('number')
                                    <td class="right">{{ number_format((int) $value, 0, ',', '.') }}</td>
                                    @break
                                @case('date')
                                    <td>{{ \Carbon\CarbonImmutable::parse($value)->format('d/m/Y') }}</td>
                                    @break
                                @default
                                    <td>{{ $value ?? '—' }}</td>
                            @endswitch
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            @if ($table->totals !== null)
                <tfoot>
                    <tr>
                        @foreach ($table->columns as $index => $column)
                            @if (array_key_exists($column['key'], $table->totals))
                                <td class="right">{{ $money($table->totals[$column['key']]) }}</td>
                            @else
                                <td>{{ $index === 0 ? 'Total' : '' }}</td>
                            @endif
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    @endif

    @foreach ($notes as $note)
        <p class="notes">{{ $note }}</p>
    @endforeach

    <div class="footer">
        <strong>Metaline.dev</strong> · {{ $generated }}. Calculado con los registros del sistema; no es un documento fiscal.
    </div>
</body>
</html>
