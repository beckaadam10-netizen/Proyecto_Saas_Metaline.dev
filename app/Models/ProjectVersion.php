<?php

namespace App\Models;

use App\Enums\VersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Versión entregada de un entregable, con sus archivos. Una vez que el
 * cliente responde, se conserva tal cual.
 *
 * @property int $id
 * @property int $deliverable_id
 * @property string $number
 * @property Carbon $delivered_on
 * @property string|null $documentation
 * @property string|null $notes
 * @property VersionStatus $status
 * @property Carbon|null $decided_on
 * @property string|null $decision_note
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class ProjectVersion extends Model
{
    protected $fillable = ['number', 'delivered_on', 'documentation', 'notes'];

    protected function casts(): array
    {
        return ['delivered_on' => 'date', 'decided_on' => 'date', 'status' => VersionStatus::class];
    }

    /**
     * @return BelongsTo<ProjectDeliverable, $this>
     */
    public function deliverable(): BelongsTo
    {
        return $this->belongsTo(ProjectDeliverable::class, 'deliverable_id');
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
