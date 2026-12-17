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
