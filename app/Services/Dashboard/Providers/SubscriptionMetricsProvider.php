<?php

namespace App\Services\Dashboard\Providers;

use App\Enums\DashboardSlot;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Dashboard\Contracts\DashboardMetricsProvider;
use App\Services\Dashboard\DashboardPeriod;

/**
 * Aporta al dashboard el estado actual de las suscripciones, las próximas a
 * vencer y la alerta de vencimientos. No depende del período elegido.
 */
class SubscriptionMetricsProvider implements DashboardMetricsProvider
{
    private const UPCOMING_LIMIT = 6;

    public function slots(): array
    {
        return [
            DashboardSlot::ActiveSubscriptions,
            DashboardSlot::ExpiredSubscriptions,
            DashboardSlot::SubscriptionsByStatus,
            DashboardSlot::UpcomingRenewals,
            DashboardSlot::ExpiredSubscriptionsAlert,
        ];
    }

    public function resolve(DashboardSlot $slot, DashboardPeriod $period, User $user): array
    {
        return match ($slot) {
            // En gracia el cliente sigue usando el producto.
            DashboardSlot::ActiveSubscriptions => ['value' => Subscription::query()
                ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Grace->value])->count()],
            DashboardSlot::ExpiredSubscriptions => ['value' => Subscription::query()
                ->where('status', SubscriptionStatus::Expired->value)->count()],
            DashboardSlot::SubscriptionsByStatus => ['segments' => $this->byStatus()],
            DashboardSlot::UpcomingRenewals => ['rows' => $this->upcoming()],
            DashboardSlot::ExpiredSubscriptionsAlert => $this->alert(),
            default => [],
        };
    }

    /**
     * @return list<array{key: string, label: string, value: int}>
     */
    private function byStatus(): array
    {
        $counts = $this->counts();

        return collect(SubscriptionStatus::cases())
            ->map(fn (SubscriptionStatus $status) => [
                'key' => $status->value,
                'label' => $status->label(),
                'value' => $counts[$status->value] ?? 0,
            ])
            ->filter(fn (array $segment) => $segment['value'] > 0)
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function upcoming(): array
    {
        return Subscription::query()
            ->with(['client:id,trade_name', 'product:id,name'])
            ->endingWithin(config('subscriptions.renewal_window_days'))
            ->orderBy('period_ends_on')
            ->orderBy('id')
            ->limit(self::UPCOMING_LIMIT)
            ->get()
            ->map(fn (Subscription $subscription) => [
                'id' => $subscription->id,
                'client' => $subscription->client->trade_name,
                'product' => $subscription->product->name,
                'endsAt' => $subscription->period_ends_on->toDateString(),
                'daysLeft' => (int) today()->diffInDays($subscription->period_ends_on),
                'href' => route('subscriptions.show', $subscription, false),
            ])
            ->all();
    }

    /**
     * Vencidas, en gracia y las que vencen en pocos días.
     *
     * @return array<string, mixed>
     */
    private function alert(): array
    {
        $counts = $this->counts();
        $days = config('subscriptions.notice_days');
        $expired = $counts[SubscriptionStatus::Expired->value] ?? 0;
        $grace = $counts[SubscriptionStatus::Grace->value] ?? 0;
        $soon = Subscription::query()->endingWithin($days)->count();
        $total = $expired + $grace + $soon;

        return [
            'count' => $total,
            'severity' => $expired > 0 ? 'danger' : 'warning',
            'title' => trans_choice('{1} :count suscripción requiere atención|[2,*] :count suscripciones requieren atención', $total, ['count' => $total]),
            'description' => collect([
                "Vencidas: {$expired}" => $expired,
                "En gracia: {$grace}" => $grace,
                "Vencen en {$days} días o menos: {$soon}" => $soon,
            ])->filter()->keys()->implode(' · '),
            'href' => route('subscriptions.index', ['vencimiento' => $expired + $grace > 0 ? 'atencion' : 'proximas'], false),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return Subscription::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}
