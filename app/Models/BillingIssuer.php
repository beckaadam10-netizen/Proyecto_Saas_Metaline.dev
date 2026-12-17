<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Empresa que emite los documentos. Una sola fila, creada por la migración.
 *
 * @property int $id
 * @property string $name
 * @property string|null $legal_name
 * @property string|null $tax_id
 * @property string|null $address
 * @property string|null $city
 * @property string|null $phone
 * @property string|null $email
 */
class BillingIssuer extends Model
{
    public const FIELDS = ['name', 'legal_name', 'tax_id', 'address', 'city', 'phone', 'email'];

    protected $table = 'billing_issuer';

    protected $fillable = self::FIELDS;

    public static function current(): self
    {
        return self::query()->orderBy('id')->firstOrFail();
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }
}
