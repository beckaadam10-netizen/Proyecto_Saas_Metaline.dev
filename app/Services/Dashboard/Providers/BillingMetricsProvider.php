<?php

namespace App\Services\Dashboard\Providers;

use App\Enums\DashboardSlot;
use App\Enums\PaymentStatus;
use App\Models\FinancialMovement;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\User;
use App\Services\Dashboard\Contracts\DashboardMetricsProvider;
use App\Services\Dashboard\DashboardPeriod;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aporta al dashboard el dinero cobrado, los últimos pagos y los cobros
 * vencidos. Los ingresos salen del libro de movimientos: solo pagos
 * confirmados, menos reembolsos y anulaciones, en la moneda principal.
 */
class BillingMetricsProvider implements DashboardMetricsProvider
{
    private const RECENT_LIMIT = 6;

    public function slots(): array
    {
        return [
            DashboardSlot::MonthlyRevenue,
            DashboardSlot::RevenueChart,
            DashboardSlot::RecentPayments,
            DashboardSlot::PendingPaymentsAlert,
        ];
    }

    public function resolve(DashboardSlot $slot, DashboardPeriod $period, User $user): array
    {
        return match ($slot) {
            DashboardSlot::MonthlyRevenue => ['value' => (float) $this->income()
                ->whereBetween('occurred_on', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount')],
            DashboardSlot::RevenueChart => ['values' => $this->byBucket($period)],
            DashboardSlot::RecentPayments => ['rows' => $this->recent($period)],
            DashboardSlot::PendingPaymentsAlert => $this->alert(),
            default => [],
        };
    }

    /**
     * @return Builder<FinancialMovement>
     */
    private function income(): Builder
    {
        return FinancialMovement::query()->where('currency', config('dashboard.currency'));
    }

    /**
     * @return array<string, float>
     */
    private function byBucket(DashboardPeriod $period): array
    {
        $query = $this->income();
        $bucket = $period->sqlBucketExpression('occurred_on', $query->getConnection()->getDriverName());

        return $query
            ->selectRaw("{$bucket} as bucket, SUM(amount) as total")
            ->whereBetween('occurred_on', [$period->start, $period->end])
            ->groupByRaw($bucket)
            ->pluck('total', 'bucket')
            ->map(fn ($total) => (float) $total)
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recent(DashboardPeriod $period): array
    {
        return Payment::query()
            ->with('client:id,trade_name')
            ->whereBetween('paid_on', [$period->start, $period->end])
            ->latest('paid_on')
            ->latest('id')
            ->limit(self::RECENT_LIMIT)
            ->get()
            ->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'client' => $payment->client->trade_name,
                'amount' => (float) $payment->amount,
                'currency' => $payment->currency->value,
                'status' => $payment->status->value,
                'statusLabel' => $payment->status->label(),
                'paidAt' => $payment->paid_on->toDateString(),
                'href' => route('billing.payments.show', $payment, false),
            ])
            ->all();
    }

    /**
     * Cuentas vencidas y pagos que esperan confirmación.
     *
     * @return array<string, mixed>
     */
    private function alert(): array
    {
        $overdue = FinancialObligation::query()->open()->whereDate('due_on', '<', today())->count();
        $toConfirm = Payment::query()->where('status', PaymentStatus::Pending->value)->count();
        $total = $overdue + $toConfirm;

        return [
            'count' => $total,
            'severity' => $overdue > 0 ? 'danger' : 'warning',
            'title' => trans_choice('{1} :count cobro requiere atención|[2,*] :count cobros requieren atención', $total, ['count' => $total]),
            'description' => collect([
                "Cuentas vencidas: {$overdue}" => $overdue,
                "Pagos por confirmar: {$toConfirm}" => $toConfirm,
            ])->filter()->keys()->implode(' · '),
            'href' => $overdue > 0
                ? route('billing.obligations.index', ['estado' => 'vencida'], false)
                : route('billing.payments.index', ['estado' => 'pendiente'], false),
        ];
    }
}
