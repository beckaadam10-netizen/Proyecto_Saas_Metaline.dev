<?php

namespace App\Models;

use App\Enums\ApiAbility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Credencial con la que una instalación se identifica ante Metaline.dev.
 *
 * @property int $id
 * @property int $installation_id
 * @property string $name
 * @property string $key_id
 * @property string $secret
 * @property list<string> $abilities
 * @property list<string>|null $allowed_ips
 * @property Carbon $expires_at
 * @property Carbon|null $last_used_at
 * @property string|null $last_used_ip
 * @property string|null $reported_version
 * @property int $requests_count
 * @property int|null $replaced_by_id
 * @property Carbon|null $revoked_at
 * @property int|null $revoked_by
 * @property string|null $revoke_reason
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class ApiCredential extends Model
{
    /** Días antes del vencimiento en que se avisa. */
    public const NOTICE_DAYS = 14;

    public const MAX_DAYS = 365;

    protected $fillable = ['installation_id', 'name', 'abilities', 'allowed_ips', 'expires_at'];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'abilities' => 'array',
            'allowed_ips' => 'array',
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Installation, $this>
     */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function replacement(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    public function allows(ApiAbility $ability): bool
    {
        return in_array($ability->value, $this->abilities, true);
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }

    /** "revocada", "vencida", "por_vencer" o "activa". */
    public function status(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'revocada',
            $this->expires_at->isPast() => 'vencida',
            $this->expires_at->lessThanOrEqualTo(now()->addDays(self::NOTICE_DAYS)) => 'por_vencer',
            default => 'activa',
        };
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeWithStatus(Builder $query, string $status): void
    {
        match ($status) {
            'revocada' => $query->whereNotNull('revoked_at'),
            'vencida' => $query->whereNull('revoked_at')->where('expires_at', '<=', now()),
            'por_vencer' => $query->whereNull('revoked_at')->where('expires_at', '>', now())->where('expires_at', '<=', now()->addDays(self::NOTICE_DAYS)),
            default => $query->whereNull('revoked_at')->where('expires_at', '>', now()->addDays(self::NOTICE_DAYS)),
        };
    }
}
