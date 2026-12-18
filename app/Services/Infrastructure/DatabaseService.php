<?php

namespace App\Services\Infrastructure;

use App\Enums\DatabaseStatus;
use App\Models\DatabaseInstance;
use App\Models\DatabaseSize;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Inventario de bases de datos. Nada se ejecuta en el motor: solo se anota
 * lo que existe y lo que hizo el equipo.
 */
class DatabaseService
{
    private const SUMMARY = ['name', 'engine', 'version', 'client_id', 'installation_id', 'server_id'];

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): DatabaseInstance
    {
        return DB::transaction(function () use ($data, $actor) {
            $database = new DatabaseInstance($data);
            $database->forceFill(['status' => DatabaseStatus::Active, 'created_by' => $actor->id])->save();

            $this->audit->record($database, 'created', "Base de datos {$database->name}", new: array_filter($database->only(self::SUMMARY), fn ($value) => $value !== null));

            return $database;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(DatabaseInstance $database, array $data): void
    {
        DB::transaction(function () use ($database, $data) {
            $database->fill($data);

            if (! $database->isDirty()) {
                return;
            }

            $changes = array_keys($database->getDirty());
            $old = Arr::only($database->getOriginal(), $changes);
            $database->save();

            $this->audit->record($database, 'updated', null, $old, $database->only($changes));
        });
    }

    public function changeStatus(DatabaseInstance $database, DatabaseStatus $status, ?string $note): void
    {
        DB::transaction(function () use ($database, $status, $note) {
            if ($database->status === $status) {
                throw ValidationException::withMessages(['status' => "La base de datos ya está {$status->label()}."]);
            }

            // Al retirarse dejó libre su nombre: otra pudo ocuparlo.
            if ($database->status === DatabaseStatus::Retired && DatabaseInstance::nameTaken($database->name, $database->server_id, $database->id)) {
                throw ValidationException::withMessages(['status' => 'Otra base de datos en uso ya tiene ese nombre en el servidor.']);
            }

            $old = $database->status;
            $database->forceFill(['status' => $status])->save();

            $this->audit->record($database, 'status_changed', $note, ['status' => $old], ['status' => $status]);
        });
    }

    /**
     * @param  array{measured_on: string, size_mb: float}  $data
     */
    public function recordSize(DatabaseInstance $database, array $data, User $actor): void
    {
        DB::transaction(function () use ($database, $data, $actor) {
            $database = DatabaseInstance::query()->lockForUpdate()->findOrFail($database->id);

            if ($database->status === DatabaseStatus::Retired) {
                throw ValidationException::withMessages(['record' => 'La base de datos está retirada: ya no se mide.']);
            }

            $size = $database->sizes()->make($data);
            $size->forceFill(['created_by' => $actor->id])->save();
            $this->syncSize($database);

            $this->audit->record($database, 'size', 'Tamaño registrado', new: $size->only(['measured_on', 'size_mb']));
        });
    }

    /** Quita una medición anotada por error. */
    public function deleteSize(DatabaseInstance $database, DatabaseSize $size): void
    {
        DB::transaction(function () use ($database, $size) {
            $database = DatabaseInstance::query()->lockForUpdate()->findOrFail($database->id);

            $this->audit->record($database, 'size', 'Medición quitada', $size->only(['measured_on', 'size_mb']));
            $size->delete();
            $this->syncSize($database);
        });
    }

    /** Anota un cambio de configuración ya hecho en el motor. */
    public function recordConfiguration(DatabaseInstance $database, string $changedOn, string $description): void
    {
        $this->audit->record($database, 'configured', $description, new: ['changed_on' => $changedOn]);
    }

    public function delete(DatabaseInstance $database): void
    {
        DB::transaction(function () use ($database) {
            if (! $database->canBeDeleted()) {
                throw ValidationException::withMessages(['record' => 'La base de datos tiene mediciones o respaldos: cámbiala a Retirada.']);
            }

            $this->audit->record($database, 'deleted', "Base de datos {$database->name} eliminada del inventario", $database->only(self::SUMMARY));
            $database->delete();
        });
    }

    private function syncSize(DatabaseInstance $database): void
    {
        $latest = $database->sizes()->latest('measured_on')->latest('id')->first();

        $database->forceFill(['size_mb' => $latest?->size_mb, 'size_measured_on' => $latest?->measured_on])->save();
    }
}
