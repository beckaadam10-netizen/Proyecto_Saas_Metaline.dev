<?php

namespace App\Services\Infrastructure;

use App\Enums\CostStatus;
use App\Enums\Currency;
use App\Models\InfrastructureCost;
use App\Models\InfrastructureCostPayment;
use Illuminate\Support\Collection;

/**
 * Totales de costos. Nunca suma monedas distintas ni mezcla lo estimado con
 * lo pagado, y no reparte un servidor compartido entre sus instalaciones:
 * lo que no tiene dueño directo queda como "Sin asignar".
 */
class CostReport
{
    private const WITH = ['provider:id,name', 'server:id,name', 'product:id,name', 'installation:id,code,client_id', 'installation.client:id,trade_name'];

    /**
     * @return array<string, mixed>
     */
    public function for(int $year): array
    {
        $active = InfrastructureCost::query()->where('status', CostStatus::Active->value)->with(self::WITH)->get();
        $payments = InfrastructureCostPayment::query()->valid()
            ->whereBetween('paid_on', ["{$year}-01-01", "{$year}-12-31 23:59:59"])
            ->with(array_map(fn (string $relation) => "cost.{$relation}", self::WITH))
            ->get();

        return [
            'year' => $year,
            'estimatedMonthly' => $this->totals($active, fn (InfrastructureCost $cost) => $cost->monthlyAmount()),
            'estimatedAnnual' => $this->totals($active, fn (InfrastructureCost $cost) => ($cost->monthlyAmount() ?? 0) * 12),
            'paidYear' => $this->totals($payments, fn (InfrastructureCostPayment $payment) => (float) $payment->amount),
            'paidThisMonth' => $this->totals(
                InfrastructureCostPayment::query()->valid()->whereBetween('paid_on', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString().' 23:59:59'])->get(),
                fn (InfrastructureCostPayment $payment) => (float) $payment->amount,
            ),
            'months' => collect(range(1, 12))->map(fn (int $month) => [
                'month' => $month,
                'paid' => $this->totals($payments->filter(fn (InfrastructureCostPayment $payment) => $payment->paid_on->month === $month), fn (InfrastructureCostPayment $payment) => (float) $payment->amount),
            ])->all(),
            'breakdowns' => [
                $this->breakdown('Por proveedor', $active, $payments, fn (InfrastructureCost $cost) => $cost->provider?->name),
                $this->breakdown('Por servidor', $active, $payments, fn (InfrastructureCost $cost) => $cost->server?->name),
                $this->breakdown('Por producto', $active, $payments, fn (InfrastructureCost $cost) => $cost->product?->name),
                $this->breakdown('Por instalación', $active, $payments, fn (InfrastructureCost $cost) => $cost->installation ? "{$cost->installation->code} · {$cost->installation->client->trade_name}" : null),
            ],
        ];
    }

    /**
     * @template T of InfrastructureCost|InfrastructureCostPayment
     *
     * @param  Collection<int, T>  $records
     * @param  callable(T): ?float  $amount
     * @return list<array{currency: string, amount: float}>
     */
    private function totals(Collection $records, callable $amount): array
    {
        $totals = [];

        foreach (Currency::cases() as $currency) {
            $sum = $records->filter(fn ($record) => $record->currency === $currency)->sum(fn ($record) => $amount($record) ?? 0);

            if (round($sum, 2) > 0) {
                $totals[] = ['currency' => $currency->value, 'amount' => round($sum, 2)];
            }
        }

        return $totals;
    }

    /**
     * @param  Collection<int, InfrastructureCost>  $active
     * @param  Collection<int, InfrastructureCostPayment>  $payments
     * @param  callable(InfrastructureCost): ?string  $name
     * @return array{title: string, rows: list<array<string, mixed>>}
     */
    private function breakdown(string $title, Collection $active, Collection $payments, callable $name): array
    {
        $costs = $active->groupBy(fn (InfrastructureCost $cost) => $name($cost) ?? '');
        $paid = $payments->groupBy(fn (InfrastructureCostPayment $payment) => $name($payment->cost) ?? '');

        $rows = $costs->keys()->merge($paid->keys())->unique()
            ->sortBy(fn ($key) => $key === '' ? "\u{10FFFF}" : mb_strtolower((string) $key))
            ->map(fn ($key) => [
                'name' => $key === '' ? null : (string) $key,
                'estimatedMonthly' => $this->totals($costs->get($key, collect()), fn (InfrastructureCost $cost) => $cost->monthlyAmount()),
                'paidYear' => $this->totals($paid->get($key, collect()), fn (InfrastructureCostPayment $payment) => (float) $payment->amount),
            ])->values()->all();

        return ['title' => $title, 'rows' => $rows];
    }
}
