<?php

namespace App\Models;

use App\Enums\SecurityIncidentStatus;
use App\Enums\SecurityIncidentType;
use App\Enums\SecurityLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Incidente de seguridad. Nunca se elimina.
 *
 * @property int $id
 * @property string|null $code
 * @property string $title
 * @property string $description
 * @property SecurityIncidentType $type
 * @property SecurityLevel $level
 * @property SecurityIncidentStatus $status
 * @property Carbon $detected_at
 * @property int|null $assigned_to
 * @property Carbon|null $resolved_at
 * @property Carbon|null $closed_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class SecurityIncident extends Model
{
    protected $fillable = ['title', 'description', 'type', 'level', 'detected_at'];

    protected function casts(): array
    {
        return [
            'type' => SecurityIncidentType::class,
            'level' => SecurityLevel::class,
            'status' => SecurityIncidentStatus::class,
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public static function codeFor(int $id): string
    {
        return 'INC-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return HasMany<SecurityIncidentUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(SecurityIncidentUpdate::class);
    }

    /**
     * Eventos que lo originaron o lo explican.
     *
     * @return HasMany<SecurityEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(SecurityEvent::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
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
    public function scopePending(Builder $query): void
    {
        $query->whereIn('status', [SecurityIncidentStatus::Open->value, SecurityIncidentStatus::Investigating->value, SecurityIncidentStatus::Treating->value]);
    }
}
