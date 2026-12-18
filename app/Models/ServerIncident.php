<?php

namespace App\Models;

use App\Enums\IncidentSeverity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Incidencia de un servidor, registrada por el equipo. No se elimina: se
 * resuelve.
 *
 * @property int $id
 * @property int $server_id
 * @property string $title
 * @property string|null $description
 * @property IncidentSeverity $severity
 * @property Carbon $occurred_at
 * @property Carbon|null $resolved_at
 * @property string|null $resolution
 * @property int|null $created_by
 * @property int|null $resolved_by
 */
class ServerIncident extends Model
{
    protected $fillable = ['title', 'description', 'severity', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'severity' => IncidentSeverity::class,
            'occurred_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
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
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOpen(): bool
    {
        return $this->resolved_at === null;
    }
}
