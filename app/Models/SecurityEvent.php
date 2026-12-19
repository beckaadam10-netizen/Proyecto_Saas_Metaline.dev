<?php

namespace App\Models;

use App\Enums\SecurityEventType;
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
 * @property Carbon $created_at
 */
class SecurityEvent extends Model
{
    use AppendOnly, MassPrunable;

    /** Ningún dato cambia después de registrarse. */
    protected const EDITABLE = [];

    /** Meses que se conservan los registros. */
    public const RETENTION_MONTHS = 12;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'event' => SecurityEventType::class,
            'metadata' => 'array',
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
     * Depuración automática (php artisan model:prune).
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subMonths(self::RETENTION_MONTHS));
    }
}
