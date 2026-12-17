<?php

namespace App\Support;

use App\Enums\MaintenanceStatus;
use App\Enums\Priority;
use App\Enums\TicketCategory;
use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\CustomProject;
use App\Models\MaintenanceContract;
use App\Models\MaintenanceTerm;
use App\Models\ProjectDeployment;
use App\Models\SupportTicket;
use Illuminate\Support\Collection;

/**
 * Convierte instalaciones, contratos y tickets en los datos que recibe React.
 */
final class OperationPresenter
{
    /**
     * Requiere creator.
     *
     * @return array<string, mixed>
     */
    public static function deployment(ProjectDeployment $deployment): array
    {
        return [
            'id' => $deployment->id,
            'environment' => $deployment->environment->value,
            'environmentLabel' => $deployment->environment->label(),
            'version' => $deployment->version,
            'domain' => $deployment->domain,
            'server' => $deployment->server,
            'provider' => $deployment->provider,
            'databaseName' => $deployment->database_name,
            'deployedOn' => $deployment->deployed_on->toDateString(),
            'status' => $deployment->status->value,
            'statusLabel' => $deployment->status->label(),
            'notes' => $deployment->notes,
            'createdBy' => $deployment->creator?->name,
        ];
    }

    /**
     * Requiere project, client y terms.
     *
     * @param  bool  $withPrice  Soporte ve si hay contrato, pero no cuánto cuesta.
     * @return array<string, mixed>
     */
    public static function contract(MaintenanceContract $contract, bool $withPrice): array
    {
        $status = $contract->status();

        return [
            'id' => $contract->id,
            'code' => $contract->code,
            'name' => $contract->name,
            'project' => self::project($contract->project),
            'client' => ['id' => $contract->client_id, 'name' => $contract->client->trade_name],
            'startsOn' => $contract->term_starts_on->toDateString(),
            'endsOn' => $contract->ends_on->toDateString(),
            'daysLeft' => (int) today()->diffInDays($contract->ends_on),
            'endsSoon' => $status === MaintenanceStatus::Active
                && $contract->ends_on->lessThanOrEqualTo(today()->addDays(config('projects.maintenance_notice_days'))),
            'periodLabel' => $contract->billing_period->label(),
            'price' => $withPrice ? (float) $contract->price : null,
            'currency' => $withPrice ? $contract->currency->value : null,
            'status' => $status->value,
            'statusLabel' => $status->label(),
        ];
    }

    /**
     * Requiere además terms.creator.
     *
     * @param  Collection<int, array<string, mixed>>  $installments
     * @return array<string, mixed>
     */
    public static function contractDetail(MaintenanceContract $contract, Collection $installments, bool $withPrice, bool $withCharges): array
    {
        return [
            ...self::contract($contract, $withPrice),
            'scope' => $contract->scope,
            'conditions' => $contract->conditions,
            'billingPeriod' => $contract->billing_period->value,
            'nextStartsOn' => $contract->ends_on->addDay()->toDateString(),
            'terms' => $contract->terms->sortByDesc('number')->map(fn (MaintenanceTerm $term) => [
                'id' => $term->id,
                'number' => $term->number,
                'startsOn' => $term->starts_on->toDateString(),
                'endsOn' => $term->ends_on->toDateString(),
                'periodLabel' => $term->billing_period->label(),
                'price' => $withPrice ? (float) $term->price : null,
                'notes' => $term->notes,
                'createdBy' => $term->creator?->name,
                'createdAt' => $term->created_at->toIso8601String(),
            ])->values()->all(),
            'installments' => $withCharges ? $installments->map(fn (array $item) => [
                'startsOn' => $item['starts_on']->toDateString(),
                'endsOn' => $item['ends_on']->toDateString(),
                'amount' => (float) $item['amount'],
                'charge' => $item['charge'] ? SubscriptionPresenter::charge($item['charge']) : null,
            ])->values()->all() : null,
        ];
    }

    /**
     * Requiere project.client y responsible.
     *
     * @return array<string, mixed>
     */
    public static function ticket(SupportTicket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'code' => $ticket->code,
            'title' => $ticket->title,
            'project' => self::project($ticket->project),
            'client' => ['id' => $ticket->project->client_id, 'name' => $ticket->project->client->trade_name],
            'categoryLabel' => $ticket->category->label(),
            'priority' => $ticket->priority->value,
            'priorityLabel' => $ticket->priority->label(),
            'status' => $ticket->status->value,
            'statusLabel' => $ticket->status->label(),
            'isOpen' => $ticket->status->isOpen(),
            'responsible' => $ticket->responsible?->name,
            'reportedOn' => $ticket->reported_on->toDateString(),
            'resolvedOn' => $ticket->resolved_on?->toDateString(),
        ];
    }

    /**
     * Requiere además creator.
     *
     * @return array<string, mixed>
     */
    public static function ticketDetail(SupportTicket $ticket): array
    {
        return [
            ...self::ticket($ticket),
            'description' => $ticket->description,
            'category' => $ticket->category->value,
            'responsibleId' => $ticket->responsible_id !== null ? (string) $ticket->responsible_id : null,
            'solution' => $ticket->solution,
            'createdBy' => $ticket->creator?->name,
            'createdAt' => $ticket->created_at?->toIso8601String(),
        ];
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs, bool $withPrice = true): array
    {
        $display = fn (string $field, mixed $value) => match ($field) {
            'status' => TicketStatus::tryFrom($value)?->label() ?? $value,
            'priority' => Priority::tryFrom($value)?->label() ?? $value,
            'category' => TicketCategory::tryFrom($value)?->label() ?? $value,
            default => $value,
        };

        return $logs->map(function (AuditLog $log) use ($display, $withPrice) {
            $entry = AuditLogPresenter::entry($log, self::FIELD_LABELS, $display);

            if (! $withPrice) {
                $entry['changes'] = array_values(array_filter($entry['changes'], fn (array $change) => $change['field'] !== self::FIELD_LABELS['price']));
            }

            return $entry;
        })->values()->all();
    }

    /**
     * @return array{id: int, code: string|null, name: string}
     */
    private static function project(CustomProject $project): array
    {
        return ['id' => $project->id, 'code' => $project->code, 'name' => $project->name];
    }

    private const FIELD_LABELS = [
        'name' => 'Nombre',
        'scope' => 'Alcance',
        'conditions' => 'Condiciones',
        'period' => 'Período',
        'price' => 'Precio',
        'status' => 'Estado',
        'title' => 'Título',
        'description' => 'Descripción',
        'category' => 'Categoría',
        'priority' => 'Prioridad',
        'responsible' => 'Responsable',
        'reported_on' => 'Fecha del reporte',
    ];
}
