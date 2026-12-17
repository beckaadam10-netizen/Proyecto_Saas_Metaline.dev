<?php

namespace App\Support;

use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\ProjectMilestone;
use App\Services\Projects\MilestoneService;

/**
 * Convierte el plan de cobros de un proyecto en los datos que recibe React.
 */
final class MilestonePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function plan(CustomProject $project): array
    {
        $plan = MilestoneService::plan($project);
        $active = $plan->reject(fn (ProjectMilestone $milestone) => $milestone->isCancelled());
        $billed = $active->filter(fn (ProjectMilestone $milestone) => $milestone->isBilled());
        $budget = Money::cents($project->budget);
        $planned = $active->sum(fn (ProjectMilestone $milestone) => $milestone->plannedCents());
        $collected = $billed->sum(fn (ProjectMilestone $milestone) => $milestone->obligation->paidCents());

        return [
            'currency' => $project->currency->value,
            'budget' => $budget / 100,
            'planned' => $planned / 100,
            'unplanned' => max(0, $budget - $planned) / 100,
            'billed' => $billed->sum(fn (ProjectMilestone $milestone) => $milestone->plannedCents()) / 100,
            'collected' => $collected / 100,
            'pending' => max(0, $budget - $collected) / 100,
            'items' => $plan->map(fn (ProjectMilestone $milestone) => [
                'id' => $milestone->id,
                'kind' => $milestone->kind->value,
                'kindLabel' => $milestone->kind->label(),
                'name' => $milestone->name,
                'amount' => (float) ($milestone->obligation?->amount ?? $milestone->amount),
                'dueOn' => ($milestone->obligation !== null ? $milestone->obligation->due_on : $milestone->due_on)?->toDateString(),
                'linked' => $milestone->isLinked(),
                'obligation' => $milestone->obligation ? SubscriptionPresenter::charge($milestone->obligation) : null,
            ])->values()->all(),
        ];
    }

    /**
     * Cuentas del cliente que se pueden sumar al plan: sueltas, vigentes y
     * en la misma moneda.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function linkable(CustomProject $project): array
    {
        return FinancialObligation::query()
            ->where('client_id', $project->client_id)
            ->where('currency', $project->currency->value)
            ->whereNull('source_type')
            ->whereNull('cancelled_at')
            ->latest('id')
            ->get()
            ->map(fn (FinancialObligation $obligation) => [
                'value' => (string) $obligation->id,
                'label' => "{$obligation->code} · {$obligation->concept} (".DocumentPdf::money($obligation->amount, $obligation->currency).')',
            ])
            ->all();
    }
}
