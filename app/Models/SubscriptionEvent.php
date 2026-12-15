<?php

namespace App\Models;

use App\Enums\SubscriptionEventStatus;
use App\Enums\SubscriptionEventType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Aviso pendiente de enviar a la aplicación SaaS (bandeja de salida).
 *
 * Los métodos de entrega solo cambian este registro. A propósito, no tocan
 * la suscripción: un fallo de conexión nunca debe afectar al cliente.
 *
 * @property int $id
 * @property string $uuid
 * @property int $subscription_id
 * @property int $sequence
 * @property SubscriptionEventType $type
 * @property array<string, mixed> $payload
 * @property SubscriptionEventStatus $status
 * @property int $attempts
 * @property Carbon|null $next_attempt_at
 * @property Carbon|null $delivered_at
 * @property string|null $last_error
 * @property Carbon|null $created_at
 */
class SubscriptionEvent extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'type' => SubscriptionEventType::class,
            'payload' => 'array',
            'status' => SubscriptionEventStatus::class,
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Avisos que toca enviar ahora.
     *
     * @param  Builder<self>  $query
     */
    public function scopeDue(Builder $query): void
    {
        $query->where('status', SubscriptionEventStatus::Pending->value)
            ->where('next_attempt_at', '<=', now())
            ->orderBy('id');
    }

    /**
     * Repetir la llamada no cambia nada.
     */
    public function markDelivered(): void
    {
        if ($this->status === SubscriptionEventStatus::Delivered) {
            return;
        }

        $this->update([
            'status' => SubscriptionEventStatus::Delivered,
            'attempts' => $this->attempts + 1,
            'delivered_at' => now(),
            'next_attempt_at' => null,
            'last_error' => null,
        ]);
    }

    /**
     * Programa el siguiente intento, cada vez más espaciado. Al agotarlos
     * queda como fallido, para revisión manual.
     */
    public function markFailed(string $error): void
    {
        if ($this->status === SubscriptionEventStatus::Delivered) {
            return;
        }

        $delay = config('subscriptions.event_retry_minutes')[$this->attempts] ?? null;

        $this->update([
            'status' => $delay === null ? SubscriptionEventStatus::Failed : SubscriptionEventStatus::Pending,
            'attempts' => $this->attempts + 1,
            'next_attempt_at' => $delay === null ? null : now()->addMinutes($delay),
            'last_error' => Str::limit($error, 490),
        ]);
    }
}
