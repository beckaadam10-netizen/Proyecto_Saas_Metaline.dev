<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\RequirementCategory;
use App\Enums\RequirementStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Lo que el cliente pide que haga el sistema.
 *
 * @property int $id
 * @property int $project_id
 * @property RequirementCategory $category
 * @property string $name
 * @property string|null $description
 * @property string|null $module
 * @property Priority $priority
 * @property RequirementStatus $status
 * @property string|null $notes
 * @property Carbon|null $approved_on
 * @property Carbon|null $created_at
 */
class ProjectRequirement extends Model
{
    use SoftDeletes;

    protected $fillable = ['category', 'name', 'description', 'module', 'priority', 'status', 'notes', 'approved_on'];

    protected function casts(): array
    {
        return [
            'category' => RequirementCategory::class,
            'priority' => Priority::class,
            'status' => RequirementStatus::class,
            'approved_on' => 'date',
        ];
    }
}
