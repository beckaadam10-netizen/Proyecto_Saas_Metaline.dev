<?php

namespace App\Models;

use App\Enums\CheckProblem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Resultado real de una visita automática a un dominio.
 *
 * @property int $id
 * @property int $domain_id
 * @property Carbon $checked_at
 * @property bool|null $reachable
 * @property bool|null $secure
 * @property int|null $http_status
 * @property int|null $response_ms
 * @property CheckProblem|null $problem
 * @property Carbon|null $certificate_expires_on
 */
class DomainCheck extends Model
{
    use MassPrunable;

    public const RETENTION_DAYS = 90;

    public $timestamps = false;

    protected $fillable = ['checked_at', 'reachable', 'secure', 'http_status', 'response_ms', 'problem', 'certificate_expires_on'];

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'reachable' => 'boolean',
            'secure' => 'boolean',
            'problem' => CheckProblem::class,
            'certificate_expires_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Domain, $this>
     */
    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('checked_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
