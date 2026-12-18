<?php

namespace App\Services\Infrastructure;

use App\Enums\BackupStatus;
use App\Enums\RestoreKind;
use App\Models\Backup;
use App\Models\BackupRestore;
use App\Models\BackupSchedule;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registro de respaldos y restauraciones. No ejecuta copias, no borra
 * archivos ni restaura nada: anota lo que hizo el equipo.
 */
class BackupService
{
    private const SUMMARY = ['name', 'type', 'installation_id', 'database_instance_id', 'server_id', 'storage'];

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSchedule(array $data, User $actor): BackupSchedule
    {
        return DB::transaction(function () use ($data, $actor) {
            $schedule = new BackupSchedule($data);
            $schedule->forceFill(['is_active' => true, 'created_by' => $actor->id])->save();
            $this->audit->record($schedule, 'created', "Política de respaldo {$schedule->name}", new: $this->filled($schedule->only([...self::SUMMARY, 'frequency', 'retention_days'])));

            return $schedule;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSchedule(BackupSchedule $schedule, array $data): void
    {
        DB::transaction(function () use ($schedule, $data) {
            $schedule->fill($data);

            if (! $schedule->isDirty()) {
                return;
            }

            $changes = array_keys($schedule->getDirty());
            $old = Arr::only($schedule->getOriginal(), $changes);
            $schedule->save();
            $this->audit->record($schedule, 'updated', null, $old, $schedule->only($changes));
        });
    }

    public function toggleSchedule(BackupSchedule $schedule): void
    {
        DB::transaction(function () use ($schedule) {
            $schedule->forceFill(['is_active' => ! $schedule->is_active])->save();
            $this->audit->record($schedule, 'status_changed', $schedule->is_active ? 'Política activada' : 'Política pausada');
        });
    }

    public function deleteSchedule(BackupSchedule $schedule): void
    {
        DB::transaction(function () use ($schedule) {
            if (! $schedule->canBeDeleted()) {
                throw ValidationException::withMessages(['record' => 'La política tiene respaldos: páusala en lugar de eliminarla.']);
            }

            $this->audit->record($schedule, 'deleted', "Política de respaldo {$schedule->name} eliminada", $schedule->only(self::SUMMARY));
            $schedule->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Backup
    {
        return DB::transaction(function () use ($data, $actor) {
            $backup = new Backup($data);
            $backup->forceFill(['status' => BackupStatus::Scheduled, 'created_by' => $actor->id])->save();
            $backup->forceFill(['code' => Backup::codeFor($backup->id)])->save();
            $this->audit->record($backup, 'created', "Respaldo {$backup->code}: {$backup->name}", new: $this->filled($backup->only(self::SUMMARY)));

            return $backup;
        });
    }

    public function start(Backup $backup): void
    {
        $this->transition($backup, BackupStatus::Running, 'Inicio registrado', function (Backup $backup) {
            if ($backup->status !== BackupStatus::Scheduled) {
                throw ValidationException::withMessages(['record' => 'El respaldo ya está en ejecución.']);
            }

            $backup->started_at = now();
        });
    }

    /**
     * Da por bueno un respaldo que alguien comprobó.
     *
     * @param  array{started_at: string, finished_at: string, size_mb: float, storage: string, location: string, verification: string}  $data
     */
    public function complete(Backup $backup, array $data, User $actor): void
    {
        $this->transition($backup, BackupStatus::Completed, 'Copia comprobada: '.$data['verification'], function (Backup $backup) use ($data, $actor) {
            $finished = Carbon::parse($data['finished_at']);
            $schedule = $backup->schedule()->lockForUpdate()->first();

            $backup->forceFill([
                ...$data,
                'verified_at' => now(),
                'verified_by' => $actor->id,
                'keep_until' => $schedule?->retention_days ? $finished->copy()->addDays($schedule->retention_days) : null,
            ]);

            // Un respaldo fallido no mueve la fecha: el de ese día sigue faltando.
            if ($schedule?->next_run_on !== null) {
                $schedule->forceFill(['next_run_on' => $schedule->frequency->nextAfter($schedule->next_run_on, $finished)])->save();
            }
        });
    }

    public function fail(Backup $backup, string $finishedAt, string $reason): void
    {
        $this->transition($backup, BackupStatus::Failed, $reason, fn (Backup $backup) => $backup->forceFill(['finished_at' => $finishedAt, 'failure_reason' => $reason]));
    }

    public function cancel(Backup $backup, string $reason): void
    {
        $this->transition($backup, BackupStatus::Cancelled, $reason);
    }

    public function delete(Backup $backup): void
    {
        DB::transaction(function () use ($backup) {
            if (! $backup->canBeDeleted()) {
                throw ValidationException::withMessages(['record' => 'Solo se elimina un respaldo programado por error.']);
            }

            $this->audit->record($backup, 'deleted', "Respaldo {$backup->code} eliminado", $backup->only(self::SUMMARY));
            $backup->delete();
        });
    }

    /**
     * @param  array{destination: string, reason: string}  $data
     */
    public function authorizeRestore(Backup $backup, RestoreKind $kind, array $data, User $actor): void
    {
        DB::transaction(function () use ($backup, $kind, $data, $actor) {
            $backup = Backup::query()->lockForUpdate()->findOrFail($backup->id);

            if ($backup->status !== BackupStatus::Completed || $backup->verified_at === null) {
                throw ValidationException::withMessages(['record' => 'Solo se restaura un respaldo completado y verificado.']);
            }

            if ($backup->restores()->whereNull('succeeded')->exists()) {
                throw ValidationException::withMessages(['record' => 'Hay una restauración sin resultado: anótalo antes de autorizar otra.']);
            }

            $restore = $backup->restores()->make([...$data, 'kind' => $kind]);
            $restore->forceFill(['authorized_by' => $actor->id, 'authorized_at' => now()])->save();

            $this->audit->record($backup, 'restore_authorized', "{$kind->label()} autorizada. Motivo: {$data['reason']}", new: ['destination' => $data['destination']]);
        });
    }

    /**
     * @param  array{succeeded: bool, performed_on: string, outcome: string}  $data
     */
    public function recordRestore(Backup $backup, BackupRestore $restore, array $data, User $actor): void
    {
        DB::transaction(function () use ($backup, $restore, $data, $actor) {
            $restore = BackupRestore::query()->lockForUpdate()->findOrFail($restore->id);

            if ($restore->succeeded !== null) {
                throw ValidationException::withMessages(['record' => 'Esta restauración ya tiene su resultado.']);
            }

            $restore->forceFill([...$data, 'recorded_by' => $actor->id])->save();

            $this->audit->record($backup, $data['succeeded'] ? 'restore_succeeded' : 'restore_failed', "{$restore->kind->label()}: {$data['outcome']}", new: ['destination' => $restore->destination]);
        });
    }

    /**
     * @param  (callable(Backup): mixed)|null  $apply
     */
    private function transition(Backup $backup, BackupStatus $status, string $note, ?callable $apply = null): void
    {
        DB::transaction(function () use ($backup, $status, $note, $apply) {
            $backup = Backup::query()->lockForUpdate()->findOrFail($backup->id);

            if (! $backup->status->isOpen()) {
                throw ValidationException::withMessages(['record' => "El respaldo está {$backup->status->label()}: su resultado ya no cambia."]);
            }

            $old = $backup->status;
            $apply && $apply($backup);
            $backup->forceFill(['status' => $status])->save();

            $this->audit->record($backup, 'status_changed', mb_strimwidth($note, 0, 250, '…'), ['status' => $old], ['status' => $status]);
        });
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function filled(array $values): array
    {
        return array_filter($values, fn ($value) => $value !== null);
    }
}
