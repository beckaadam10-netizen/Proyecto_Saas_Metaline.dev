import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import { ChartDataTable } from '@/components/dashboard/chart-data-table';
import { DashboardCard } from '@/components/dashboard/dashboard-card';
import {
    ChartContainer,
    ChartLegend,
    ChartLegendContent,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';
import { formatCurrency, formatCurrencyCompact } from '@/lib/format';
import type { FinancialSummary } from '@/types';

type Trend = FinancialSummary['trend'];

const UNIT: Record<FinancialSummary['grouping'], string> = {
    dia: 'día',
    mes: 'mes',
    anio: 'año',
};

const incomeConfig = {
    collected: { label: 'Ingresos', color: 'var(--chart-1)' },
} satisfies ChartConfig;

/** Par validado (app.css): vino para lo cobrado, azul para lo pendiente. */
const compareConfig = {
    collected: { label: 'Cobrado', color: 'var(--series-collected)' },
    pending: { label: 'Por cobrar', color: 'var(--series-pending)' },
} satisfies ChartConfig;

function Axes({ currency }: { currency: string }) {
    return (
        <>
            <CartesianGrid vertical={false} strokeDasharray="3 3" />
            <XAxis
                dataKey="label"
                tickLine={false}
                axisLine={false}
                tickMargin={8}
                minTickGap={16}
            />
            <YAxis
                tickLine={false}
                axisLine={false}
                width={60}
                tickFormatter={(value: number) =>
                    formatCurrencyCompact(value, currency)
                }
            />
        </>
    );
}

function Tooltip({
    currency,
    labels,
}: {
    currency: string;
    labels: ChartConfig;
}) {
    return (
        <ChartTooltip
            cursor={{ fill: 'var(--muted)' }}
            content={
                <ChartTooltipContent
                    indicator="dot"
                    formatter={(value, name, item) => (
                        <span className="flex w-full items-center justify-between gap-4">
                            <span className="inline-flex items-center gap-1.5 text-muted-foreground">
                                <span
                                    className="size-2 rounded-full"
                                    style={{ background: item.color }}
                                />
                                {labels[String(name)]?.label ?? name}
                            </span>
                            <span className="font-mono font-medium tabular-nums">
                                {formatCurrency(Number(value), currency)}
                            </span>
                        </span>
                    )}
                />
            }
        />
    );
}

/** Ingresos de cada intervalo: una serie, sin leyenda. */
export function IncomeChart({
    trend,
    grouping,
    currency,
    periodLabel,
}: {
    trend: Trend;
    grouping: FinancialSummary['grouping'];
    currency: string;
    periodLabel: string;
}) {
    const hasData = trend.some((point) => point.collected !== 0);

    return (
        <DashboardCard
            title={`Ingresos por ${UNIT[grouping]}`}
            description={periodLabel}
        >
            {hasData ? (
                <>
                    <ChartContainer
                        config={incomeConfig}
                        className="h-64 w-full"
                    >
                        <BarChart
                            data={trend}
                            margin={{ left: 4, right: 8, top: 8 }}
                        >
                            <Axes currency={currency} />
                            <Tooltip
                                currency={currency}
                                labels={incomeConfig}
                            />
                            <Bar
                                dataKey="collected"
                                fill="var(--color-collected)"
                                radius={[4, 4, 0, 0]}
                                maxBarSize={28}
                            />
                        </BarChart>
                    </ChartContainer>
                    <ChartDataTable
                        caption={`Ingresos por ${UNIT[grouping]}, ${periodLabel}`}
                        columns={['Intervalo', 'Ingresos']}
                        rows={trend.map((point) => ({
                            label: point.label,
                            value: formatCurrency(point.collected, currency),
                        }))}
                    />
                </>
            ) : (
                <Empty text="No hay pagos confirmados en este período." />
            )}
        </DashboardCard>
    );
}

/**
 * Lo cobrado frente a lo que falta cobrar de las cuentas que vencen en
 * cada intervalo. Dos series: leyenda y tabla equivalente.
 */
export function CompareChart({
    trend,
    grouping,
    currency,
}: {
    trend: Trend;
    grouping: FinancialSummary['grouping'];
    currency: string;
}) {
    const hasData = trend.some(
        (point) => point.collected !== 0 || point.pending !== 0,
    );

    return (
        <DashboardCard
            title="Cobrado y por cobrar"
            description={`Por cobrar: saldo de hoy de las cuentas que vencen en cada ${UNIT[grouping]}.`}
        >
            {hasData ? (
                <>
                    <ChartContainer
                        config={compareConfig}
                        className="h-64 w-full"
                    >
                        <BarChart
                            data={trend}
                            margin={{ left: 4, right: 8, top: 8 }}
                            barGap={2}
                        >
                            <Axes currency={currency} />
                            <Tooltip
                                currency={currency}
                                labels={compareConfig}
                            />
                            <ChartLegend content={<ChartLegendContent />} />
                            <Bar
                                dataKey="collected"
                                fill="var(--color-collected)"
                                radius={[4, 4, 0, 0]}
                                maxBarSize={20}
                            />
                            <Bar
                                dataKey="pending"
                                fill="var(--color-pending)"
                                radius={[4, 4, 0, 0]}
                                maxBarSize={20}
                            />
                        </BarChart>
                    </ChartContainer>
                    <table className="sr-only">
                        <caption>
                            Cobrado y por cobrar por {UNIT[grouping]}
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">Intervalo</th>
                                <th scope="col">Cobrado</th>
                                <th scope="col">Por cobrar</th>
                            </tr>
                        </thead>
                        <tbody>
                            {trend.map((point) => (
                                <tr key={point.key}>
                                    <th scope="row">{point.label}</th>
                                    <td>
                                        {formatCurrency(
                                            point.collected,
                                            currency,
                                        )}
                                    </td>
                                    <td>
                                        {formatCurrency(
                                            point.pending,
                                            currency,
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </>
            ) : (
                <Empty text="No hay cobros ni vencimientos en este período." />
            )}
        </DashboardCard>
    );
}

function Empty({ text }: { text: string }) {
    return (
        <p className="flex h-64 items-center justify-center text-center text-sm text-muted-foreground">
            {text}
        </p>
    );
}
