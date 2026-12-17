<strong>{{ $recipient['legal_name'] ?: $recipient['name'] }}</strong>
<div class="muted">
    @if ($recipient['legal_name'] && $recipient['legal_name'] !== $recipient['name']){{ $recipient['name'] }}<br>@endif
    @if ($recipient['tax_id'])NIT {{ $recipient['tax_id'] }}<br>@endif
    {{ $recipient['address'] }}
</div>
