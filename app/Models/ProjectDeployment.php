<?php

namespace App\Models;

use App\Enums\DeploymentEnvironment;
use App\Enums\DeploymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Instalación de un sistema en un ambiente.
 *
 * @property int $id
 * @property int $project_id
 * @property DeploymentEnvironment $environment
 * @property string|null $version
 * @property string|null $domain
 * @property string|null $server
 * @property string|null $provider
 * @property string|null $database_name
 * @property Carbon $deployed_on
 * @property DeploymentStatus $status
 * @property string|null $notes
 */
class ProjectDeployment extends Model
{
    protected $fillable = [
        'environment', 'version', 'domain', 'server', 'provider', 'database_name', 'deployed_on', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return ['environment' => DeploymentEnvironment::class, 'status' => DeploymentStatus::class, 'deployed_on' => 'date'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
