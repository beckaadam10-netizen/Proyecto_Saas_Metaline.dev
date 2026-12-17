<?php

namespace App\Services\Reports;

use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\BillingDocument;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\Refund;
use App\Support\Reports\ReportFilters;
use App\Support\Reports\ReportTable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Reportes financieros. Todo sale de los registros: nada se estima.
 */
class FinancialReports
{
    /** Filas que se muestran en pantalla; el archivo exportado lleva más. */
    public const SCREEN_LIMIT = 500;

    public const EXPORT_LIMIT = 20000;

    /**
     * Reportes disponibles y qué filtros usa cada uno.
     *
     * @var array<string, array{title: string, description: string, filters: list<string>}>
     */
    public const REPORTS = [
        'ingresos' => [
            'title' => 'Ingresos',
            'description' => 'Ingresos, reembolsos y anulaciones por día, mes o año.',
            'filters' => ['periodo', 'agrupar', 'cliente', 'tipo', 'producto'],
        ],
        'productos' => [
            'title' => 'Ingresos por producto SaaS',
            'description' => 'Lo cobrado de las suscripciones de cada producto.',
            'filters' => ['periodo', 'cliente', 'producto'],
        ],
        'proyectos' => [
            'title' => 'Ingresos por proyectos a medida',
            'description' => 'Lo cobrado de cada proyecto, sin el mantenimiento.',
            'filters' => ['periodo', 'cliente'],
        ],
        'mantenimiento' => [
            'title' => 'Ingresos por mantenimiento',
            'description' => 'Lo cobrado de cada contrato de mantenimiento.',
            'filters' => ['periodo', 'cliente'],
        ],
        'cuentas' => [
            'title' => 'Cuentas por cobrar',
            'description' => 'Todo lo que se debe hoy, vencido o no.',
            'filters' => ['cliente', 'tipo', 'producto'],
        ],
        'vencidos' => [
            'title' => 'Pagos vencidos',
            'description' => 'Cuentas con saldo cuyo vencimiento ya pasó.',
            'filters' => ['cliente', 'tipo', 'producto'],
        ],
        'pagos' => [
            'title' => 'Historial de pagos',
            'description' => 'Pagos registrados en el período, en cualquier estado.',
            'filters' => ['periodo', 'cliente', 'tipo'],
        ],
        'facturacion' => [
            'title' => 'Estado de facturación',
            'description' => 'Proformas, recibos y facturas registradas en el período.',
            'filters' => ['periodo', 'cliente'],
        ],
    ];

    public function __construct(private FinancialQueries $queries) {}

    public function build(string $key, ReportFilters $filters, int $limit = self::SCREEN_LIMIT): ReportTable
    {
        return match ($key) {
            'productos' => $this->bySource($key, $filters, 'product_id'),
            'proyectos' => $this->bySource($key, $filters, 'project_id'),
            'mantenimiento' => $this->bySource($key, $filters, 'contract_id'),
            'cuentas' => $this->receivables($key, $filters, $limit, overdue: false),
            'vencidos' => $this->receivables($key, $filters, $limit, overdue: true),
            'pagos' => $this->payments($filters, $limit),
            'facturacion' => $this->documents($filters, $limit),
            default => $this->income($filters),
        };
    }

    /** Usa el período: sin él, el reporte es una foto de hoy. */
    public static function usesPeriod(string $key): bool
    {
        return in_array('periodo', self::REPORTS[$key]['filters'] ?? [], true);
    }

    // ── Ingresos ─────────────────────────────────────────────────────

    private function income(ReportFilters $filters): ReportTable
    {
        $bucket = $this->queries->bucket('m.occurred_on', $filters->grouping);

        $rows = DB::query()->fromSub($this->queries->ledger($filters), 'm')
            ->selectRaw("{$bucket} as bucket")
            ->selectRaw("SUM(CASE WHEN m.type = 'ingreso' THEN m.amount ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN m.type = 'reembolso' THEN m.amount ELSE 0 END) as refunds")
            ->selectRaw("SUM(CASE WHEN m.type = 'anulacion' THEN m.amount ELSE 0 END) as voids")
            ->selectRaw('SUM(m.amount) as net')
            ->groupByRaw($bucket)
            ->orderBy('bucket')
            ->get()
            ->map(fn ($row) => [
                'period' => $this->periodLabel($row->bucket, $filters->grouping),
                'income' => (float) $row->income,
                'refunds' => (float) $row->refunds,
                'voids' => (float) $row->voids,
                'net' => (float) $row->net,
            ])
            ->all();

        return new ReportTable(
            'ingresos',
            self::REPORTS['ingresos']['title'],
            [
                $this->column('period', match ($filters->grouping) {
                    'dia' => 'Día',
                    'anio' => 'Año',
                    default => 'Mes',
                }),
                $this->column('income', 'Ingresos', 'money'),
                $this->column('refunds', 'Reembolsos', 'money'),
                $this->column('voids', 'Anulaciones', 'money'),
                $this->column('net', 'Neto', 'money'),
            ],
            $rows,
            $this->sum($rows, ['income', 'refunds', 'voids', 'net']),
            [
                'Solo cuentan los pagos confirmados, en la fecha en que se pagaron. Un reembolso resta en la fecha en que se devolvió.',
                'Una anulación corrige un pago confirmado por error: resta en la misma fecha del pago.',
            ],
        );
    }

    /**
     * Lo cobrado por producto, proyecto o contrato.
     */
    private function bySource(string $key, ReportFilters $filters, string $column): ReportTable
    {
        $lines = $this->queries->attributed($filters)
            ->whereNotNull("lines.{$column}")
            ->when($key === 'proyectos', fn (Builder $query) => $query->where('lines.service_type', ServiceType::Project->value))
            ->when($key === 'productos' && $filters->productId, fn (Builder $query) => $query->where('lines.product_id', $filters->productId));

        $query = DB::query()->fromSub($lines, 'a')
            ->selectRaw('COUNT(DISTINCT a.obligation_id) as accounts')
            ->selectRaw("SUM(CASE WHEN a.kind = 'ingreso' THEN a.amount ELSE 0 END) as collected")
            ->selectRaw("SUM(CASE WHEN a.kind = 'reembolso' THEN a.amount ELSE 0 END) as refunded")
            ->selectRaw('SUM(a.amount) as net')
            ->orderByDesc('net');

        [$columns, $query, $describe] = match ($key) {
            'productos' => [
                [$this->column('name', 'Producto'), $this->column('accounts', 'Cuentas cobradas', 'number')],
                $query->join('saas_products as t', 't.id', '=', 'a.product_id')
                    ->addSelect(['t.id', 't.name'])
                    ->groupBy('t.id', 't.name'),
                fn ($row) => ['name' => $row->name, 'accounts' => (int) $row->accounts, 'href' => route('products.show', $row->id, false)],
            ],
            'proyectos' => [
                [$this->column('code', 'Código'), $this->column('name', 'Proyecto'), $this->column('client', 'Cliente')],
                $query->join('custom_projects as t', 't.id', '=', 'a.project_id')
                    ->join('clients as c', 'c.id', '=', 't.client_id')
                    ->addSelect(['t.id', 't.code', 't.name', 'c.trade_name'])
                    ->groupBy('t.id', 't.code', 't.name', 'c.trade_name'),
                fn ($row) => ['code' => $row->code, 'name' => $row->name, 'client' => $row->trade_name, 'href' => route('projects.show', $row->id, false)],
            ],
            default => [
                [$this->column('code', 'Contrato'), $this->column('name', 'Servicio'), $this->column('project', 'Proyecto'), $this->column('client', 'Cliente')],
                $query->join('maintenance_contracts as t', 't.id', '=', 'a.contract_id')
                    ->join('custom_projects as p', 'p.id', '=', 't.project_id')
                    ->join('clients as c', 'c.id', '=', 't.client_id')
                    ->addSelect(['t.id', 't.code', 't.name', 'p.name as project', 'c.trade_name'])
                    ->groupBy('t.id', 't.code', 't.name', 'p.name', 'c.trade_name'),
                fn ($row) => ['code' => $row->code, 'name' => $row->name, 'project' => $row->project, 'client' => $row->trade_name, 'href' => route('projects.maintenance.show', $row->id, false)],
            ],
        };

        $rows = $query->get()->map(function ($row) use ($describe) {
            $fields = $describe($row);

            return [
                ...array_diff_key($fields, ['href' => true]),
                'collected' => (float) $row->collected,
                'refunded' => (float) $row->refunded,
                'net' => (float) $row->net,
                'href' => $fields['href'],
            ];
        })->values()->all();

        return new ReportTable(
            $key,
            self::REPORTS[$key]['title'],
            [...$columns, $this->column('collected', 'Cobrado', 'money'), $this->column('refunded', 'Reembolsado', 'money'), $this->column('net', 'Neto', 'money')],
            $rows,
            $this->sum($rows, ['collected', 'refunded', 'net']),
            ['Lo cobrado es lo aplicado de los pagos confirmados a las cuentas de cada origen, en la fecha del pago. Un reembolso resta en la fecha en que se devolvió.'],
        );
    }

    // ── Cuentas por cobrar ───────────────────────────────────────────

    private function receivables(string $key, ReportFilters $filters, int $limit, bool $overdue): ReportTable
    {
        $today = CarbonImmutable::today();
        $query = $this->queries->receivables($filters)
            ->when($overdue, fn ($query) => $query->whereDate('due_on', '<', $today));

        $totals = (clone $query)->toBase()->cloneWithout(['columns'])
            ->selectRaw('SUM(financial_obligations.amount) as amount, SUM('.FinancialObligation::paidSql().') as paid')
            ->first();

        $items = $query->with('client:id,trade_name')->orderBy('due_on')->orderBy('id')->limit($limit + 1)->get();

        $rows = $items->take($limit)->map(fn (FinancialObligation $obligation) => [
            'code' => $obligation->code,
            'client' => $obligation->client->trade_name,
            'concept' => $obligation->concept,
            ...($overdue ? [] : ['type' => $obligation->service_type->label(), 'issued' => $obligation->issued_on->toDateString()]),
            'due' => $obligation->due_on->toDateString(),
            ...($overdue ? ['days' => (int) $obligation->due_on->diffInDays($today)] : []),
            'amount' => (float) $obligation->amount,
            'paid' => $obligation->paidCents() / 100,
            'balance' => $obligation->balanceCents() / 100,
            ...($overdue ? [] : ['status' => $obligation->status()->label()]),
            'href' => route('billing.obligations.show', $obligation, false),
        ])->values()->all();

        $columns = $overdue
            ? [
                $this->column('code', 'Cuenta'), $this->column('client', 'Cliente'), $this->column('concept', 'Concepto'),
                $this->column('due', 'Venció', 'date'), $this->column('days', 'Días de atraso', 'number'),
                $this->column('amount', 'Importe', 'money'), $this->column('paid', 'Pagado', 'money'), $this->column('balance', 'Saldo', 'money'),
            ]
            : [
                $this->column('code', 'Cuenta'), $this->column('client', 'Cliente'), $this->column('concept', 'Concepto'), $this->column('type', 'Tipo'),
                $this->column('issued', 'Emitida', 'date'), $this->column('due', 'Vence', 'date'),
                $this->column('amount', 'Importe', 'money'), $this->column('paid', 'Pagado', 'money'), $this->column('balance', 'Saldo', 'money'),
                $this->column('status', 'Estado'),
            ];

        $amount = (float) ($totals->amount ?? 0);
        $paid = (float) ($totals->paid ?? 0);

        return new ReportTable(
            $key,
            self::REPORTS[$key]['title'],
            $columns,
            $rows,
            ['amount' => $amount, 'paid' => $paid, 'balance' => round($amount - $paid, 2)],
            ['Saldos al '.$today->format('d/m/Y').'. Lo pagado solo incluye pagos confirmados, menos reembolsos.'],
            $items->count() > $limit,
        );
    }

    // ── Pagos ────────────────────────────────────────────────────────

    private function payments(ReportFilters $filters, int $limit): ReportTable
    {
        $received = array_map(fn (PaymentStatus $status) => $status->value, PaymentStatus::received());

        $query = Payment::query()
            ->where('payments.currency', $filters->currency->value)
            ->whereBetween('paid_on', [$filters->from->toDateString(), $filters->to->toDateString().' 23:59:59'])
            ->when($filters->clientId, fn ($query, int $id) => $query->where('client_id', $id))
            ->when($filters->serviceType, fn ($query, ServiceType $type) => $query->where('service_type', $type->value));

        $receivedQuery = (clone $query)->whereIn('status', $received);
        $total = (float) (clone $receivedQuery)->sum('amount')
            - (float) Refund::query()->whereIn('payment_id', $receivedQuery->select('id'))->sum('amount');

        $items = $query->with(['client:id,trade_name', 'method:id,name'])
            ->withSum('refunds', 'amount')
            ->orderBy('paid_on')->orderBy('id')
            ->limit($limit + 1)
            ->get();

        $rows = $items->take($limit)->map(fn (Payment $payment) => [
            'code' => $payment->code,
            'date' => $payment->paid_on->toDateString(),
            'client' => $payment->client->trade_name,
            'concept' => $payment->concept,
            'type' => $payment->service_type->label(),
            'method' => $payment->method->name,
            'reference' => $payment->reference,
            'status' => $payment->status->label(),
            'amount' => (float) $payment->amount,
            'net' => $payment->status->isReceived() ? round((float) $payment->amount - (float) $payment->refunds_sum_amount, 2) : 0.0,
            'href' => route('billing.payments.show', $payment, false),
        ])->values()->all();

        return new ReportTable(
            'pagos',
            self::REPORTS['pagos']['title'],
            [
                $this->column('code', 'Pago'), $this->column('date', 'Fecha', 'date'), $this->column('client', 'Cliente'),
                $this->column('concept', 'Concepto'), $this->column('type', 'Tipo'), $this->column('method', 'Método'),
                $this->column('reference', 'Referencia'), $this->column('status', 'Estado'),
                $this->column('amount', 'Monto', 'money'), $this->column('net', 'Recibido neto', 'money'),
            ],
            $rows,
            ['net' => round($total, 2)],
            ['"Recibido neto" solo cuenta los pagos confirmados, menos lo reembolsado. Pendientes, rechazados y anulados suman 0.'],
            $items->count() > $limit,
        );
    }

    // ── Documentos ───────────────────────────────────────────────────

    private function documents(ReportFilters $filters, int $limit): ReportTable
    {
        $items = BillingDocument::query()
            ->forList()
            ->where('currency', $filters->currency->value)
            ->whereBetween('issued_on', [$filters->from->toDateString(), $filters->to->toDateString().' 23:59:59'])
            ->when($filters->clientId, fn ($query, int $id) => $query->where('client_id', $id))
            ->orderBy('issued_on')->orderBy('id')
            ->limit($limit + 1)
            ->get();

        $rows = $items->take($limit)->map(fn (BillingDocument $document) => [
            'code' => $document->code,
            'type' => $document->type->label(),
            'date' => $document->issued_on->toDateString(),
            'client' => $document->client->trade_name,
            'concept' => $document->concept,
            'fiscal' => $document->fiscal_number,
            'total' => (float) $document->total,
            'status' => $document->status()->label(),
            'href' => route('billing.documents.show', $document, false),
        ])->values()->all();

        return new ReportTable(
            'facturacion',
            self::REPORTS['facturacion']['title'],
            [
                $this->column('code', 'Documento'), $this->column('type', 'Tipo'), $this->column('date', 'Fecha', 'date'),
                $this->column('client', 'Cliente'), $this->column('concept', 'Concepto'), $this->column('fiscal', 'N.º fiscal'),
                $this->column('total', 'Total', 'money'), $this->column('status', 'Estado'),
            ],
            $rows,
            null,
            ['Las proformas y los recibos no son comprobantes fiscales. Las facturas se emiten fuera del sistema y aquí solo se registran.'],
            $items->count() > $limit,
        );
    }

    // ── Apoyo ────────────────────────────────────────────────────────

    /**
     * @return array{key: string, label: string, type: 'text'|'money'|'date'|'number'}
     */
    private function column(string $key, string $label, string $type = 'text'): array
    {
        return ['key' => $key, 'label' => $label, 'type' => $type];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $keys
     * @return array<string, float>
     */
    private function sum(array $rows, array $keys): array
    {
        return collect($keys)->mapWithKeys(fn (string $key) => [$key => round(array_sum(array_column($rows, $key)), 2)])->all();
    }

    private function periodLabel(string $bucket, string $grouping): string
    {
        return match ($grouping) {
            'dia' => CarbonImmutable::createFromFormat('Y-m-d', $bucket)->format('d/m/Y'),
            'anio' => $bucket,
            default => ucfirst(CarbonImmutable::createFromFormat('Y-m-d', "{$bucket}-01")->translatedFormat('F Y')),
        };
    }
}
