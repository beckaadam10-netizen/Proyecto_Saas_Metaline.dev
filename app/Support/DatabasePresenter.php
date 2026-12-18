<?php

namespace App\Support;

use App\Enums\BackupStatus;
use App\Enums\DatabaseEngine;
use App\Enums\DatabaseStatus;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\DatabaseInstance;
use App\Models\DatabaseSize;
use App\Models\Installation;
use App\Models\Server;
use Illuminate\Support\Collection;

/**
 * Datos de las bases del inventario que recibe React.
 */
final class DatabasePresenter
{
    /** Relaciones que usa database(). */
    public const WITH = ['client:id,trade_name', 'installation:id,code', 'server:id,name'];

    /**
     * @return array<string, mixed>
     */
    public static function database(DatabaseInstance $database): array
    {
        return [
            'id' => $database->id,
            'name' => $database->name,
            'engine' => $database->engine->value,
            'engineLabel' => $database->engine->label(),
            'version' => $database->version,
            'client' => $database->client ? ['id' => $database->client->id, 'name' => $database->client->trade_name] : null,
            'installation' => $database->installation ? ['id' => $database->installation->id, 'code' => $database->installation->code] : null,
            'server' => $database->server ? ['id' => $database->server->id, 'name' => $database->server->name] : null,
            'sizeMb' => $database->size_mb === null ? null : (float) $database->size_mb,
            'sizeMeasuredOn' => $database->size_measured_on?->toDateString(),
            'status' => $database->status->value,
            'statusLabel' => $database->status->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(DatabaseInstance $database): array
    {
        return [
            ...self::database($database),
            'clientId' => $database->client_id,
            'installationId' => $database->installation_id,
            'serverId' => $database->server_id,
            'createdOn' => $database->created_on?->toDateString(),
            // Solo cuenta un respaldo comprobado.
            'lastBackupAt' => $database->backups()->where('status', BackupStatus::Completed->value)->latest('finished_at')->first()?->finished_at?->toIso8601String(),
            'secretReference' => $database->secret_reference,
            'notes' => $database->notes,
            'createdBy' => $database->creator?->name,
            'createdAt' => $database->created_at?->toIso8601String(),
            'sizes' => $database->sizes->map(fn (DatabaseSize $size) => [
                'id' => $size->id,
                'measuredOn' => $size->measured_on->toDateString(),
                'sizeMb' => (float) $size->size_mb,
                'createdBy' => $size->creator?->name,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function form(?DatabaseInstance $database = null): array
    {
        return [
            'engines' => DatabaseEngine::options(),
            'clients' => BillingPresenter::clientOptions(),
            'installations' => Installation::query()
                ->where(fn ($query) => $query->holdingResources()->orWhere('id', $database?->installation_id))
                ->with(['product:id,name', 'project:id,name'])
                ->orderBy('code')->get()
                ->map(fn (Installation $installation) => [
                    'value' => (string) $installation->id,
                    'label' => "{$installation->code} · {$installation->targetName()}",
                    'clientId' => $installation->client_id,
                ]),
            'servers' => Server::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Server $server) => ['value' => (string) $server->id, 'label' => $server->name]),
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
            'client_id' => Client::withTrashed()->whereIn('id', $ids('client_id'))->pluck('trade_name', 'id'),
            'installation_id' => Installation::query()->whereIn('id', $ids('installation_id'))->pluck('code', 'id'),
            'server_id' => Server::query()->whereIn('id', $ids('server_id'))->pluck('name', 'id'),
        ];

        $display = fn (string $field, mixed $value) => match ($field) {
            'client_id', 'installation_id', 'server_id' => $names[$field][$value] ?? "#{$value}",
            'engine' => DatabaseEngine::tryFrom($value)?->label() ?? $value,
            'status' => DatabaseStatus::tryFrom($value)?->label() ?? $value,
            'size_mb' => number_format((float) $value, 2, ',', '.').' MB',
            default => $value,
        };

        return $logs->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::LABELS, $display))->values()->all();
    }

    private const LABELS = [
        'name' => 'Nombre',
        'engine' => 'Motor',
        'version' => 'Versión',
        'client_id' => 'Cliente',
        'installation_id' => 'Instalación',
        'server_id' => 'Servidor',
        'created_on' => 'Fecha de creación',
        'measured_on' => 'Medido el',
        'size_mb' => 'Tamaño',
        'changed_on' => 'Hecho el',
        'secret_reference' => 'Referencia de acceso',
        'status' => 'Estado',
        'notes' => 'Observaciones',
    ];
}
