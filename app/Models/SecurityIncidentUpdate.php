<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Paso del seguimiento de un incidente. No se edita ni se borra.
 *
 * @property int $id
 * @property int $security_incident_id
 * @property string $kind
 * @property string|null $summary
 * @property string|null $body
 * @property int|null $user_id
 * @property Carbon $created_at
 */
class SecurityIncidentUpdate extends Model
{
    use AppendOnly;

    protected const EDITABLE = [];

    public const UPDATED_AT = null;

    public const NOTE = 'observacion';

    public const ACTION = 'accion';

    public const STATUS = 'estado';

    public const ASSIGNMENT = 'responsable';

    public const DATA = 'datos';

    protected $fillable = ['kind', 'summary', 'body', 'user_id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
