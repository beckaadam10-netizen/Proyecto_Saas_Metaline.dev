<?php

namespace App\Support;

use App\Enums\Currency;
use App\Enums\Permission;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Enums\Role;
use App\Enums\SystemType;
use App\Models\AuditLog;
use App\Models\CustomProject;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Convierte los sistemas a la medida en los datos que recibe React.
 */
final class ProjectPresenter
{
    /**
     * Requiere client y responsible.
     *
     * @param  bool  $withBudget  Si el usuario puede ver importes.
     * @return array<string, mixed>
     */
    public static function listItem(CustomProject $project, bool $withBudget): array
    {
        return [
            'id' => $project->id,
            'code' => $project->code,
            'name' => $project->name,
            'client' => ['id' => $project->client_id, 'name' => $project->client->trade_name],
            'systemTypeLabel' => $project->system_type->label(),
            'responsible' => $project->responsible?->name,
            'status' => $project->status->value,
            'statusLabel' => $project->status->label(),
            'priority' => $project->priority->value,
            'priorityLabel' => $project->priority->label(),
            'dueOn' => $project->due_on?->toDateString(),
            'daysLeft' => $project->due_on ? (int) today()->diffInDays($project->due_on) : null,
            'isLate' => $project->isLate(),
            'archived' => $project->archived_at !== null,
            // Solo con el scope withProgress; null si no tiene tareas.
            'progress' => isset($project->tasks_progress) ? (int) floor((float) $project->tasks_progress) : null,
            'budget' => $withBudget && $project->budget !== null ? (float) $project->budget : null,
            'currency' => $withBudget ? $project->currency->value : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(CustomProject $project, bool $withBudget): array
    {
        return [
            ...self::listItem($project, $withBudget),
            'description' => $project->description,
            'notes' => $project->notes,
            'requestedOn' => $project->requested_on->toDateString(),
            'startsOn' => $project->starts_on?->toDateString(),
            'finishedOn' => $project->finished_on?->toDateString(),
            'createdBy' => $project->creator?->name,
            'createdAt' => $project->created_at?->toIso8601String(),
        ];
    }

    /**
     * Datos para el formulario de edición.
     *
     * @return array<string, mixed>
     */
    public static function form(CustomProject $project, bool $withBudget): array
    {
        return [
            'id' => $project->id,
            'code' => $project->code,
            'client' => $project->client->trade_name,
            'name' => $project->name,
            'system_type' => $project->system_type->value,
            'description' => $project->description ?? '',
            'responsible_id' => $project->responsible_id !== null ? (string) $project->responsible_id : '',
            'priority' => $project->priority->value,
            'requested_on' => $project->requested_on->toDateString(),
            'starts_on' => $project->starts_on?->toDateString() ?? '',
            'due_on' => $project->due_on?->toDateString() ?? '',
            'budget' => $withBudget ? $project->budget ?? '' : '',
            'currency' => $withBudget ? $project->currency->value : '',
            'notes' => $project->notes ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function formOptions(?int $currentResponsible = null): array
    {
        return [
            'systemTypes' => SystemType::options(),
            'priorities' => Priority::options(),
            'currencies' => Currency::options(),
            'responsibles' => self::responsibleOptions($currentResponsible),
        ];
    }

    /**
     * Usuarios que pueden ver proyectos, y el que ya estaba asignado.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function responsibleOptions(?int $include = null): array
    {
        $roles = array_filter(Role::cases(), fn (Role $role) => $role->hasPermission(Permission::ProjectsView));

        return User::query()
            ->where(fn ($query) => $query->whereIn('role', array_column($roles, 'value'))->orWhere('id', $include))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name])
            ->all();
    }

    /**
     * El historial tampoco muestra importes a quien no puede verlos.
     *
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs, bool $withBudget): array
    {
        $display = fn (string $field, mixed $value) => match ($field) {
            'status' => ProjectStatus::tryFrom($value)?->label() ?? $value,
            'priority' => Priority::tryFrom($value)?->label() ?? $value,
            'system_type' => SystemType::tryFrom($value)?->label() ?? $value,
            default => is_string($value) ? Str::limit($value, 200) : $value,
        };

        if (! $withBudget) {
            $logs = $logs->reject(fn (AuditLog $log) => str_starts_with($log->event, 'milestone_'));
        }

        return $logs->map(function (AuditLog $log) use ($display, $withBudget) {
            $entry = AuditLogPresenter::entry($log, self::FIELD_LABELS, $display);

            if (! $withBudget) {
                $hidden = [self::FIELD_LABELS['budget'], self::FIELD_LABELS['currency']];
                $entry['changes'] = array_values(array_filter($entry['changes'], fn (array $change) => ! in_array($change['field'], $hidden, true)));
            }

            return $entry;
        })->values()->all();
    }

    private const FIELD_LABELS = [
        'name' => 'Nombre',
        'system_type' => 'Tipo de sistema',
        'description' => 'Descripción',
        'responsible' => 'Responsable',
        'status' => 'Estado',
        'priority' => 'Prioridad',
        'requested_on' => 'Solicitud',
        'starts_on' => 'Inicio',
        'due_on' => 'Entrega estimada',
        'budget' => 'Presupuesto',
        'currency' => 'Moneda',
        'notes' => 'Observaciones',
    ];
}
