<?php

namespace App\Services\Projects;

use App\Enums\Currency;
use App\Enums\MaintenancePeriod;
use App\Enums\ServiceType;
use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\MaintenanceContract;
use App\Models\MaintenanceTerm;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Projects\Concerns\ModifiesProject;
use App\Support\Money;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Contratos de mantenimiento, sus renovaciones y sus cuotas.
 *
 * Cada cuota genera una cuenta por cobrar en Pagos y facturación. No pagarla
 * no cancela ni suspende nada.
 */
class MaintenanceService
{
    use ModifiesProject;

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(CustomProject $project, array $data, User $actor): MaintenanceContract
    {
        return $this->operate($project, function () use ($project, $data, $actor) {
            $contract = new MaintenanceContract(Arr::only($data, ['name', 'scope', 'conditions']));
            $contract->forceFill([
                'project_id' => $project->id,
                'client_id' => $project->client_id,
                'currency' => Currency::from($data['currency']),
                'created_by' => $actor->id,
                ...$this->termColumns($data),
            ])->save();
            $contract->forceFill(['code' => MaintenanceContract::codeFor($contract->id)])->save();
            $this->addTerm($contract, 1, $data, $actor);
            $this->audit->record($contract, 'created', "Contrato {$contract->code}", new: $this->describeTerm($contract));

            $this->generateDue($contract, $actor);

            return $contract;
        });
    }

    /**
     * Lo que no cambia fechas ni precio.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(MaintenanceContract $contract, array $data): void
    {
        $this->operateOn($contract, function () use ($contract, $data) {
            $this->ensureActive($contract);
            $contract->fill(Arr::only($data, ['name', 'scope', 'conditions']));

            if ($contract->isDirty()) {
                $changes = array_keys($contract->getDirty());
                $old = Arr::only($contract->getOriginal(), $changes);
                $contract->save();
                $this->audit->record($contract, 'updated', null, $old, $contract->only($changes));
            }
        });
    }

    /**
     * Otro período, con su precio. El anterior se conserva.
     *
     * @param  array<string, mixed>  $data
     */
    public function renew(MaintenanceContract $contract, array $data, User $actor): void
    {
        $this->operateOn($contract, function () use ($contract, $data, $actor) {
            $this->ensureActive($contract);

            if (! $contract->canRenew()) {
                throw ValidationException::withMessages(['record' => 'Solo se renueva desde '.config('projects.maintenance_renewal_days').' días antes de que termine.']);
            }

            $next = $contract->ends_on->addDay();
            $start = Date::parse($data['starts_on'])->startOfDay();

            // Sin interrupción o, si quedó vencido, desde una fecha que ya llegó.
            if (! $start->equalTo($next) && ($start->lessThan($next) || $start->greaterThan(today()))) {
                throw ValidationException::withMessages(['starts_on' => "Debe empezar el {$next->format('d/m/Y')} o, si hubo una pausa, en una fecha posterior que ya haya llegado."]);
            }

            $contract->forceFill($this->termColumns($data))->save();
            $this->addTerm($contract, (int) $contract->terms()->max('number') + 1, $data, $actor);
            $this->audit->record($contract, 'renewed', $data['notes'] ?? null, new: $this->describeTerm($contract));

            $this->generateDue($contract, $actor);
        });
    }

    /**
     * Conserva el historial y cierra las cuotas futuras que nadie pagó. Las
     * ya vencidas o en curso se siguen debiendo.
     */
    public function cancel(MaintenanceContract $contract, string $reason): void
    {
        $this->operateOn($contract, function () use ($contract, $reason) {
            $this->ensureActive($contract);
            $contract->forceFill(['cancelled_at' => now()])->save();

            foreach ($this->installments($contract) as $installment) {
                $charge = $installment['charge'];

                if ($charge !== null && $installment['starts_on']->greaterThan(today()) && $charge->cancelled_at === null && ! $charge->isInUse()) {
                    $charge->forceFill(['cancelled_at' => now()])->save();
                    $this->audit->record($charge, 'cancelled', "Motivo: se canceló {$contract->code}");
                }
            }

            $this->audit->record($contract, 'cancelled', "Motivo: {$reason}");
        }, evenIfClosed: true);
    }

    /**
     * Genera a mano la cuenta de una cuota, también si la anterior se canceló.
     */
    public function charge(MaintenanceContract $contract, string $startsOn, User $actor): FinancialObligation
    {
        return $this->operateOn($contract, function () use ($contract, $startsOn, $actor) {
            $this->ensureActive($contract);
            $installment = $this->installments($contract)->first(fn (array $item) => $item['starts_on']->toDateString() === $startsOn)
                ?? throw ValidationException::withMessages(['record' => 'Esa cuota no es de este contrato.']);
            $charge = $installment['charge'];

            if ($charge !== null && $charge->cancelled_at === null) {
                throw ValidationException::withMessages(['record' => "Esta cuota ya tiene su cuenta: {$charge->code}."]);
            }

            if (Money::cents($installment['amount']) === 0) {
                throw ValidationException::withMessages(['record' => 'Esta cuota no tiene importe que cobrar.']);
            }

            // La cancelada conserva su historial, pero cede su lugar.
            $charge?->forceFill(['source_key' => "{$charge->source_key}:cancelada:{$charge->id}"])->save();

            return $this->generate($contract, $installment, $actor);
        });
    }

    /**
     * Genera lo que corresponde por fecha. Repetirla no tiene efecto, y una
     * cuenta cancelada no vuelve a aparecer sola.
     */
    public function chargeDue(MaintenanceContract $contract): int
    {
        return $this->operateOn($contract, fn () => $contract->cancelled_at === null ? $this->generateDue($contract, null) : 0);
    }

    /**
     * Cuotas de todos los períodos acordados, con su cuenta si la tienen.
     *
     * @return Collection<int, array{starts_on: CarbonInterface, ends_on: CarbonInterface, amount: string, registered_on: CarbonInterface, charge: FinancialObligation|null}>
     */
    public function installments(MaintenanceContract $contract): Collection
    {
        $charges = $contract->charges()->withPaid()->get()->keyBy('source_key');

        return $contract->terms()->get()->flatMap(function (MaintenanceTerm $term) use ($contract, $charges) {
            $installments = [];
            $months = $term->billing_period->months();

            for ($number = 0, $start = $term->starts_on; $start->lessThanOrEqualTo($term->ends_on); $number++) {
                $next = $months === null ? $term->ends_on->addDay() : $term->starts_on->addMonthsNoOverflow($months * ($number + 1));
                $installments[] = [
                    'starts_on' => $start,
                    'ends_on' => $next->subDay()->min($term->ends_on),
                    'amount' => $term->price,
                    'registered_on' => $term->created_at->startOfDay(),
                    'charge' => $charges->get($this->key($contract, $start)),
                ];
                $start = $next;
            }

            return $installments;
        })->values();
    }

    /**
     * Solo desde que se registró el período: lo anterior pudo cobrarse fuera
     * del sistema y se genera a mano.
     */
    private function generateDue(MaintenanceContract $contract, ?User $actor): int
    {
        $limit = today()->addDays(config('projects.maintenance_charge_days_before'));
        $due = $this->installments($contract)->filter(fn (array $item) => $item['charge'] === null
            && $item['starts_on']->lessThanOrEqualTo($limit)
            && $item['starts_on']->greaterThanOrEqualTo($item['registered_on'])
            && Money::cents($item['amount']) > 0);

        $due->each(fn (array $item) => $this->generate($contract, $item, $actor));

        return $due->count();
    }

    /**
     * @param  array<string, mixed>  $installment
     */
    private function generate(MaintenanceContract $contract, array $installment, ?User $actor): FinancialObligation
    {
        $period = $installment['starts_on']->format('d/m/Y').' – '.$installment['ends_on']->format('d/m/Y');
        $obligation = new FinancialObligation([
            'service_type' => ServiceType::Maintenance,
            'concept' => Str::limit("{$contract->code}: {$contract->name}, {$period}", 147),
            'currency' => $contract->currency,
            'amount' => $installment['amount'],
            'issued_on' => today(),
            'due_on' => $installment['starts_on']->max(today()),
        ]);
        $obligation->forceFill([
            'client_id' => $contract->client_id,
            'source_type' => $contract->getMorphClass(),
            'source_id' => $contract->id,
            'source_key' => $this->key($contract, $installment['starts_on']),
            'created_by' => $actor?->id,
        ])->save();
        $obligation->forceFill(['code' => FinancialObligation::codeFor($obligation->id)])->save();

        $this->audit->record($obligation, 'created', "Cuota de {$contract->code}", new: [
            'concept' => $obligation->concept,
            'due_on' => $obligation->due_on,
            'amount' => "{$obligation->amount} {$obligation->currency->value}",
        ]);

        return $obligation;
    }

    private function key(MaintenanceContract $contract, CarbonInterface $start): string
    {
        return "mantenimiento:{$contract->id}:{$start->toDateString()}";
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function termColumns(array $data): array
    {
        return [
            'term_starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'billing_period' => MaintenancePeriod::from($data['billing_period']),
            'price' => $data['price'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function addTerm(MaintenanceContract $contract, int $number, array $data, User $actor): void
    {
        $contract->terms()->create([
            ...Arr::only($data, ['starts_on', 'ends_on', 'billing_period', 'price', 'notes']),
            'number' => $number,
            'created_by' => $actor->id,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function describeTerm(MaintenanceContract $contract): array
    {
        return [
            'period' => "{$contract->term_starts_on->format('d/m/Y')} – {$contract->ends_on->format('d/m/Y')}",
            'price' => Money::fromCents(Money::cents($contract->price))." {$contract->currency->value}, {$contract->billing_period->label()}",
        ];
    }

    private function ensureActive(MaintenanceContract $contract): void
    {
        if ($contract->cancelled_at !== null) {
            throw ValidationException::withMessages(['record' => 'El contrato está cancelado y ya no se puede modificar.']);
        }
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @param  bool  $evenIfClosed  Cancelarlo debe ser posible aunque el proyecto esté cancelado.
     * @return T
     */
    private function operateOn(MaintenanceContract $contract, Closure $operation, bool $evenIfClosed = false): mixed
    {
        $refreshed = function () use ($contract, $operation) {
            $contract->refresh();

            return $operation();
        };

        return $evenIfClosed ? $this->forClient($contract->client_id, $refreshed) : $this->operate($contract->project, $refreshed);
    }
}
