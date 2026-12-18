<?php

namespace App\Support;

use App\Enums\IncidentSeverity;
use App\Enums\ProviderStatus;
use App\Enums\ProviderType;
use App\Enums\ServerMode;
use App\Enums\ServerStatus;
use App\Enums\ServerType;
use App\Enums\StorageType;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\InfrastructureProvider;
use App\Models\Server;
use App\Models\ServerIncident;
use App\Services\Infrastructure\Integrations\IntegrationRegistry;
use Illuminate\Support\Collection;

/**
 * Datos del módulo de infraestructura que recibe React.
 */
final class InfrastructurePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function provider(InfrastructureProvider $provider): array
    {
        return [
            'id' => $provider->id,
            'code' => $provider->code,
            'name' => $provider->name,
            'type' => $provider->type->value,
            'typeLabel' => $provider->type->label(),
            'website' => $provider->website,
            'currency' => $provider->currency->value,
            'status' => $provider->status->value,
            'statusLabel' => $provider->status->label(),
            'integrationLabel' => app(IntegrationRegistry::class)->for($provider->integration)->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function providerDetail(InfrastructureProvider $provider): array
    {
        return [
            ...self::provider($provider),
            'contactName' => $provider->contact_name,
            'contactEmail' => $provider->contact_email,
            'contactPhone' => $provider->contact_phone,
            'accountReference' => $provider->account_reference,
            'services' => $provider->services,
            'notes' => $provider->notes,
            'createdBy' => $provider->creator?->name,
            'createdAt' => $provider->created_at?->toIso8601String(),
        ];
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        $display = fn (string $field, mixed $value) => match ($field) {
            'type' => ProviderType::tryFrom($value)?->label() ?? $value,
            'status' => ProviderStatus::tryFrom($value)?->label() ?? $value,
            default => $value,
        };

        return $logs->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::FIELD_LABELS, $display))->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function server(Server $server, bool $withCost): array
    {
        return [
            'id' => $server->id,
            'code' => $server->code,
            'name' => $server->name,
            'provider' => $server->provider ? ['id' => $server->provider->id, 'name' => $server->provider->name] : null,
            'type' => $server->type->value,
            'typeLabel' => $server->type->label(),
            'mode' => $server->mode->value,
            'modeLabel' => $server->mode->label(),
            'client' => $server->client ? ['id' => $server->client->id, 'name' => $server->client->trade_name] : null,
            'publicIp' => $server->public_ip,
            'region' => $server->region,
            'cpuCores' => $server->cpu_cores,
            'ramGb' => $server->ram_gb === null ? null : (float) $server->ram_gb,
            'storageGb' => $server->storage_gb,
            'storageTypeLabel' => $server->storage_type?->label(),
            'renewsOn' => $server->renews_on?->toDateString(),
            'renewsSoon' => $server->renewsSoon(),
            'status' => $server->status->value,
            'statusLabel' => $server->status->label(),
            'openIncidents' => (int) ($server->open_incidents_count ?? 0),
            'installationsCount' => (int) ($server->installations_count ?? 0),
            'monthlyCost' => $withCost && $server->monthly_cost !== null ? (float) $server->monthly_cost : null,
            'currency' => $withCost ? $server->currency?->value : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function serverDetail(Server $server, bool $withCost): array
    {
        return [
            ...self::server($server, $withCost),
            'providerId' => $server->provider_id,
            'clientId' => $server->client_id,
            'operatingSystem' => $server->operating_system,
            'location' => $server->location,
            'storageType' => $server->storage_type?->value,
            'contractedOn' => $server->contracted_on?->toDateString(),
            'secretReference' => $server->secret_reference,
            'notes' => $server->notes,
            'createdBy' => $server->creator?->name,
            'createdAt' => $server->created_at?->toIso8601String(),
            'incidents' => $server->incidents->map(fn (ServerIncident $incident) => [
                'id' => $incident->id,
                'title' => $incident->title,
                'description' => $incident->description,
                'severity' => $incident->severity->value,
                'severityLabel' => $incident->severity->label(),
                'occurredAt' => $incident->occurred_at->toIso8601String(),
                'isOpen' => $incident->isOpen(),
                'resolvedAt' => $incident->resolved_at?->toIso8601String(),
                'resolution' => $incident->resolution,
                'createdBy' => $incident->creator?->name,
                'resolvedBy' => $incident->resolver?->name,
            ])->values()->all(),
        ];
    }

    /**
     * Historial de un servidor. Los ids se muestran con su nombre y el
     * costo solo a quien puede verlo.
     *
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function serverHistory(Collection $logs, bool $withCost): array
    {
        $ids = fn (string $field) => $logs->flatMap(fn (AuditLog $log) => [($log->old_values ?? [])[$field] ?? null, ($log->new_values ?? [])[$field] ?? null])->filter()->unique();
        $providers = InfrastructureProvider::query()->whereIn('id', $ids('provider_id'))->pluck('name', 'id');
        $clients = Client::withTrashed()->whereIn('id', $ids('client_id'))->pluck('trade_name', 'id');

        $display = fn (string $field, mixed $value) => match ($field) {
            'provider_id' => $providers[$value] ?? "#{$value}",
            'client_id' => $clients[$value] ?? "#{$value}",
            'type' => ServerType::tryFrom($value)?->label() ?? $value,
            'mode' => ServerMode::tryFrom($value)?->label() ?? $value,
            'status' => ServerStatus::tryFrom($value)?->label() ?? $value,
            'storage_type' => StorageType::tryFrom($value)?->label() ?? $value,
            'severity' => IncidentSeverity::tryFrom($value)?->label() ?? $value,
            default => $value,
        };

        return $logs->map(function (AuditLog $log) use ($display, $withCost) {
            $entry = AuditLogPresenter::entry($log, self::SERVER_LABELS, $display);

            if (! $withCost) {
                $entry['changes'] = array_values(array_filter(
                    $entry['changes'],
                    fn (array $change) => ! in_array($change['field'], [self::SERVER_LABELS['monthly_cost'], self::SERVER_LABELS['currency']], true),
                ));
            }

            return $entry;
        })->values()->all();
    }

    private const SERVER_LABELS = [
        'name' => 'Nombre',
        'provider_id' => 'Proveedor',
        'type' => 'Tipo',
        'mode' => 'Modalidad',
        'client_id' => 'Cliente',
        'operating_system' => 'Sistema operativo',
        'public_ip' => 'IP pública',
        'region' => 'Región',
        'location' => 'Ubicación',
        'cpu_cores' => 'CPU (núcleos)',
        'ram_gb' => 'RAM (GB)',
        'storage_gb' => 'Almacenamiento (GB)',
        'storage_type' => 'Tipo de almacenamiento',
        'contracted_on' => 'Contratado el',
        'renews_on' => 'Renovación',
        'monthly_cost' => 'Costo mensual',
        'currency' => 'Moneda',
        'status' => 'Estado',
        'secret_reference' => 'Referencia de acceso',
        'notes' => 'Observaciones',
        'severity' => 'Severidad',
    ];

    private const FIELD_LABELS = [
        'name' => 'Nombre',
        'type' => 'Tipo',
        'website' => 'Página web',
        'contact_name' => 'Contacto',
        'contact_email' => 'Correo',
        'contact_phone' => 'Teléfono',
        'account_reference' => 'Referencia de la cuenta',
        'services' => 'Servicios contratados',
        'currency' => 'Moneda',
        'status' => 'Estado',
        'notes' => 'Observaciones',
    ];
}
