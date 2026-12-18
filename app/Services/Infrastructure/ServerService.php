<?php

namespace App\Services\Infrastructure;

use App\Enums\ServerStatus;
use App\Models\Server;
use App\Models\ServerIncident;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Inventario de servidores. Registra lo que el equipo informa: no se
 * conecta con ningún servidor ni ejecuta nada en él.
 */
class ServerService
{
    /** Campos que se muestran en el historial al crear. */
    private const SUMMARY = ['name', 'provider_id', 'type', 'mode', 'client_id', 'public_ip', 'cpu_cores', 'ram_gb', 'storage_gb'];

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Server
    {
        return DB::transaction(function () use ($data, $actor) {
            $server = new Server($data);
            $server->forceFill(['status' => ServerStatus::Active, 'created_by' => $actor->id])->save();
            $server->forceFill(['code' => Server::codeFor($server->id)])->save();

            $this->audit->record($server, 'created', "Servidor {$server->code}: {$server->name}", new: array_filter($server->only(self::SUMMARY), fn ($value) => $value !== null));

            return $server;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Server $server, array $data): void
    {
        DB::transaction(function () use ($server, $data) {
            $server->fill($data);

            if (! $server->isDirty()) {
                return;
            }

            $changes = array_keys($server->getDirty());
            $old = Arr::only($server->getOriginal(), $changes);
            $server->save();

            $this->audit->record($server, 'updated', null, $old, $server->only($changes));
        });
    }

    public function changeStatus(Server $server, ServerStatus $status, ?string $note): void
    {
        DB::transaction(function () use ($server, $status, $note) {
            if ($server->status === $status) {
                throw ValidationException::withMessages(['status' => "El servidor ya está {$status->label()}."]);
            }

            $old = $server->status;
            $server->forceFill(['status' => $status])->save();

            $this->audit->record($server, 'status_changed', $note, ['status' => $old], ['status' => $status]);
        });
    }

    public function delete(Server $server): void
    {
        DB::transaction(function () use ($server) {
            if (! $server->canBeDeleted()) {
                throw ValidationException::withMessages(['record' => 'El servidor tiene incidencias, instalaciones, bases de datos, respaldos o costos: retíralo en lugar de eliminarlo.']);
            }

            $this->audit->record($server, 'deleted', "Servidor {$server->code} eliminado: {$server->name}", $server->only(self::SUMMARY));
            $server->delete();
        });
    }

    /**
     * @param  array{title: string, description?: string|null, severity: string, occurred_at: string}  $data
     */
    public function openIncident(Server $server, array $data, User $actor): ServerIncident
    {
        return DB::transaction(function () use ($server, $data, $actor) {
            $incident = $server->incidents()->make($data);
            $incident->forceFill(['created_by' => $actor->id])->save();

            $this->audit->record($server, 'incident_opened', "Incidencia: {$incident->title}", new: ['severity' => $incident->severity]);

            return $incident;
        });
    }

    public function resolveIncident(ServerIncident $incident, string $resolution, User $actor): void
    {
        DB::transaction(function () use ($incident, $resolution, $actor) {
            $incident = ServerIncident::query()->lockForUpdate()->findOrFail($incident->id);

            if (! $incident->isOpen()) {
                throw ValidationException::withMessages(['record' => 'La incidencia ya estaba resuelta.']);
            }

            $incident->forceFill(['resolved_at' => now(), 'resolution' => $resolution, 'resolved_by' => $actor->id])->save();

            $this->audit->record($incident->server, 'incident_resolved', "Incidencia resuelta: {$incident->title}. {$resolution}");
        });
    }
}
