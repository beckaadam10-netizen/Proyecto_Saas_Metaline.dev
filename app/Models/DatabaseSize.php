<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tamaño de una base de datos en una fecha, anotado por el equipo.
 *
 * @property int $id
 * @property int $database_instance_id
 * @property Carbon $measured_on
 * @property string $size_mb
 * @property int|null $created_by
 */
class DatabaseSize extends Model
{
    protected $fillable = ['measured_on', 'size_mb'];

    protected function casts(): array
    {
        return ['measured_on' => 'date', 'size_mb' => 'decimal:2'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
