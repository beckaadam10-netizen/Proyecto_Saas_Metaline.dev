<?php

namespace App\Support;

use App\Enums\DnsRecordType;
use App\Enums\DomainKind;
use App\Enums\DomainStatus;
use App\Enums\ProviderStatus;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\DnsRecord;
use App\Models\Domain;
use App\Models\DomainRenewal;
use App\Models\InfrastructureProvider;
use App\Models\Installation;
use App\Models\Server;
use Illuminate\Support\Collection;

/**
 * Datos de los dominios que recibe React.
 */
final class DomainPresenter
{
    /** Relaciones que usa domain(). */
    public const WITH = ['client:id,trade_name', 'installation:id,code', 'parent:id,name,expires_on', 'registrar:id,name'];

    /**
     * @return array<string, mixed>
     */
    public static function domain(Domain $domain): array
    {
        $expires = $domain->effectiveExpiry();
        $closed = $domain->status->isClosed();

        return [
            'id' => $domain->id,
            'name' => $domain->name,
            'kind' => $domain->kind->value,
            'kindLabel' => $domain->kind->label(),
            'parent' => $domain->parent ? ['id' => $domain->parent->id, 'name' => $domain->parent->name] : null,
            'client' => $domain->client ? ['id' => $domain->client->id, 'name' => $domain->client->trade_name] : null,
            'installation' => $domain->installation ? ['id' => $domain->installation->id, 'code' => $domain->installation->code] : null,
            'registrar' => $domain->registrar ? ['id' => $domain->registrar->id, 'name' => $domain->registrar->name] : null,
            'status' => $domain->status->value,
            'statusLabel' => $domain->status->label(),
            'expiresOn' => $expires?->toDateString(),
            'daysLeft' => $expires === null ? null : (int) today()->diffInDays($expires),
            // Uno transferido o cancelado ya no genera avisos.
            'expiryState' => $closed ? null : Domain::dateState($expires),
            'autoRenew' => $domain->auto_renew,
            'sslExpiresOn' => $domain->ssl_expires_on?->toDateString(),
            'sslDaysLeft' => $domain->ssl_expires_on === null ? null : (int) today()->diffInDays($domain->ssl_expires_on),
            'sslState' => $closed ? null : Domain::dateState($domain->ssl_expires_on),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Domain $domain): array
    {
        return [
            ...self::domain($domain),
            'clientId' => $domain->client_id,
            'installationId' => $domain->installation_id,
            'serverId' => $domain->server_id,
            'server' => $domain->server ? ['id' => $domain->server->id, 'name' => $domain->server->name] : null,
            'registrarId' => $domain->registrar_id,
            'registeredOn' => $domain->registered_on?->toDateString(),
            'sslIssuer' => $domain->ssl_issuer,
            'notes' => $domain->notes,
            'createdBy' => $domain->creator?->name,
            'createdAt' => $domain->created_at?->toIso8601String(),
            'dnsRecords' => $domain->dnsRecords->map(fn (DnsRecord $record) => [
                'id' => $record->id,
                'type' => $record->type->value,
                'host' => $record->host,
                'value' => $record->value,
                'ttl' => $record->ttl,
                'priority' => $record->priority,
                'notes' => $record->notes,
            ])->values()->all(),
            'renewals' => $domain->renewals->map(fn (DomainRenewal $renewal) => [
                'id' => $renewal->id,
                'renewedOn' => $renewal->renewed_on->toDateString(),
                'previousExpiresOn' => $renewal->previous_expires_on?->toDateString(),
                'expiresOn' => $renewal->expires_on->toDateString(),
                'notes' => $renewal->notes,
                'createdBy' => $renewal->creator?->name,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function form(?Domain $domain = null): array
    {
        return [
            'kinds' => DomainKind::options(),
            'parents' => Domain::query()
                ->where('kind', DomainKind::Domain->value)
                ->whereNotIn('status', [DomainStatus::Transferred->value, DomainStatus::Cancelled->value])
                ->orderBy('name')->get(['id', 'name'])
                ->map(fn (Domain $parent) => ['value' => (string) $parent->id, 'label' => $parent->name]),
            'clients' => BillingPresenter::clientOptions(),
            'installations' => Installation::query()
                ->where(fn ($query) => $query->holdingResources()->orWhere('id', $domain?->installation_id))
                ->with(['product:id,name', 'project:id,name'])
                ->orderBy('code')->get()
                ->map(fn (Installation $installation) => [
                    'value' => (string) $installation->id,
                    'label' => "{$installation->code} · {$installation->targetName()}",
                    'clientId' => $installation->client_id,
                ]),
            'servers' => Server::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Server $server) => ['value' => (string) $server->id, 'label' => $server->name]),
            'registrars' => InfrastructureProvider::query()
                ->where(fn ($query) => $query->where('status', ProviderStatus::Active->value)->orWhere('id', $domain?->registrar_id))
                ->orderBy('name')->get(['id', 'name'])
                ->map(fn (InfrastructureProvider $provider) => ['value' => (string) $provider->id, 'label' => $provider->name]),
            'dnsTypes' => DnsRecordType::options(),
        ];
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        $ids = fn (string $field) => $logs->flatMap(fn (AuditLog $log) => [($log->old_values ?? [])[$field] ?? null, ($log->new_values ?? [])[$field] ?? null])->filter()->unique();
        $names = [
            'parent_id' => Domain::query()->whereIn('id', $ids('parent_id'))->pluck('name', 'id'),
            'client_id' => Client::withTrashed()->whereIn('id', $ids('client_id'))->pluck('trade_name', 'id'),
            'installation_id' => Installation::query()->whereIn('id', $ids('installation_id'))->pluck('code', 'id'),
            'server_id' => Server::query()->whereIn('id', $ids('server_id'))->pluck('name', 'id'),
            'registrar_id' => InfrastructureProvider::query()->whereIn('id', $ids('registrar_id'))->pluck('name', 'id'),
        ];

        $display = fn (string $field, mixed $value) => match ($field) {
            'parent_id', 'client_id', 'installation_id', 'server_id', 'registrar_id' => $names[$field][$value] ?? "#{$value}",
            'kind' => DomainKind::tryFrom($value)?->label() ?? $value,
            'status' => DomainStatus::tryFrom($value)?->label() ?? $value,
            'auto_renew' => $value ? 'Sí' : 'No',
            default => $value,
        };

        return $logs->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::LABELS, $display))->values()->all();
    }

    private const LABELS = [
        'name' => 'Dominio',
        'kind' => 'Tipo',
        'parent_id' => 'Dominio principal',
        'client_id' => 'Cliente',
        'installation_id' => 'Instalación',
        'server_id' => 'Servidor',
        'registrar_id' => 'Registrador',
        'registered_on' => 'Registrado el',
        'expires_on' => 'Vencimiento',
        'auto_renew' => 'Renovación automática',
        'ssl_issuer' => 'Emisor del certificado',
        'ssl_expires_on' => 'Vencimiento del certificado',
        'status' => 'Estado',
        'notes' => 'Observaciones',
    ];
}
