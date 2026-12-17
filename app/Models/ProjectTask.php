<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Tarea de una etapa.
 *
 * @property int $id
 * @property int $project_id
 * @property int $stage_id
 * @property string $name
 * @property string|null $description
 * @property int|null $responsible_id
 * @property Priority $priority
 * @property TaskStatus $status
 * @property int $progress
 * @property Carbon|null $starts_on
 * @property Carbon|null $due_on
 * @property string|null $notes
 */
class ProjectTask extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'stage_id', 'name', 'description', 'responsible_id', 'priority', 'status', 'progress', 'starts_on', 'due_on', 'notes',
    ];

    protected static function booted(): void
    {
        // Pase por donde pase, el porcentaje siempre concuerda con el estado.
        static::saving(fn (self $task) => $task->progress = $task->status->progress((int) $task->progress));
    }

    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'status' => TaskStatus::class,
            'progress' => 'integer',
            'starts_on' => 'date',
            'due_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function isLate(): bool
    {
        return $this->status->isOpen() && $this->due_on !== null && $this->due_on->lessThan(today());
    }

    /**
     * Las que cuentan para el avance: todas menos las canceladas.
     *
     * @param  Builder<self>  $query
     */
    public function scopeCounted(Builder $query): void
    {
        $query->where('status', '!=', TaskStatus::Cancelled->value);
    }
}
