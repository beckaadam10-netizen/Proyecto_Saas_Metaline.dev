<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\TicketCategory;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Solicitud de soporte sobre un proyecto.
 *
 * @property int $id
 * @property string|null $code
 * @property int $project_id
 * @property string $title
 * @property string|null $description
 * @property TicketCategory $category
 * @property Priority $priority
 * @property TicketStatus $status
 * @property int|null $responsible_id
 * @property Carbon $reported_on
 * @property string|null $solution
 * @property Carbon|null $resolved_on
 * @property Carbon|null $created_at
 */
class SupportTicket extends Model
{
    public const CODE_PREFIX = 'TCK-';

    protected $fillable = ['title', 'description', 'category', 'priority', 'responsible_id', 'reported_on'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Los tickets no se eliminan: se cierran.'));
    }

    protected function casts(): array
    {
        return [
            'category' => TicketCategory::class,
            'priority' => Priority::class,
            'status' => TicketStatus::class,
            'reported_on' => 'date',
            'resolved_on' => 'date',
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<CustomProject, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(CustomProject::class, 'project_id');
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
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', array_column(TicketStatus::open(), 'value'));
    }

    /**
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
            ->orWhere('title', 'like', $like)
            ->orWhereHas('project', fn (Builder $project) => $project
                ->where('name', 'like', $like)
                ->orWhere('code', 'like', $like)
                ->orWhereHas('client', fn (Builder $client) => $client->where('trade_name', 'like', $like))));
    }
}
