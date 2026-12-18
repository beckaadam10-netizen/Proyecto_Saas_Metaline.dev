<?php

namespace App\Models;

use App\Enums\BackupFrequency;
use App\Enums\BackupStorage;
use App\Enums\BackupType;
use App\Models\Concerns\HasBackupTarget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Política de respaldo: qué, cada cuánto, dónde y cuánto se conserva. Sirve
 * para avisar cuando un respaldo no llegó; el panel no ejecuta copias.
 *
 * @property int $id
 * @property string $name
 * @property BackupType $type
 * @property BackupFrequency $frequency
 * @property Carbon|null $next_run_on
 * @property int|null $retention_days
 * @property BackupStorage $storage
 * @property string|null $location
 * @property bool $is_active
 * @property string|null $notes
 * @property int|null $created_by
 */
class BackupSchedule extends Model
{
    use HasBackupTarget;

    protected $fillable = [
        'name', 'installation_id', 'database_instance_id', 'server_id', 'type', 'frequency',
        'next_run_on', 'retention_days', 'storage', 'location', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => BackupType::class,
            'frequency' => BackupFrequency::class,
            'storage' => BackupStorage::class,
            'next_run_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Backup, $this>
     */
    public function backups(): HasMany
    {
        return $this->hasMany(Backup::class);
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    public function isOverdue(): bool
    {
        return $this->is_active && $this->next_run_on !== null && $this->next_run_on->lessThan(today());
    }

    public function canBeDeleted(): bool
    {
        return ! $this->backups()->exists();
    }

    /**
     * Pasó su fecha y no se registró el respaldo.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->where('is_active', true)->whereDate('next_run_on', '<', today()->toDateString());
    }
}
