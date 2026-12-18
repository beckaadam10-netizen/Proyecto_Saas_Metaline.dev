import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { ChartColumn, Info } from 'lucide-react';
import { BillingNav } from '@/components/billing/billing-nav';
import { DashboardCard } from '@/components/dashboard/dashboard-card';
import { PageHeader } from '@/components/records/page-header';
import {
    ReportFilters,
    useReportFilters,
} from '@/components/reports/report-filters';
import { ShareBars } from '@/components/reports/share-bars';
import { CompareChart, IncomeChart } from '@/components/reports/trend-charts';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate, formatNumber } from '@/lib/format';
import { index } from '@/routes/billing';
import { index as obligations } from '@/routes/billing/obligations';
import { index as payments } from '@/routes/billing/payments';
import { index as reports } from '@/routes/reports';
import type {
    FinancialSummary,
    ReportFilterOptions,
    ReportFilterValues,
} from '@/types';

type Props = {
    summary: FinancialSummary;
    filters: ReportFilterValues;
    options: ReportFilterOptions;
    canReports: boolean;
};

export default function BillingSummary({
    summary,
    filters,
    options,
    canReports,
}: Props) {
    const apply = useReportFilters(index.url, filters, ['summary']);
    const money = (value: number) => formatCurrency(value, filters.moneda);
    const period = `${formatDate(filters.desde)} – ${formatDate(filters.hasta)}`;
    const { kpis } = summary;

    return (
        <>
            <Head title="Panel financiero" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pagos y facturación"
                    title="Panel financiero"
                    description="Calculado con los pagos confirmados y las cuentas registradas. Los importes no se mezclan entre monedas."
                    actions={
                        canReports && (
                            <Button variant="outline" asChild>
                                <Link href={reports()}>
                                    <ChartColumn />
                                    Ver reportes
                                </Link>
                            </Button>
                        )
                    }
                />
                <BillingNav />

                <ReportFilters
                    filters={filters}
                    options={options}
                    show={['periodo', 'cliente', 'tipo', 'producto']}
                    onChange={apply}
                />

                <section
                    aria-label="Indicadores"
                    className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4"
                >
                    <Metric
                        label="Ingresos del mes"
                        value={money(kpis.monthIncome)}
                        hint="Mes en curso"
                    />
                    <Metric
                        label="Ingresos del año"
                        value={money(kpis.yearIncome)}
                        hint="Año en curso"
                    />
                    <Metric
                        label="Total cobrado"
                        value={money(kpis.collected)}
                        hint={period}
                    />
                    <Metric
                        label="Pendiente de cobro"
                        value={money(kpis.pending)}
                        hint="Saldo de hoy, todavía no vencido"
                    />
                    <Metric
                        label="Vencido"
                        value={
                            kpis.overdue > 0 ? (
                                <Link
                                    href={obligations({
                                        query: { estado: 'vencida' },
                                    })}
                                    className="text-destructive-foreground hover:underline"
                                >
                                    {money(kpis.overdue)}
                                </Link>
                            ) : (
                                money(0)
                            )
                        }
                        hint="Saldo de hoy con el vencimiento pasado"
                    />
                    <Metric
                        label="Pagos registrados"
                        value={formatNumber(kpis.payments)}
                        hint={
                            kpis.toConfirm > 0 ? (
                                <Link
                                    href={payments({
                                        query: { estado: 'pendiente' },
                                    })}
                                    className="hover:underline"
                                >
                                    {kpis.toConfirm === 1
                                        ? '1 por confirmar'
                                        : `${formatNumber(kpis.toConfirm)} por confirmar`}
                                </Link>
                            ) : (
                                'En el período, sin rechazados'
                            )
                        }
                    />
                    <Metric
                        label="Facturas registradas"
                        value={formatNumber(kpis.invoices)}
                        hint="En el período, sin anuladas"
                    />
                    <Metric
                        label="Facturas por cobrar"
                        value={formatNumber(kpis.unpaidInvoices)}
                        hint="De esas, con saldo pendiente"
                    />
                </section>

                <div className="grid gap-4 xl:grid-cols-2">
                    <IncomeChart
                        trend={summary.trend}
                        grouping={summary.grouping}
                        currency={filters.moneda}
                        periodLabel={period}
                    />
                    <CompareChart
                        trend={summary.trend}
                        grouping={summary.grouping}
                        currency={filters.moneda}
                    />
                </div>

                <div className="grid gap-4 xl:grid-cols-3">
                    <ShareBars
                        title="Por tipo de servicio"
                        description={period}
                        rows={summary.byService}
                        format={(value) =>
                            formatCurrency(value, filters.moneda)
                        }
                        empty="Sin ingresos en este período."
                    />
                    <ShareBars
                        title="Por producto SaaS"
                        description="Lo cobrado de sus suscripciones"
                        rows={summary.byProduct}
                        format={(value) =>
                            formatCurrency(value, filters.moneda)
                        }
                        empty="Sin cobros de suscripciones en este período."
                    />
                    <ShareBars
                        title="Por sistema a la medida"
                        description="Lo cobrado de cada proyecto, sin mantenimiento"
                        rows={summary.byProject}
                        format={(value) =>
                            formatCurrency(value, filters.moneda)
                        }
                        empty="Sin cobros de proyectos en este período."
                    />
                </div>

                {summary.unassigned !== 0 && (
                    <p className="flex items-start gap-2 text-sm text-muted-foreground">
                        <Info className="mt-0.5 size-4 shrink-0" />
                        {money(summary.unassigned)} del período quedaron como
                        saldo a favor, sin aplicar a ninguna cuenta: cuentan
                        como ingreso, pero no en los repartos por producto o
                        proyecto.
                    </p>
                )}

                <DashboardCard
                    title="Próximos vencimientos"
                    description="Cuentas con saldo que vencen en los próximos 30 días"
                    contentClassName="p-0"
                >
                    {summary.upcoming.length === 0 ? (
                        <p className="px-5 py-10 text-center text-sm text-muted-foreground">
                            Nada vence en los próximos 30 días.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border">
                            {summary.upcoming.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm"
                                >
                                    <div className="min-w-0">
                                        <Link
                                            href={item.href}
                                            className="font-medium hover:underline"
                                        >
                                            {item.concept}
                                        </Link>
                                        <p className="text-xs text-muted-foreground">
                                            <span className="font-mono">
                                                {item.code}
                                            </span>
                                            {` · ${item.client}`}
                                        </p>
                                    </div>
                                    <div className="text-right">
                                        <p className="font-medium tabular-nums">
                                            {money(item.balance)}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            Vence el {formatDate(item.dueOn)}
                                        </p>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </DashboardCard>
            </div>
        </>
    );
}

BillingSummary.layout = {
    breadcrumbs: [
        { title: 'Pagos y facturación', href: index() },
        { title: 'Panel financiero', href: index() },
    ],
};

/** Indicador del panel: cifra grande y una nota debajo. */
function Metric({
    label,
    value,
    hint,
}: {
    label: string;
    value: ReactNode;
    hint: ReactNode;
}) {
    return (
        <div className="flex min-w-0 flex-col gap-2 rounded-xl border border-border bg-card p-4">
            <p className="text-xs font-medium text-muted-foreground">{label}</p>
            <p className="truncate text-2xl font-semibold tracking-tight tabular-nums">
                {value}
            </p>
            <p className="truncate text-[11px] text-muted-foreground">{hint}</p>
        </div>
    );
}
