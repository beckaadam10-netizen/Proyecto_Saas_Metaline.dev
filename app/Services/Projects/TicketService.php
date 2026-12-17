<?php

namespace App\Services\Projects;

use App\Enums\TicketStatus;
use App\Models\CustomProject;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Projects\Concerns\ModifiesProject;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Tickets de soporte. También de proyectos finalizados, que es cuando más se
 * usan; no de los archivados ni cancelados.
 */
class TicketService
{
    use ModifiesProject;

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(CustomProject $project, array $data, User $actor): SupportTicket
    {
        return $this->operate($project, function () use ($project, $data, $actor) {
            $ticket = new SupportTicket($data);
            $ticket->forceFill(['project_id' => $project->id, 'status' => TicketStatus::Open, 'created_by' => $actor->id])->save();
            $ticket->forceFill(['code' => SupportTicket::codeFor($ticket->id)])->save();
            $this->audit->record($ticket, 'created', "Ticket {$ticket->code}");

            return $ticket;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(SupportTicket $ticket, array $data): void
    {
        $this->operate($ticket->project, function () use ($ticket, $data) {
            $ticket->refresh()->load('responsible:id,name');
            $previous = $ticket->responsible?->name;
            $ticket->fill($data);

            if (! $ticket->isDirty()) {
                return;
            }

            $changes = array_keys($ticket->getDirty());
            $old = Arr::only($ticket->getOriginal(), $changes);
            $ticket->save();
            $new = $ticket->only($changes);

            if (in_array('responsible_id', $changes, true)) {
                unset($old['responsible_id'], $new['responsible_id']);
                $old['responsible'] = $previous;
                $new['responsible'] = $ticket->load('responsible:id,name')->responsible?->name;
            }

            $this->audit->record($ticket, 'updated', null, $old, $new);
        });
    }

    /**
     * @param  string|null  $text  La solución al terminarlo, o el motivo al reabrirlo.
     */
    public function changeStatus(SupportTicket $ticket, TicketStatus $status, ?string $text): void
    {
        $this->operate($ticket->project, function () use ($ticket, $status, $text) {
            $ticket->refresh();
            $previous = $ticket->status;

            if ($previous === $status) {
                throw ValidationException::withMessages(['status' => "El ticket ya está {$status->label()}."]);
            }

            if ($previous->needsText($status) && blank($text)) {
                throw ValidationException::withMessages(['text' => $status->isOpen() ? 'Indica por qué se reabre.' : 'Escribe la solución aplicada, o por qué se cierra.']);
            }

            $ticket->status = $status;

            if ($previous->needsText($status)) {
                $ticket->solution = $status->isOpen() ? null : $text;
                $ticket->resolved_on = $status->isOpen() ? null : today();
            }

            $ticket->save();
            $this->audit->record($ticket, 'status_changed', $text, ['status' => $previous], ['status' => $status]);
        });
    }
}
