<?php

namespace App\Support;

use App\Enums\SecurityIncidentStatus;
use App\Enums\SecurityIncidentType;
use App\Enums\SecurityLevel;
use App\Models\SecurityEvent;
use App\Models\SecurityIncident;
use App\Models\SecurityIncidentUpdate;
use App\Models\User;
use App\Services\Security\IncidentService;

/**
 * Datos de los incidentes que recibe React.
 */
final class IncidentPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function incident(SecurityIncident $incident): array
    {
        return [
            'id' => $incident->id,
            'code' => $incident->code,
            'title' => $incident->title,
            'type' => $incident->type->value,
            'typeLabel' => $incident->type->label(),
            'level' => $incident->level->value,
            'levelLabel' => $incident->level->label(),
            'status' => $incident->status->value,
            'statusLabel' => $incident->status->label(),
            'detectedAt' => $incident->detected_at->toIso8601String(),
            'assignee' => $incident->assignee?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(SecurityIncident $incident): array
    {
        return [
            ...self::incident($incident),
            'description' => $incident->description,
            'assignedTo' => $incident->assigned_to,
            'resolvedAt' => $incident->resolved_at?->toIso8601String(),
            'closedAt' => $incident->closed_at?->toIso8601String(),
            'createdBy' => $incident->creator?->name,
            'createdAt' => $incident->created_at?->toIso8601String(),
            'updates' => $incident->updates->map(fn (SecurityIncidentUpdate $update) => [
                'id' => $update->id,
                'kind' => $update->kind,
                'summary' => $update->summary,
                'body' => $update->body,
                'user' => $update->user?->name ?? 'Cuenta eliminada',
                'at' => $update->created_at->toIso8601String(),
            ])->values()->all(),
            'events' => $incident->events->map(fn (SecurityEvent $event) => SecurityPresenter::eventDetail($event))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function form(): array
    {
        return [
            'types' => SecurityIncidentType::options(),
            'levels' => array_values(array_filter(SecurityLevel::options(), fn (array $option) => $option['value'] !== SecurityLevel::Info->value)),
            'assignees' => IncidentService::assignees()->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name]),
        ];
    }

    /**
     * Valores propuestos al crear un incidente desde un evento.
     *
     * @return array<string, mixed>
     */
    public static function fromEvent(SecurityEvent $event): array
    {
        $account = $event->user?->name ?? $event->email;

        return [
            'eventId' => $event->id,
            'title' => $event->event->label().($account ? " ({$account})" : ''),
            'description' => collect([$event->reason, $event->ip_address ? "IP: {$event->ip_address}" : null, "Evento del {$event->created_at->format('d/m/Y H:i')}."])->filter()->implode("\n"),
            'level' => $event->level === SecurityLevel::Info ? SecurityLevel::Low->value : $event->level->value,
            'detectedAt' => $event->created_at->format('Y-m-d\TH:i'),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function nextStatuses(SecurityIncident $incident): array
    {
        return SecurityIncidentStatus::options($incident->status->next());
    }
}
