<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Algo que se entrega al cliente: un sistema, un manual, un diseño.
 *
 * @property int $id
 * @property int $project_id
 * @property string $name
 * @property string|null $description
 */
class ProjectDeliverable extends Model
{
    protected $fillable = ['name', 'description'];

    /**
     * @return HasMany<ProjectVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ProjectVersion::class, 'deliverable_id');
    }
}
