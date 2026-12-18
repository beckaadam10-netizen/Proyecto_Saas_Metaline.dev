<?php

namespace App\Models\Concerns;

use App\Models\Client;
use App\Models\DatabaseInstance;
use App\Models\Installation;
use App\Models\Server;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lo que se respalda: una base de datos, una instalación o un servidor. De
 * la base se guardan también su instalación y su servidor de ese momento.
 *
 * @property int|null $installation_id
 * @property int|null $database_instance_id
 * @property int|null $server_id
 */
trait HasBackupTarget
{
    /**
     * @return BelongsTo<Installation, $this>
     */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    /**
     * @return BelongsTo<DatabaseInstance, $this>
     */
    public function databaseInstance(): BelongsTo
    {
        return $this->belongsTo(DatabaseInstance::class);
    }

    /**
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function targetKind(): string
    {
        return match (true) {
            $this->database_instance_id !== null => 'base',
            $this->installation_id !== null => 'instalacion',
            default => 'servidor',
        };
    }

    public function targetClient(): ?Client
    {
        return $this->databaseInstance?->client ?? $this->installation?->client ?? $this->server?->client;
    }
}
