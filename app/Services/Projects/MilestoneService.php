<?php

namespace App\Services\Projects;

use App\Enums\MilestoneKind;
use App\Enums\ProjectStatus;
use App\Enums\ServiceType;
use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\ProjectMilestone;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Billing\Concerns\LocksClientAccount;
use App\Support\Money;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Plan de cobros de un proyecto y su enlace con las cuentas por cobrar.
 *
 * Los pagos, los saldos y los reembolsos siguen en Pagos y facturación: el
 * plan solo genera las cuentas y lee su estado.
 */
class MilestoneService
{
    use LocksClientAccount;

    /** Planes rápidos: porcentaje, tipo y nombre. El último recibe el resto. */
    public const PRESETS = [
        '50-50' => [[50, MilestoneKind::Advance, 'Anticipo'], [50, MilestoneKind::Delivery, 'Saldo contra entrega']],
        '40-30-30' => [[40, MilestoneKind::Advance, 'Anticipo'], [30, MilestoneKind::Stage, 'Avance del desarrollo'], [30, MilestoneKind::Delivery, 'Saldo contra entrega']],
        '100' => [[100, MilestoneKind::Delivery, 'Pago único']],
    ];

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function add(CustomProject $project, array $data, User $actor): void
    {
        $this->operate($project, function () use ($project, $data, $actor) {
            $this->ensureFits($project, Money::cents($data['amount']), null);
            $this->insert($project, $data, $actor);
            $this->audit->record($project, 'milestone_added', $this->describe($project, $data['name'], $data['amount']));
        });
    }

    /**
     * Reparte el presupuesto completo en un plan habitual.
     */
    public function addPreset(CustomProject $project, string $preset, User $actor): void
    {
        $this->operate($project, function () use ($project, $preset, $actor) {
            if ($project->milestones()->exists()) {
                throw ValidationException::withMessages(['record' => 'El proyecto ya tiene un plan de cobros.']);
            }

            $total = Money::cents($project->budget);
            $left = $total;
            $parts = self::PRESETS[$preset];

            foreach ($parts as $index => [$percent, $kind, $name]) {
                $cents = $index === array_key_last($parts) ? $left : intdiv($total * $percent, 100);
                $left -= $cents;

                if ($cents > 0) {
                    $this->insert($project, ['kind' => $kind, 'name' => $name, 'amount' => Money::fromCents($cents)], $actor);
                }
            }

            $this->audit->record($project, 'milestone_added', "Plan de cobros {$preset}");
        });
    }

    /**
     * Solo mientras no tenga una cuenta vigente.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(CustomProject $project, ProjectMilestone $milestone, array $data): void
    {
        $this->operate($project, function () use ($project, $milestone, $data) {
            $milestone->refresh();

            if ($milestone->obligation_id !== null) {
                throw ValidationException::withMessages(['record' => 'Este cobro ya se generó. Para cambiar el importe, cancela la cuenta y genera otra.']);
            }

            $this->ensureFits($project, Money::cents($data['amount']), $milestone);
            $old = $this->describe($project, $milestone->name, $milestone->amount);
            $milestone->fill($data);

            if ($milestone->isDirty()) {
                $milestone->save();
                $this->audit->record($project, 'milestone_updated', "{$old} → {$this->describe($project, $milestone->name, $milestone->amount)}");
            }
        });
    }

    /**
     * Quita un cobro del plan. Si la cuenta estaba vinculada, vuelve a quedar
     * suelta; una generada hay que cancelarla primero.
     */
    public function remove(CustomProject $project, ProjectMilestone $milestone): void
    {
        $this->operate($project, function () use ($project, $milestone) {
            $milestone->refresh();

            if ($milestone->isLinked()) {
                $obligation = $milestone->obligation;
                $obligation->forceFill(['source_type' => null, 'source_id' => null])->save();
                $this->audit->record($obligation, 'unlinked', "Desvinculada de {$project->code}");
            } elseif ($milestone->isBilled()) {
                throw ValidationException::withMessages(['record' => "Cancela primero la cuenta {$milestone->obligation->code}."]);
            }

            $milestone->delete();
            $this->audit->record($project, 'milestone_removed', $this->describe($project, $milestone->name, $milestone->amount));
        }, allowClosed: true);
    }

    /**
     * Crea la cuenta por cobrar. Desde ahí se registra el pago.
     */
    public function charge(CustomProject $project, ProjectMilestone $milestone, string $dueOn, User $actor): FinancialObligation
    {
        return $this->operate($project, function () use ($project, $milestone, $dueOn, $actor) {
            $milestone->refresh();

            if ($milestone->isBilled()) {
                throw ValidationException::withMessages(['record' => "Este cobro ya tiene su cuenta: {$milestone->obligation->code}."]);
            }

            // Uno cancelado no ocupaba presupuesto: al repetirlo, vuelve a contar.
            $this->ensureFits($project, Money::cents($milestone->amount), $milestone, 'record');

            $obligation = new FinancialObligation([
                'service_type' => ServiceType::Project,
                'concept' => Str::limit("{$project->code}: {$milestone->name}, {$project->name}", 147),
                'currency' => $project->currency,
                'amount' => $milestone->amount,
                'issued_on' => today(),
                'due_on' => $dueOn,
            ]);
            $obligation->forceFill([
                'client_id' => $project->client_id,
                'source_type' => $project->getMorphClass(),
                'source_id' => $project->id,
                'source_key' => "proyecto:{$project->id}:cobro:{$milestone->id}:".($milestone->obligation_id ?? 0),
                'created_by' => $actor->id,
            ])->save();
            $obligation->forceFill(['code' => FinancialObligation::codeFor($obligation->id)])->save();
            $milestone->forceFill(['obligation_id' => $obligation->id, 'due_on' => $dueOn])->save();

            $this->audit->record($obligation, 'created', "Cobro de {$project->code}", new: [
                'concept' => $obligation->concept,
                'due_on' => $obligation->due_on,
                'amount' => "{$obligation->amount} {$obligation->currency->value}",
            ]);
            $this->audit->record($project, 'milestone_charged', $this->describe($project, $milestone->name, $milestone->amount).", {$obligation->code}");

            return $obligation;
        });
    }

    /**
     * Suma al plan una cuenta que ya existía, con los pagos que tenga.
     */
    public function link(CustomProject $project, FinancialObligation $obligation, MilestoneKind $kind, User $actor): void
    {
        $this->operate($project, function () use ($project, $obligation, $kind, $actor) {
            $obligation->refresh();

            $problem = match (true) {
                $obligation->client_id !== $project->client_id => 'Esa cuenta no es de este cliente.',
                $obligation->source_type !== null => 'Esa cuenta ya pertenece a una suscripción o a un proyecto.',
                $obligation->cancelled_at !== null => 'Esa cuenta está cancelada.',
                $obligation->currency !== $project->currency => "Esa cuenta está en {$obligation->currency->value} y el proyecto, en {$project->currency->value}.",
                default => null,
            };

            if ($problem !== null) {
                throw ValidationException::withMessages(['obligation_id' => $problem]);
            }

            $this->ensureFits($project, Money::cents($obligation->amount), null, 'obligation_id');

            $obligation->forceFill([
                'source_type' => $project->getMorphClass(),
                'source_id' => $project->id,
                // "Otro servicio" deja de ser cierto al saber de qué proyecto es.
                'service_type' => $obligation->service_type === ServiceType::Other ? ServiceType::Project : $obligation->service_type,
            ])->save();

            $milestone = $this->insert($project, [
                'kind' => $kind,
                'name' => Str::limit($obligation->concept, 117),
                'amount' => $obligation->amount,
                'due_on' => $obligation->due_on,
            ], $actor);
            $milestone->forceFill(['obligation_id' => $obligation->id])->save();

            $this->audit->record($obligation, 'linked', "Vinculada a {$project->code}");
            $this->audit->record($project, 'milestone_linked', "{$obligation->code}: {$this->describe($project, $obligation->concept, $obligation->amount)}");
        });
    }

    /**
     * @return Collection<int, ProjectMilestone>
     */
    public static function plan(CustomProject $project): Collection
    {
        return $project->milestones()
            ->with(['obligation' => fn ($obligation) => $obligation->withPaid()])
            ->orderByRaw('due_on IS NULL')
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();
    }

    /**
     * El presupuesto no puede quedar por debajo de lo que ya se planificó.
     */
    public static function ensureBudgetCovers(CustomProject $project, ?string $budget, string $field): void
    {
        $planned = self::plan($project)->sum(fn (ProjectMilestone $milestone) => $milestone->plannedCents());

        if ($planned > Money::cents($budget)) {
            throw ValidationException::withMessages([
                $field => 'El plan de cobros suma '.Money::fromCents($planned)." {$project->currency->value}: el presupuesto no puede ser menor. Ajusta primero el plan.",
            ]);
        }
    }

    private function ensureFits(CustomProject $project, int $cents, ?ProjectMilestone $except, string $field = 'amount'): void
    {
        $planned = self::plan($project)
            ->reject(fn (ProjectMilestone $milestone) => $milestone->is($except))
            ->sum(fn (ProjectMilestone $milestone) => $milestone->plannedCents());
        $left = Money::cents($project->budget) - $planned;

        if ($cents > $left) {
            throw ValidationException::withMessages([
                $field => 'Supera lo que queda del presupuesto por planificar: '.Money::fromCents(max(0, $left))." {$project->currency->value}.",
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function insert(CustomProject $project, array $data, User $actor): ProjectMilestone
    {
        $milestone = new ProjectMilestone(Arr::only($data, ['kind', 'name', 'amount', 'due_on']));
        $milestone->forceFill(['project_id' => $project->id, 'created_by' => $actor->id])->save();

        return $milestone;
    }

    private function describe(CustomProject $project, string $name, string|float $amount): string
    {
        return "{$name}, ".Money::fromCents(Money::cents($amount))." {$project->currency->value}";
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    private function operate(CustomProject $project, Closure $operation, bool $allowClosed = false): mixed
    {
        return $this->forClient($project->client_id, function () use ($project, $operation, $allowClosed) {
            $project->refresh();

            if ($project->archived_at !== null || ($project->status === ProjectStatus::Cancelled && ! $allowClosed)) {
                throw ValidationException::withMessages(['record' => 'El proyecto está cancelado o archivado: su plan de cobros ya no se puede modificar.']);
            }

            if ($project->budget === null) {
                throw ValidationException::withMessages(['record' => 'Registra primero el presupuesto del proyecto.']);
            }

            return $operation();
        });
    }
}
