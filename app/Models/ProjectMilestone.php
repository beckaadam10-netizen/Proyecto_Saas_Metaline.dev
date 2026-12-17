<?php

namespace App\Models;

use App\Enums\MilestoneKind;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Cobro previsto de un proyecto. Su estado y lo pagado salen de la cuenta
 * por cobrar; no se guardan aquí.
 *
 * @property int $id
 * @property int $project_id
 * @property MilestoneKind $kind
 * @property string $name
 * @property string $amount
 * @property Carbon|null $due_on
 * @property int|null $obligation_id
 * @property int|null $created_by
 */
class ProjectMilestone extends Model
{
    protected $fillable = ['kind', 'name', 'amount', 'due_on'];

    protected function casts(): array
    {
        return ['kind' => MilestoneKind::class, 'amount' => 'decimal:2', 'due_on' => 'date'];
    }

    /**
     * @return BelongsTo<CustomProject, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(CustomProject::class, 'project_id');
    }

    /**
     * Para no consultar de más, debe cargarse con withPaid.
     *
     * @return BelongsTo<FinancialObligation, $this>
     */
    public function obligation(): BelongsTo
    {
        return $this->belongsTo(FinancialObligation::class, 'obligation_id');
    }

    /** Ya tiene una cuenta vigente: el plan no la puede cambiar. */
    public function isBilled(): bool
    {
        return $this->obligation !== null && $this->obligation->cancelled_at === null;
    }

    public function isCancelled(): bool
    {
        return $this->obligation !== null && $this->obligation->cancelled_at !== null;
    }

    /** La cuenta existía antes y se vinculó; no la generó el plan. */
    public function isLinked(): bool
    {
        return $this->obligation !== null && $this->obligation->source_key === null;
    }

    /**
     * Lo que ocupa del presupuesto. Un cobro cancelado no ocupa nada.
     */
    public function plannedCents(): int
    {
        return match (true) {
            $this->isCancelled() => 0,
            $this->isBilled() => Money::cents($this->obligation->amount),
            default => Money::cents($this->amount),
        };
    }
}
