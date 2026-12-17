<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTermsStatus;
use App\Models\Subscription;
use App\Services\Subscriptions\SubscriptionChargeService;
use App\Services\Subscriptions\SubscriptionEngine;
use Illuminate\Console\Command;
use Throwable;

/**
 * Pasa a gracia o a Vencida lo que corresponde por fecha, pone en vigor los
 * cambios programados y genera el cobro de los períodos próximos. Nunca suspende ni cancela. Se puede repetir sin
 * efecto, por eso se programa cada hora y no una sola vez al día.
 */
class SyncSubscriptions extends Command
{
    protected $signature = 'metaline:vencer-suscripciones';

    protected $description = 'Actualiza el estado de las suscripciones según su vencimiento';

    public function handle(SubscriptionEngine $engine, SubscriptionChargeService $charges): int
    {
        $checked = 0;
        $failed = 0;

        Subscription::query()
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query
                    ->where('status', SubscriptionStatus::Active->value)
                    ->whereDate('period_ends_on', '<', today()))
                ->orWhere(fn ($query) => $query
                    ->where('status', SubscriptionStatus::Grace->value)
                    ->whereDate('grace_ends_on', '<', today()))
                ->orWhereHas('histories', fn ($query) => $query
                    ->where('status', SubscriptionTermsStatus::Scheduled->value)
                    ->whereDate('effective_on', '<=', today()))
                ->orWhere(fn ($query) => $query
                    ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Grace->value])
                    ->whereDate('period_ends_on', '<=', today()->addDays(config('subscriptions.charge_days_before')))))
            ->lazyById()
            ->each(function (Subscription $subscription) use ($engine, $charges, &$checked, &$failed) {
                // Cada una en su transacción: un error no detiene a las demás.
                try {
                    $engine->locked($subscription, function () use ($subscription, $charges) {
                        if ($charges->isDue($subscription)) {
                            $charges->ensure($subscription, null);
                        }
                    });
                    $checked++;
                } catch (Throwable $exception) {
                    report($exception);
                    $failed++;
                }
            });

        $this->info("Suscripciones revisadas: {$checked}. Con error: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
