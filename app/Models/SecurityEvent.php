<?php

namespace App\Models;

use App\Enums\SecurityEventType;
use App\Enums\SecurityLevel;
use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Registro de la bitácora de seguridad (solo inserción).
 *
 * @property int $id
 * @property int|null $user_id
 * @property SecurityEventType $event
 * @property string|null $email
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property array<string, mixed>|null $metadata
 * @property SecurityLevel $level
 * @property string|null $reason
 * @property string|null $review
 * @property string|null $review_note
 * @property Carbon|null $reviewed_at
 * @property int|null $reviewed_by
 * @property int|null $security_incident_id
 * @property Carbon $created_at
 */
class SecurityEvent extends Model
{
    use AppendOnly, MassPrunable;

    /** Lo ocurrido no cambia; solo se anota si alguien lo revisó. */
    protected const EDITABLE = ['review', 'review_note', 'reviewed_at', 'reviewed_by', 'security_incident_id'];

    public const REVIEW_PENDING = 'pendiente';

    public const REVIEW_DONE = 'revisado';

    /** Meses que se conservan los registros. */
    public const RETENTION_MONTHS = 12;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'event' => SecurityEventType::class,
            'metadata' => 'array',
            'level' => SecurityLevel::class,
            'reviewed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<SecurityIncident, $this>
     */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(SecurityIncident::class, 'security_incident_id');
    }

    protected static function booted(): void
    {
        static::creating(function (self $event) {
            $event->level ??= $event->event->level();
            $event->review ??= $event->level->needsReview() ? self::REVIEW_PENDING : null;
        });
    }

    /** Para colorear en las listas resumidas: info | warning | danger. */
    public function tone(): string
    {
        return match ($this->level) {
            SecurityLevel::Info => 'info',
            SecurityLevel::Low, SecurityLevel::Medium => 'warning',
            default => 'danger',
        };
    }

    /**
     * Depuración automática (php artisan model:prune).
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subMonths(self::RETENTION_MONTHS));
    }
}
