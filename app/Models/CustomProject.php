<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Enums\SystemType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Sistema a la medida de un cliente. Solo lo modifica App\Services\Projects\
 * ProjectService, que valida los estados y guarda el historial.
 *
 * @property int $id
 * @property string|null $code
 * @property int $client_id
 * @property int|null $source_quotation_id
 * @property string $name
 * @property SystemType $system_type
 * @property string|null $description
 * @property int|null $responsible_id
 * @property ProjectStatus $status
 * @property Priority $priority
 * @property Carbon $requested_on
 * @property Carbon|null $starts_on
 * @property Carbon|null $due_on
 * @property Carbon|null $finished_on
 * @property string|null $budget
 * @property Currency $currency
 * @property string|null $notes
 * @property Carbon|null $archived_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class CustomProject extends Model
{
    use SoftDeletes;

    public const CODE_PREFIX = 'PRY-';

    protected $fillable = [
        'name', 'system_type', 'description', 'responsible_id', 'priority',
        'requested_on', 'starts_on', 'due_on', 'budget', 'currency', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'system_type' => SystemType::class,
            'status' => ProjectStatus::class,
            'priority' => Priority::class,
            'currency' => Currency::class,
            'budget' => 'decimal:2',
            'requested_on' => 'date',
            'starts_on' => 'date',
            'due_on' => 'date',
            'finished_on' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Cotizaciones del proyecto, incluida la que lo originó.
     *
     * @return HasMany<ProjectQuotation, $this>
     */
    public function quotations(): HasMany
    {
        return $this->hasMany(ProjectQuotation::class, 'project_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ProjectRequirement, $this>
     */
    public function requirements(): HasMany
    {
        return $this->hasMany(ProjectRequirement::class, 'project_id');
    }

    /**
     * @return HasMany<ProjectStage, $this>
     */
    public function stages(): HasMany
    {
        return $this->hasMany(ProjectStage::class, 'project_id');
    }

    /**
     * @return HasMany<ProjectTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'project_id');
    }

    /**
     * @return HasMany<ProjectDeliverable, $this>
     */
    public function deliverables(): HasMany
    {
        return $this->hasMany(ProjectDeliverable::class, 'project_id');
    }

    /**
     * Versiones de todos sus entregables.
     *
     * @return HasManyThrough<ProjectVersion, ProjectDeliverable, $this>
     */
    public function versions(): HasManyThrough
    {
        return $this->hasManyThrough(ProjectVersion::class, ProjectDeliverable::class, 'project_id', 'deliverable_id');
    }

    /**
     * @return HasMany<ProjectDeployment, $this>
     */
    public function deployments(): HasMany
    {
        return $this->hasMany(ProjectDeployment::class, 'project_id');
    }

    /**
     * @return HasMany<MaintenanceContract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(MaintenanceContract::class, 'project_id');
    }

    /**
     * @return HasMany<SupportTicket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'project_id');
    }

    /**
     * Plan de cobros.
     *
     * @return HasMany<ProjectMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class, 'project_id');
    }

    /**
     * Cuentas por cobrar del proyecto.
     *
     * @return MorphMany<FinancialObligation, $this>
     */
    public function charges(): MorphMany
    {
        return $this->morphMany(FinancialObligation::class, 'source');
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    /**
     * Pasó la fecha de entrega y sigue abierto.
     */
    public function isLate(): bool
    {
        return ! $this->status->isClosed() && $this->due_on !== null && $this->due_on->lessThan(today());
    }

    /**
     * Solo se elimina lo recién solicitado; lo demás se cancela o se archiva.
     */
    public function canBeDeleted(): bool
    {
        return $this->status === ProjectStatus::Requested
            && ! $this->charges()->exists()
            && ! $this->milestones()->exists()
            && ! $this->requirements()->exists()
            && ! $this->tasks()->exists()
            && ! $this->deliverables()->exists()
            && ! $this->deployments()->exists()
            && ! $this->contracts()->exists()
            && ! $this->tickets()->exists()
            && ! $this->quotations()->exists();
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNotIn('status', array_column(ProjectStatus::closed(), 'value'));
    }

    /**
     * Ni cancelados ni archivados: admiten cambios en su trabajo.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWorkable(Builder $query): void
    {
        $query->whereNull('archived_at')->where('status', '!=', ProjectStatus::Cancelled->value);
    }

    /**
     * Agrega tasks_progress: el avance promedio de sus tareas.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithProgress(Builder $query): void
    {
        $query->withAvg(['tasks as tasks_progress' => fn (Builder $tasks) => $tasks->counted()], 'progress');
    }

    /**
     * Equivale a isLate(), pero en SQL.
     *
     * @param  Builder<self>  $query
     */
    public function scopeLate(Builder $query): void
    {
        $query->open()->whereDate('due_on', '<', today());
    }

    /**
     * Búsqueda por código, nombre, cliente o NIT.
     *
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $query->where(fn (Builder $query) => $query
            ->where('code', 'like', $like)
            ->orWhere('name', 'like', $like)
            ->orWhereHas('client', fn (Builder $client) => $client
                ->where('trade_name', 'like', $like)
                ->orWhere('legal_name', 'like', $like)
                ->orWhere('tax_id', 'like', $like)));
    }
}
