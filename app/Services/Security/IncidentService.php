<?php

namespace App\Services\Security;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\SecurityIncidentStatus;
use App\Models\SecurityEvent;
use App\Models\SecurityIncident;
use App\Models\SecurityIncidentUpdate;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Incidentes de seguridad: registro, seguimiento y cierre.
 */
class IncidentService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?SecurityEvent $event, User $actor): SecurityIncident
    {
        return DB::transaction(function () use ($data, $event, $actor) {
            $incident = new SecurityIncident(Arr::except($data, ['assigned_to']));
            $incident->forceFill(['status' => SecurityIncidentStatus::Open, 'assigned_to' => $data['assigned_to'] ?? null, 'created_by' => $actor->id])->save();
            $incident->forceFill(['code' => SecurityIncident::codeFor($incident->id)])->save();

            $this->track($incident, SecurityIncidentUpdate::STATUS, $actor, 'Incidente registrado');
            $this->audit->record($incident, 'created', "Incidente {$incident->code}: {$incident->title}", new: $incident->only(['type', 'level', 'assigned_to']));

            if ($event !== null) {
                $this->linkEvent($incident, $event, $actor);
            }

            return $incident;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(SecurityIncident $incident, array $data, User $actor): void
    {
        DB::transaction(function () use ($incident, $data, $actor) {
            $incident = $this->lock($incident);
            $assignee = $data['assigned_to'] ?? null;
            $incident->fill(Arr::except($data, ['assigned_to']));
            $changes = array_keys($incident->getDirty());
            $old = Arr::only($incident->getOriginal(), $changes);

            if ($changes !== []) {
                $incident->save();
                $this->track($incident, SecurityIncidentUpdate::DATA, $actor, 'Datos modificados');
                $this->audit->record($incident, 'updated', null, $old, $incident->only($changes));
            }

            if ($incident->assigned_to !== $assignee) {
                $before = $incident->assigned_to;
                $incident->forceFill(['assigned_to' => $assignee])->save();
                $name = $assignee ? User::query()->whereKey($assignee)->value('name') : null;
                $this->track($incident, SecurityIncidentUpdate::ASSIGNMENT, $actor, $name ? "Responsable: {$name}" : 'Sin responsable');
                $this->audit->record($incident, 'assigned', $name, ['assigned_to' => $before], ['assigned_to' => $assignee]);
            }
        });
    }

    public function changeStatus(SecurityIncident $incident, SecurityIncidentStatus $status, string $note, User $actor): void
    {
        DB::transaction(function () use ($incident, $status, $note, $actor) {
            $incident = $this->lock($incident);
            $old = $incident->status;

            if (! in_array($status, $old->next(), true)) {
                throw ValidationException::withMessages(['status' => "No se puede pasar de {$old->label()} a {$status->label()}."]);
            }

            if ($status === SecurityIncidentStatus::Resolved && ! $incident->updates()->where('kind', SecurityIncidentUpdate::ACTION)->exists()) {
                throw ValidationException::withMessages(['status' => 'Registra primero qué acción correctiva se hizo.']);
            }

            $incident->forceFill([
                'status' => $status,
                'resolved_at' => match (true) {
                    $status === SecurityIncidentStatus::Resolved => now(),
                    $status->isPending() => null,
                    default => $incident->resolved_at,
                },
                'closed_at' => $status === SecurityIncidentStatus::Closed ? now() : null,
            ])->save();

            $this->track($incident, SecurityIncidentUpdate::STATUS, $actor, "{$old->label()} → {$status->label()}", $note);
            $this->audit->record($incident, 'status_changed', $note, ['status' => $old], ['status' => $status]);
        });
    }

    /** Observación o acción correctiva. */
    public function follow(SecurityIncident $incident, string $kind, string $body, User $actor): void
    {
        DB::transaction(function () use ($incident, $kind, $body, $actor) {
            $incident = $this->lock($incident);
            $this->track($incident, $kind, $actor, null, $body);
            $this->audit->record($incident, $kind === SecurityIncidentUpdate::ACTION ? 'corrective_action' : 'note_added', $body);
        });
    }

    /**
     * Cuentas que pueden hacerse cargo.
     *
     * @return Collection<int, User>
     */
    public static function assignees(): Collection
    {
        $roles = array_filter(Role::cases(), fn (Role $role) => $role->hasPermission(Permission::SecurityIncidentsManage));

        return User::query()->whereIn('role', array_map(fn (Role $role) => $role->value, $roles))->whereNull('deactivated_at')->orderBy('name')->get(['id', 'name']);
    }

    private function linkEvent(SecurityIncident $incident, SecurityEvent $event, User $actor): void
    {
        if ($event->security_incident_id !== null) {
            throw ValidationException::withMessages(['record' => 'Ese evento ya pertenece a otro incidente.']);
        }

        $event->forceFill([
            'security_incident_id' => $incident->id,
            // Deja de estar suelto por revisar: ahora se sigue en el incidente.
            'review' => SecurityEvent::REVIEW_DONE,
            'review_note' => $event->review_note ?? "Se sigue en el incidente {$incident->code}",
            'reviewed_at' => $event->reviewed_at ?? now(),
            'reviewed_by' => $event->reviewed_by ?? $actor->id,
        ])->save();
    }

    private function lock(SecurityIncident $incident): SecurityIncident
    {
        $incident = SecurityIncident::query()->lockForUpdate()->findOrFail($incident->id);

        if ($incident->status === SecurityIncidentStatus::Closed) {
            throw ValidationException::withMessages(['record' => 'El incidente está cerrado: ya no cambia.']);
        }

        return $incident;
    }

    private function track(SecurityIncident $incident, string $kind, User $actor, ?string $summary = null, ?string $body = null): void
    {
        $incident->updates()->create(['kind' => $kind, 'summary' => $summary, 'body' => $body, 'user_id' => $actor->id]);
    }
}
