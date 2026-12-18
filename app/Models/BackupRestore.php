<?php

namespace App\Models;

use App\Enums\RestoreKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Restauración autorizada y, después, cómo salió. La ejecuta el equipo.
 *
 * @property int $id
 * @property int $backup_id
 * @property RestoreKind $kind
 * @property string $destination
 * @property string $reason
 * @property int|null $authorized_by
 * @property Carbon $authorized_at
 * @property bool|null $succeeded
 * @property Carbon|null $performed_on
 * @property string|null $outcome
 * @property int|null $recorded_by
 */
class BackupRestore extends Model
{
    protected $fillable = ['kind', 'destination', 'reason'];

    protected function casts(): array
    {
        return [
            'kind' => RestoreKind::class,
            'authorized_at' => 'datetime',
            'succeeded' => 'boolean',
            'performed_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Backup, $this>
     */
    public function backup(): BelongsTo
    {
        return $this->belongsTo(Backup::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
