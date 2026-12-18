<?php

namespace App\Models;

use App\Enums\AlertType;
use App\Enums\IncidentSeverity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Alerta abierta por una condición real. Se resuelve sola cuando la
 * condición desaparece; el equipo solo puede anotar que la atiende.
 *
 * @property int $id
 * @property string|null $open_key
 * @property AlertType $type
 * @property IncidentSeverity $severity
 * @property string $subject_type
 * @property int $subject_id
 * @property string $title
 * @property string|null $detail
 * @property Carbon $opened_at
 * @property Carbon|null $resolved_at
 * @property Carbon|null $acknowledged_at
 * @property int|null $acknowledged_by
 * @property string|null $acknowledgement
 */
class MonitorAlert extends Model
{
    protected $fillable = ['open_key', 'type', 'severity', 'subject_type', 'subject_id', 'title', 'detail', 'opened_at'];

    protected function casts(): array
    {
        return [
            'type' => AlertType::class,
            'severity' => IncidentSeverity::class,
            'opened_at' => 'datetime',
            'resolved_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /**
     * De la más grave a la más leve.
     *
     * @param  Builder<self>  $query
     */
    public function scopeMostSevere(Builder $query): void
    {
        $query->orderByRaw("CASE severity WHEN 'critica' THEN 0 WHEN 'alta' THEN 1 WHEN 'media' THEN 2 ELSE 3 END")->latest('opened_at')->latest('id');
    }
}
