<?php

namespace App\Models;

use App\Enums\DatabaseEngine;
use App\Enums\DatabaseStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Base de datos registrada en el inventario. Solo metadatos: el panel no se
 * conecta a ella ni guarda sus credenciales, solo dónde están.
 *
 * @property int $id
 * @property string $name
 * @property DatabaseEngine $engine
 * @property string|null $version
 * @property int|null $client_id
 * @property int|null $installation_id
 * @property int|null $server_id
 * @property Carbon|null $created_on
 * @property string|null $size_mb
 * @property Carbon|null $size_measured_on
 * @property string|null $secret_reference
 * @property DatabaseStatus $status
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class DatabaseInstance extends Model
{
    protected $fillable = [
        'name', 'engine', 'version', 'client_id', 'installation_id', 'server_id',
        'created_on', 'secret_reference', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'engine' => DatabaseEngine::class,
            'status' => DatabaseStatus::class,
            'created_on' => 'date',
            'size_mb' => 'decimal:2',
            'size_measured_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Installation, $this>
     */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    /**
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * @return HasMany<DatabaseSize, $this>
     */
    public function sizes(): HasMany
    {
        return $this->hasMany(DatabaseSize::class);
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
     * @return HasMany<Backup, $this>
     */
    public function backups(): HasMany
    {
        return $this->hasMany(Backup::class);
    }

    /**
     * @return HasMany<BackupSchedule, $this>
     */
    public function backupSchedules(): HasMany
    {
        return $this->hasMany(BackupSchedule::class);
    }

    /** Un error de carga: sin mediciones ni respaldos. */
    public function canBeDeleted(): bool
    {
        return ! $this->sizes()->exists() && ! $this->backups()->exists() && ! $this->backupSchedules()->exists();
    }

    /**
     * Otra base en uso con el mismo nombre en el mismo servidor. Sin
     * servidor indicado no se puede saber, así que no se compara.
     */
    public static function nameTaken(string $name, ?int $serverId, ?int $exceptId = null): bool
    {
        return $serverId !== null && self::query()
            ->whereNot('status', DatabaseStatus::Retired->value)
            ->where('server_id', $serverId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($exceptId, fn (Builder $query, int $id) => $query->whereKeyNot($id))
            ->exists();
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

        $query->where(fn (Builder $query) => $query
            ->where('name', 'like', $like)
            ->orWhereHas('client', fn (Builder $client) => $client->where('trade_name', 'like', $like))
            ->orWhereHas('server', fn (Builder $server) => $server->where('name', 'like', $like))
            ->orWhereHas('installation', fn (Builder $installation) => $installation->where('code', 'like', $like)));
    }
}
