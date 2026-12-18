<?php

namespace App\Support;

use App\Enums\BackupFrequency;
use App\Enums\BackupStatus;
use App\Enums\BackupStorage;
use App\Enums\BackupType;
use App\Enums\DatabaseStatus;
use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\BackupRestore;
use App\Models\BackupSchedule;
use App\Models\DatabaseInstance;
use App\Models\Installation;
use App\Models\Server;
use Illuminate\Support\Collection;

/**
 * Datos de respaldos y políticas que recibe React.
 */
final class BackupPresenter
{
    /** Relaciones que usan backup() y schedule(). */
    public const WITH = [
        'databaseInstance:id,name,client_id', 'databaseInstance.client:id,trade_name',
        'installation:id,code,client_id', 'installation.client:id,trade_name',
        'server:id,name,client_id', 'server.client:id,trade_name',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function backup(Backup $backup): array
    {
        return [
            'id' => $backup->id,
            'code' => $backup->code,
            'name' => $backup->name,
            'type' => $backup->type->value,
            'typeLabel' => $backup->type->label(),
            ...self::target($backup),
            'status' => $backup->status->value,
            'statusLabel' => $backup->status->label(),
            'scheduledFor' => $backup->scheduled_for->toIso8601String(),
            'finishedAt' => $backup->finished_at?->toIso8601String(),
            'late' => $backup->isLate(),
            'sizeMb' => $backup->size_mb === null ? null : (float) $backup->size_mb,
            'storageLabel' => $backup->storage->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Backup $backup): array
    {
        return [
            ...self::backup($backup),
            'schedule' => $backup->schedule ? ['id' => $backup->schedule->id, 'name' => $backup->schedule->name] : null,
            'startedAt' => $backup->started_at?->toIso8601String(),
            'durationMinutes' => $backup->started_at && $backup->finished_at ? (int) round($backup->started_at->diffInMinutes($backup->finished_at)) : null,
            'storage' => $backup->storage->value,
            'location' => $backup->location,
            'failureReason' => $backup->failure_reason,
            'verification' => $backup->verification,
            'verifiedAt' => $backup->verified_at?->toIso8601String(),
            'verifiedBy' => $backup->verifier?->name,
            'keepUntil' => $backup->keep_until?->toDateString(),
            'notes' => $backup->notes,
            'createdBy' => $backup->creator?->name,
            'createdAt' => $backup->created_at?->toIso8601String(),
            'restores' => $backup->restores->map(fn (BackupRestore $restore) => [
                'id' => $restore->id,
                'kind' => $restore->kind->value,
                'kindLabel' => $restore->kind->label(),
                'destination' => $restore->destination,
                'reason' => $restore->reason,
                'authorizedBy' => $restore->authorizer?->name,
                'authorizedAt' => $restore->authorized_at->toIso8601String(),
                'succeeded' => $restore->succeeded,
                'performedOn' => $restore->performed_on?->toDateString(),
                'outcome' => $restore->outcome,
                'recordedBy' => $restore->recorder?->name,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function schedule(BackupSchedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'name' => $schedule->name,
            'type' => $schedule->type->value,
            'typeLabel' => $schedule->type->label(),
            ...self::target($schedule),
            'frequency' => $schedule->frequency->value,
            'frequencyLabel' => $schedule->frequency->label(),
            'nextRunOn' => $schedule->next_run_on?->toDateString(),
            'overdue' => $schedule->isOverdue(),
            'retentionDays' => $schedule->retention_days,
            'storage' => $schedule->storage->value,
            'storageLabel' => $schedule->storage->label(),
            'location' => $schedule->location,
            'isActive' => $schedule->is_active,
            'notes' => $schedule->notes,
            'backupsCount' => (int) $schedule->backups_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function target(Backup|BackupSchedule $record): array
    {
        $client = $record->targetClient();

        return [
            'targetKind' => $record->targetKind(),
            'targetId' => $record->database_instance_id ?? $record->installation_id ?? $record->server_id,
            'targetName' => $record->databaseInstance->name ?? $record->installation->code ?? $record->server?->name,
            'database' => $record->databaseInstance ? ['id' => $record->databaseInstance->id, 'name' => $record->databaseInstance->name] : null,
            'installation' => $record->installation ? ['id' => $record->installation->id, 'code' => $record->installation->code] : null,
            'server' => $record->server ? ['id' => $record->server->id, 'name' => $record->server->name] : null,
            'client' => $client ? ['id' => $client->id, 'name' => $client->trade_name] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function form(): array
    {
        return [
            'types' => BackupType::options(),
            'storages' => BackupStorage::options(),
            'frequencies' => BackupFrequency::options(),
            'targets' => [
                'base' => DatabaseInstance::query()->whereNot('status', DatabaseStatus::Retired->value)->with('client:id,trade_name')->orderBy('name')->get()
                    ->map(fn (DatabaseInstance $database) => ['value' => (string) $database->id, 'label' => $database->name.' · '.($database->client->trade_name ?? 'Metaline')]),
                'instalacion' => Installation::query()->holdingResources()->with(['client:id,trade_name', 'product:id,name', 'project:id,name'])->orderBy('code')->get()
                    ->map(fn (Installation $installation) => ['value' => (string) $installation->id, 'label' => "{$installation->code} · {$installation->targetName()} · {$installation->client->trade_name}"]),
                'servidor' => Server::query()->orderBy('name')->get(['id', 'name'])
                    ->map(fn (Server $server) => ['value' => (string) $server->id, 'label' => $server->name]),
            ],
        ];
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        $ids = fn (string $field) => $logs->map(fn (AuditLog $log) => ($log->new_values ?? [])[$field] ?? null)->filter()->unique();
        $names = [
            'database_instance_id' => DatabaseInstance::query()->whereIn('id', $ids('database_instance_id'))->pluck('name', 'id'),
            'installation_id' => Installation::query()->whereIn('id', $ids('installation_id'))->pluck('code', 'id'),
            'server_id' => Server::query()->whereIn('id', $ids('server_id'))->pluck('name', 'id'),
        ];

        $display = fn (string $field, mixed $value) => match ($field) {
            'database_instance_id', 'installation_id', 'server_id' => $names[$field][$value] ?? "#{$value}",
            'type' => BackupType::tryFrom($value)?->label() ?? $value,
            'storage' => BackupStorage::tryFrom($value)?->label() ?? $value,
            'status' => BackupStatus::tryFrom($value)?->label() ?? $value,
            default => $value,
        };

        return $logs->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::LABELS, $display))->values()->all();
    }

    private const LABELS = [
        'name' => 'Nombre',
        'type' => 'Tipo',
        'database_instance_id' => 'Base de datos',
        'installation_id' => 'Instalación',
        'server_id' => 'Servidor',
        'storage' => 'Almacenamiento',
        'status' => 'Estado',
        'destination' => 'Destino',
    ];
}
