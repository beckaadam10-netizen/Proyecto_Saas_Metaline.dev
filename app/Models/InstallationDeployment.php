<?php

namespace App\Models;

use App\Enums\DeploymentKind;
use App\Enums\DeploymentResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Despliegue registrado de una instalación. Es historial: no se modifica
 * ni se elimina.
 *
 * @property int $id
 * @property int $installation_id
 * @property DeploymentKind $kind
 * @property string|null $version
 * @property Carbon $deployed_on
 * @property DeploymentResult $result
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class InstallationDeployment extends Model
{
    protected $fillable = ['kind', 'version', 'deployed_on', 'result', 'notes'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El historial de despliegues no se modifica.'));
        static::deleting(fn () => throw new LogicException('El historial de despliegues no se elimina.'));
    }

    protected function casts(): array
    {
        return [
            'kind' => DeploymentKind::class,
            'result' => DeploymentResult::class,
            'deployed_on' => 'date',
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
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
