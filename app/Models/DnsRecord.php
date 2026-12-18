<?php

namespace App\Models;

use App\Enums\DnsRecordType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro DNS tal como está configurado en el proveedor. Se anota a mano:
 * cambiarlo aquí no cambia el DNS real.
 *
 * @property int $id
 * @property int $domain_id
 * @property DnsRecordType $type
 * @property string $host
 * @property string $value
 * @property int|null $ttl
 * @property int|null $priority
 * @property string|null $notes
 */
class DnsRecord extends Model
{
    protected $fillable = ['type', 'host', 'value', 'ttl', 'priority', 'notes'];

    protected function casts(): array
    {
        return [
            'type' => DnsRecordType::class,
            'ttl' => 'integer',
            'priority' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Domain, $this>
     */
    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }
}
