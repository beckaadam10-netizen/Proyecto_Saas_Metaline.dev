<?php

namespace App\Services\Reports;

use App\Enums\DocumentType;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\BillingDocument;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Support\Reports\ReportFilters;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Datos del panel financiero. Ingresos del mes y del año van siempre
 * referidos a hoy; lo demás, al período elegido. Los saldos (pendiente y
 * vencido) son los de hoy.
 */
class FinancialSummary
{
    private const TOP = 8;

    private const UPCOMING_DAYS = 30;

    public function __construct(private FinancialQueries $queries) {}

    /**
     * @return array<string, mixed>
     */
    public function build(ReportFilters $filters): array
    {
        $today = CarbonImmutable::today();
        $grouping = $this->grouping($filters);
        $buckets = $this->buckets($filters, $grouping);
        $collected = $this->incomeBy($filters, $grouping);
        $pending = $this->pendingBy($filters, $grouping);
        $receivables = $this->queries->receivables($filters);

        return [
            'kpis' => [
                'monthIncome' => $this->income($filters, $today->startOfMonth(), $today->endOfMonth()),
                'yearIncome' => $this->income($filters, $today->startOfYear(), $today->endOfYear()),
                'collected' => array_sum($collected),
                'pending' => $this->queries->balance((clone $receivables)->whereDate('due_on', '>=', $today)),
                'overdue' => $this->queries->balance((clone $receivables)->whereDate('due_on', '<', $today)),
                ...$this->paymentCounts($filters),
                ...$this->invoiceCounts($filters),
            ],
            'grouping' => $grouping,
            'trend' => array_map(fn (array $bucket) => [
                ...$bucket,
                'collected' => $collected[$bucket['key']] ?? 0.0,
                'pending' => $pending[$bucket['key']] ?? 0.0,
            ], $buckets),
            'byService' => $this->byService($filters),
            'byProduct' => $this->top($filters, 'product_id', 'saas_products', 'name', 'products.show'),
            'byProject' => $this->top($filters, 'project_id', 'custom_projects', 'name', 'projects.show', ServiceType::Project),
            'unassigned' => $this->unassigned($filters),
            'upcoming' => $this->upcoming($filters),
        ];
    }

    /** Por día hasta un mes, por mes hasta 3 años y luego por año. */
    private function grouping(ReportFilters $filters): string
    {
        $days = $filters->from->diffInDays($filters->to);

        return match (true) {
            $days <= 31 => 'dia',
            $days <= 1096 => 'mes',
            default => 'anio',
        };
    }

    /**
     * Intervalos del eje, en orden y sin huecos.
     *
     * @return list<array{key: string, label: string}>
     */
    public function buckets(ReportFilters $filters, string $grouping): array
    {
        [$start, $step, $key, $label] = match ($grouping) {
            'dia' => [$filters->from, '1 day', 'Y-m-d', 'j M'],
            'anio' => [$filters->from->startOfYear(), '1 year', 'Y', 'Y'],
            default => [$filters->from->startOfMonth(), '1 month', 'Y-m', 'M Y'],
        };

        $buckets = [];

        foreach (CarbonPeriod::create($start, $step, $filters->to) as $date) {
            $buckets[] = ['key' => $date->format($key), 'label' => $date->translatedFormat($label)];
        }

        return $buckets;
    }

    private function income(ReportFilters $filters, CarbonImmutable $from, CarbonImmutable $to): float
    {
        return (float) DB::query()->fromSub($this->queries->ledger($filters, $from, $to), 'm')->sum('m.amount');
    }

    /**
     * @return array<string, float>
     */
    private function incomeBy(ReportFilters $filters, string $grouping): array
    {
        $bucket = $this->queries->bucket('m.occurred_on', $grouping);

        return DB::query()->fromSub($this->queries->ledger($filters), 'm')
            ->selectRaw("{$bucket} as bucket, SUM(m.amount) as total")
            ->groupByRaw($bucket)
            ->pluck('total', 'bucket')
            ->map(fn ($total) => (float) $total)
            ->all();
    }

    /**
     * Saldo de hoy de las cuentas que vencen en cada intervalo.
     *
     * @return array<string, float>
     */
    private function pendingBy(ReportFilters $filters, string $grouping): array
    {
        $bucket = $this->queries->bucket('financial_obligations.due_on', $grouping);

        return $this->queries->receivables($filters)
            ->toBase()->cloneWithout(['columns'])
            ->whereBetween('due_on', [$filters->from->toDateString(), $filters->to->toDateString().' 23:59:59'])
            ->selectRaw("{$bucket} as bucket, SUM(financial_obligations.amount - ".FinancialObligation::paidSql().') as total')
            ->groupByRaw($bucket)
            ->pluck('total', 'bucket')
            ->map(fn ($total) => (float) $total)
            ->all();
    }

    /**
     * @return list<array{key: string, label: string, value: float}>
     */
    private function byService(ReportFilters $filters): array
    {
        if ($filters->productId !== null) {
            $totals = [ServiceType::Subscription->value => $this->income($filters, $filters->from, $filters->to)];
        } else {
            $totals = DB::query()->fromSub(
                $this->queries->ledger($filters)->addSelect('payments.service_type'),
                'm',
            )
                ->selectRaw('m.service_type, SUM(m.amount) as total')
                ->groupBy('m.service_type')
                ->pluck('total', 'service_type')
                ->all();
        }

        return array_values(array_filter(array_map(fn (ServiceType $type) => [
            'key' => $type->value,
            'label' => $type->label(),
            'value' => (float) ($totals[$type->value] ?? 0),
        ], ServiceType::cases()), fn (array $row) => $row['value'] != 0));
    }

    /**
     * Los que más ingresos dejaron en el período; el resto, en "Otros".
     *
     * @return list<array{key: string, label: string, value: float, href: string|null}>
     */
    private function top(ReportFilters $filters, string $column, string $table, string $name, string $route, ?ServiceType $only = null): array
    {
        $rows = DB::query()->fromSub(
            $this->queries->attributed($filters)
                ->whereNotNull("lines.{$column}")
                ->when($only, fn ($query, ServiceType $type) => $query->where('lines.service_type', $type->value))
                ->when($filters->productId, fn ($query, int $id) => $query->where('lines.product_id', $id)),
            'a',
        )
            ->join("{$table} as t", 't.id', '=', "a.{$column}")
            ->selectRaw("t.id, t.{$name} as label, SUM(a.amount) as total")
            ->groupBy('t.id', "t.{$name}")
            ->havingRaw('SUM(a.amount) <> 0')
            ->orderByDesc('total')
            ->get();

        $list = $rows->take(self::TOP)->map(fn ($row) => [
            'key' => (string) $row->id,
            'label' => $row->label,
            'value' => (float) $row->total,
            'href' => route($route, $row->id, false),
        ])->values()->all();

        if ($rows->count() > self::TOP) {
            $list[] = ['key' => 'otros', 'label' => 'Otros', 'value' => (float) $rows->slice(self::TOP)->sum('total'), 'href' => null];
        }

        return $list;
    }

    /**
     * Ingresos que no se aplicaron a ninguna cuenta (saldo a favor).
     */
    private function unassigned(ReportFilters $filters): float
    {
        if ($filters->productId !== null) {
            return 0.0;
        }

        $ledger = $this->income($filters, $filters->from, $filters->to);
        $applied = (float) DB::query()->fromSub($this->queries->attributed($filters), 'a')->sum('a.amount');

        return round($ledger - $applied, 2);
    }

    /**
     * @return array{payments: int, toConfirm: int}
     */
    private function paymentCounts(ReportFilters $filters): array
    {
        $counts = Payment::query()
            ->where('currency', $filters->currency->value)
            ->whereBetween('paid_on', [$filters->from->toDateString(), $filters->to->toDateString().' 23:59:59'])
            ->whereNot('status', PaymentStatus::Rejected->value)
            ->when($filters->clientId, fn ($query, int $id) => $query->where('client_id', $id))
            ->when($filters->serviceType, fn ($query, ServiceType $type) => $query->where('service_type', $type->value))
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [PaymentStatus::Pending->value])
            ->first();

        return ['payments' => (int) $counts?->total, 'toConfirm' => (int) $counts?->pending];
    }

    /**
     * Facturas registradas en el período y, de ellas, las que tienen saldo.
     *
     * @return array{invoices: int, unpaidInvoices: int}
     */
    private function invoiceCounts(ReportFilters $filters): array
    {
        $invoices = BillingDocument::query()
            ->where('type', DocumentType::Invoice->value)
            ->voided(false)
            ->where('currency', $filters->currency->value)
            ->whereBetween('issued_on', [$filters->from->toDateString(), $filters->to->toDateString().' 23:59:59'])
            ->when($filters->clientId, fn ($query, int $id) => $query->where('client_id', $id));

        return [
            'invoices' => (clone $invoices)->count(),
            'unpaidInvoices' => (clone $invoices)->whereHas('obligation', fn ($obligation) => $obligation->open())->count(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function upcoming(ReportFilters $filters): array
    {
        return $this->queries->receivables($filters)
            ->with('client:id,trade_name')
            ->whereBetween('due_on', [today()->toDateString(), today()->addDays(self::UPCOMING_DAYS)->toDateString().' 23:59:59'])
            ->orderBy('due_on')
            ->orderBy('id')
            ->limit(self::TOP)
            ->get()
            ->map(fn (FinancialObligation $obligation) => [
                'id' => $obligation->id,
                'code' => $obligation->code,
                'concept' => $obligation->concept,
                'client' => $obligation->client->trade_name,
                'dueOn' => $obligation->due_on->toDateString(),
                'balance' => $obligation->balanceCents() / 100,
                'href' => route('billing.obligations.show', $obligation, false),
            ])
            ->all();
    }
}
