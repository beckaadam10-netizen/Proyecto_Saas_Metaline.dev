<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\QuotationStatus;
use App\Enums\SystemType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Cotización de un sistema a la medida. Solo la modifica App\Services\
 * Projects\QuotationService; una vez enviada, su contenido ya no cambia.
 *
 * @property int $id
 * @property int $number
 * @property int $revision
 * @property int $client_id
 * @property int|null $project_id
 * @property string $project_name
 * @property SystemType $system_type
 * @property string|null $description
 * @property QuotationStatus $status
 * @property Currency $currency
 * @property string $subtotal
 * @property string $discount
 * @property string $tax_rate
 * @property string $tax
 * @property string $total
 * @property Carbon|null $issued_on
 * @property Carbon $valid_until
 * @property string|null $terms
 * @property string|null $notes
 * @property array<string, string|null>|null $issuer
 * @property array<string, string|null>|null $recipient
 * @property Carbon|null $decided_on
 * @property string|null $decision_note
 * @property int|null $decided_by
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class ProjectQuotation extends Model
{
    use SoftDeletes;

    public const CODE_PREFIX = 'COT-';

    /** Lo único que cambia después de enviarla. */
    private const MUTABLE_AFTER_SENDING = ['status', 'project_id', 'decided_on', 'decision_note', 'decided_by', 'updated_at'];

    protected $fillable = [
        'project_name', 'system_type', 'description', 'currency', 'subtotal', 'discount',
        'tax_rate', 'tax', 'total', 'valid_until', 'terms', 'notes',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $quotation) {
            if ($quotation->getOriginal('status') !== QuotationStatus::Draft
                && array_diff(array_keys($quotation->getDirty()), self::MUTABLE_AFTER_SENDING) !== []) {
                throw new LogicException('Una cotización enviada no se modifica: se crea una revisión.');
            }
        });
        static::deleting(function (self $quotation) {
            if ($quotation->status !== QuotationStatus::Draft) {
                throw new LogicException('Solo se descartan borradores.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'revision' => 'integer',
            'system_type' => SystemType::class,
            'status' => QuotationStatus::class,
            'currency' => Currency::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'issued_on' => 'date',
            'valid_until' => 'date',
            'decided_on' => 'date',
            'issuer' => 'array',
            'recipient' => 'array',
        ];
    }

    /** "COT-000001", o "COT-000001 rev. 2". */
    public function reference(): string
    {
        return self::CODE_PREFIX.str_pad((string) $this->number, 6, '0', STR_PAD_LEFT)
            .($this->revision > 1 ? " rev. {$this->revision}" : '');
    }

    /** El estado que se muestra: una enviada puede estar vencida. */
    public function currentStatus(): QuotationStatus
    {
        return $this->status === QuotationStatus::Sent && $this->valid_until->lessThan(today())
            ? QuotationStatus::Expired
            : $this->status;
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<CustomProject, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(CustomProject::class, 'project_id');
    }

    /**
     * @return HasMany<ProjectQuotationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ProjectQuotationItem::class, 'quotation_id')->orderBy('position');
    }

    /**
     * Todas las revisiones del mismo número.
     *
     * @return HasMany<self, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(self::class, 'number', 'number');
    }

    /**
     * PDF tal como se envió.
     *
     * @return MorphOne<Attachment, $this>
     */
    public function file(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable');
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * Equivale a currentStatus(), pero en SQL.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInStatus(Builder $query, QuotationStatus $status): void
    {
        match ($status) {
            QuotationStatus::Sent => $query->where('status', $status->value)->whereDate('valid_until', '>=', today()),
            QuotationStatus::Expired => $query->where('status', QuotationStatus::Sent->value)->whereDate('valid_until', '<', today()),
            default => $query->where('status', $status->value),
        };
    }

    /**
     * Búsqueda por número, proyecto, cliente o NIT.
     *
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
        $number = preg_match('/^(?:cot-?)?0*(\d{1,9})$/i', $term, $match) === 1 ? (int) $match[1] : null;

        $query->where(fn (Builder $query) => $query
            ->where('project_name', 'like', $like)
            ->when($number, fn (Builder $query) => $query->orWhere('number', $number))
            ->orWhereHas('client', fn (Builder $client) => $client
                ->where('trade_name', 'like', $like)
                ->orWhere('legal_name', 'like', $like)
                ->orWhere('tax_id', 'like', $like)));
    }
}
