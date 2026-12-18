<?php

namespace App\Models;

use App\Enums\BackupStatus;
use App\Enums\BackupStorage;
use App\Enums\BackupType;
use App\Models\Concerns\HasBackupTarget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Respaldo registrado por el equipo. Completado significa que alguien
 * comprobó la copia: quedan su nombre, la fecha y cómo lo hizo.
 *
 * @property int $id
 * @property string|null $code
 * @property int|null $backup_schedule_id
 * @property string $name
 * @property BackupType $type
 * @property BackupStatus $status
 * @property Carbon $scheduled_for
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property string|null $size_mb
 * @property BackupStorage $storage
 * @property string|null $location
 * @property string|null $failure_reason
 * @property string|null $verification
 * @property Carbon|null $verified_at
 * @property int|null $verified_by
 * @property Carbon|null $keep_until
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class Backup extends Model
{
    use HasBackupTarget;

    protected $fillable = [
        'backup_schedule_id', 'name', 'installation_id', 'database_instance_id', 'server_id',
        'type', 'scheduled_for', 'storage', 'location', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => BackupType::class,
            'status' => BackupStatus::class,
            'storage' => BackupStorage::class,
            'scheduled_for' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'verified_at' => 'datetime',
            'keep_until' => 'date',
            'size_mb' => 'decimal:2',
        ];
    }

    public static function codeFor(int $id): string
    {
        return 'RSP-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<BackupSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(BackupSchedule::class, 'backup_schedule_id');
    }

    /**
     * @return HasMany<BackupRestore, $this>
     */
    public function restores(): HasMany
    {
        return $this->hasMany(BackupRestore::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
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

    /** Un programado por error: nada ocurrió todavía. */
    public function canBeDeleted(): bool
    {
        return $this->status === BackupStatus::Scheduled;
    }

    public function isLate(): bool
    {
        return $this->status === BackupStatus::Scheduled && $this->scheduled_for->isPast();
    }

    /**
     * Programados cuya hora pasó, y fallidos que ningún respaldo posterior
     * del mismo destino (del mismo tipo, o completo) resolvió.
     *
     * @param  Builder<self>  $query
     */
    public function scopeNeedsAttention(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query
                ->where('backups.status', BackupStatus::Scheduled->value)
                ->where('backups.scheduled_for', '<', now()))
            ->orWhere(fn (Builder $query) => $query
                ->where('backups.status', BackupStatus::Failed->value)
                ->whereNotExists(function ($later) {
                    $later->selectRaw('1')->from('backups as later')
                        ->where('later.status', BackupStatus::Completed->value)
                        ->whereColumn('later.finished_at', '>', 'backups.finished_at')
                        ->where(fn ($type) => $type->whereColumn('later.type', 'backups.type')->orWhere('later.type', BackupType::Full->value));

                    foreach (['database_instance_id', 'installation_id', 'server_id'] as $column) {
                        $later->where(fn ($same) => $same
                            ->whereColumn("later.{$column}", "backups.{$column}")
                            ->orWhere(fn ($empty) => $empty->whereNull("later.{$column}")->whereNull("backups.{$column}")));
                    }
                })));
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
        $client = fn (Builder $client) => $client->where('trade_name', 'like', $like);

        $query->where(fn (Builder $query) => $query
            ->where('name', 'like', $like)
            ->orWhere('code', 'like', $like)
            ->orWhereHas('databaseInstance', fn (Builder $database) => $database->where('name', 'like', $like)->orWhereHas('client', $client))
            ->orWhereHas('installation', fn (Builder $installation) => $installation->where('code', 'like', $like)->orWhereHas('client', $client))
            ->orWhereHas('server', fn (Builder $server) => $server->where('name', 'like', $like)));
    }
}
