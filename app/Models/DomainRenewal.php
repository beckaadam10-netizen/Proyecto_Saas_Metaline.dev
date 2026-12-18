<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Renovación registrada de un dominio. Es historial: no se modifica.
 *
 * @property int $id
 * @property int $domain_id
 * @property Carbon $renewed_on
 * @property Carbon|null $previous_expires_on
 * @property Carbon $expires_on
 * @property string|null $notes
 * @property int|null $created_by
 */
class DomainRenewal extends Model
{
    protected $fillable = ['renewed_on', 'previous_expires_on', 'expires_on', 'notes'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Las renovaciones no se modifican.'));
        static::deleting(fn () => throw new LogicException('Las renovaciones no se eliminan.'));
    }

    protected function casts(): array
    {
        return [
            'renewed_on' => 'date',
            'previous_expires_on' => 'date',
            'expires_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
