<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Etapa de un proyecto: agrupa tareas.
 *
 * @property int $id
 * @property int $project_id
 * @property string $name
 * @property int $position
 */
class ProjectStage extends Model
{
    protected $fillable = ['name', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /**
     * @return HasMany<ProjectTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'stage_id');
    }
}
