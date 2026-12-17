<?php

namespace App\Services\Reports;

use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\MaintenanceContract;
use App\Models\Subscription;
use App\Support\Reports\ReportFilters;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Consultas base de los indicadores financieros. Todo se calcula en SQL
 * con los datos registrados:
 *
 * - Ingresos: el libro de movimientos (pagos confirmados, menos
 *   reembolsos y anulaciones, en la fecha del pago o de la devolución).
 * - Reparto por producto, proyecto o contrato: lo aplicado de esos pagos a
 *   sus cuentas, menos lo reembolsado de cada cuenta. Coincide con el libro
 *   salvo el saldo a favor que todavía no se aplicó a ninguna cuenta.
 */
class FinancialQueries
{
    /**
     * Movimientos del libro en el período. Columnas: occurred_on, type, amount.
     */
    public function ledger(ReportFilters $filters, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Builder
    {
        $query = DB::table('financial_movements')
            ->join('payments', 'payments.id', '=', 'financial_movements.payment_id')
            ->where('financial_movements.currency', $filters->currency->value)
            ->whereBetween('financial_movements.occurred_on', [($from ?? $filters->from)->toDateString(), ($to ?? $filters->to)->toDateString().' 23:59:59'])
            ->when($filters->clientId, fn (Builder $query, int $id) => $query->where('financial_movements.client_id', $id))
            ->when($filters->serviceType, fn (Builder $query, ServiceType $type) => $query->where('payments.service_type', $type->value));

        // Con un producto elegido solo cuenta lo aplicado a sus suscripciones.
        if ($filters->productId !== null) {
            return $this->attributed($filters, $from, $to)
                ->where('lines.product_id', $filters->productId)
                ->select(['lines.day as occurred_on', 'lines.kind as type', 'lines.amount']);
        }

        return $query->select(['financial_movements.occurred_on', 'financial_movements.type', 'financial_movements.amount']);
    }

    /**
     * Lo cobrado de cada cuenta en el período, con su origen. Columnas:
     * day, kind (ingreso|reembolso), amount, client_id, obligation_id,
     * service_type, product_id, project_id, contract_id.
     */
    public function attributed(ReportFilters $filters, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Builder
    {
        $received = array_map(fn (PaymentStatus $status) => $status->value, PaymentStatus::received());

        $applied = DB::table('payment_allocations')
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->whereIn('payments.status', $received)
            ->select([
                'payments.paid_on as day',
                DB::raw("'ingreso' as kind"),
                'payment_allocations.amount',
                'payment_allocations.obligation_id',
            ]);

        $refunded = DB::table('refunds')
            ->join('payment_allocations', 'payment_allocations.id', '=', 'refunds.allocation_id')
            ->select([
                'refunds.refunded_on as day',
                DB::raw("'reembolso' as kind"),
                DB::raw('-refunds.amount as amount'),
                'payment_allocations.obligation_id',
            ]);

        $subscription = (new Subscription)->getMorphClass();
        $project = (new CustomProject)->getMorphClass();
        $contract = (new MaintenanceContract)->getMorphClass();

        return DB::query()
            ->fromSub(
                DB::query()->fromSub($applied->unionAll($refunded), 'raw')
                    ->join('financial_obligations as o', 'o.id', '=', 'raw.obligation_id')
                    ->leftJoin('subscriptions as s', fn (JoinClause $join) => $join->on('s.id', '=', 'o.source_id')->where('o.source_type', $subscription))
                    ->leftJoin('maintenance_contracts as mc', fn (JoinClause $join) => $join->on('mc.id', '=', 'o.source_id')->where('o.source_type', $contract))
                    ->select([
                        'raw.day', 'raw.kind', 'raw.amount', 'raw.obligation_id',
                        'o.client_id', 'o.currency', 'o.service_type',
                        's.product_id',
                        'mc.id as contract_id',
                    ])
                    ->selectRaw('CASE WHEN o.source_type = ? THEN o.source_id ELSE mc.project_id END as project_id', [$project]),
                'lines',
            )
            ->where('lines.currency', $filters->currency->value)
            ->whereBetween('lines.day', [($from ?? $filters->from)->toDateString(), ($to ?? $filters->to)->toDateString().' 23:59:59'])
            ->when($filters->clientId, fn (Builder $query, int $id) => $query->where('lines.client_id', $id))
            ->when($filters->serviceType, fn (Builder $query, ServiceType $type) => $query->where('lines.service_type', $type->value));
    }

    /**
     * Cuentas con saldo, con lo pagado ya calculado (paid_amount).
     *
     * @return \Illuminate\Database\Eloquent\Builder<FinancialObligation>
     */
    public function receivables(ReportFilters $filters): \Illuminate\Database\Eloquent\Builder
    {
        $subscription = (new Subscription)->getMorphClass();

        return FinancialObligation::query()
            ->open()
            ->withPaid()
            ->where('financial_obligations.currency', $filters->currency->value)
            ->when($filters->clientId, fn ($query, int $id) => $query->where('financial_obligations.client_id', $id))
            ->when($filters->serviceType, fn ($query, ServiceType $type) => $query->where('financial_obligations.service_type', $type->value))
            ->when($filters->productId, fn ($query, int $id) => $query
                ->where('financial_obligations.source_type', $subscription)
                ->whereIn('financial_obligations.source_id', Subscription::query()->where('product_id', $id)->select('id')));
    }

    /**
     * Suma de saldos de cuentas abiertas, en SQL.
     */
    public function balance(\Illuminate\Database\Eloquent\Builder $receivables): float
    {
        return (float) $receivables->toBase()->cloneWithout(['columns'])
            ->selectRaw('SUM(financial_obligations.amount - '.FinancialObligation::paidSql().') as balance')
            ->value('balance');
    }

    /**
     * Expresión SQL que agrupa una fecha por día, mes o año.
     */
    public function bucket(string $column, string $grouping): string
    {
        $format = match ($grouping) {
            'dia' => '%Y-%m-%d',
            'anio' => '%Y',
            default => '%Y-%m',
        };

        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('{$format}', {$column})"
            : "DATE_FORMAT({$column}, '{$format}')";
    }
}
