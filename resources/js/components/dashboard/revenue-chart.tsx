import { Area, AreaChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';
import { formatCurrency, formatCurrencyCompact } from '@/lib/format';
import type { SeriesSlot } from '@/types';
import { ChartDataTable } from './chart-data-table';
import { DashboardCard } from './dashboard-card';
import { EmptyState } from './empty-state';

const config = {
    value: { label: 'Ingresos', color: 'var(--chart-1)' },
} satisfies ChartConfig;

/**
 * Evolución de ingresos: una sola serie en el tiempo → área + línea de 2px
 * en el vino de la marca, sin leyenda (una serie no la necesita).
 */
export function RevenueChart({
    slot,
    currency,
    periodLabel,
}: {
    slot: SeriesSlot;
    currency: string;
    periodLabel: string;
}) {
    const total = slot.points.reduce((sum, point) => sum + point.value, 0);
    const hasData = slot.available && total > 0;

    return (
        <DashboardCard
            title="Evolución de ingresos"
            description={periodLabel}
            action={
                hasData && (
                    <p className="text-right">
                        <span className="block text-lg font-semibold tabular-nums">
                            {formatCurrency(total, currency)}
                        </span>
                        <span className="text-[11px] text-muted-foreground">
                            total del período
                        </span>
                    </p>
                )
            }
        >
            {hasData ? (
                <>
                    <ChartContainer config={config} className="h-64 w-full">
                        <AreaChart
                            data={slot.points}
                            margin={{ left: 4, right: 8, top: 8 }}
                        >
                            <defs>
                                <linearGradient
                                    id="revenue-fill"
                                    x1="0"
                                    y1="0"
                                    x2="0"
                                    y2="1"
                                >
                                    <stop
                                        offset="0%"
                                        stopColor="var(--color-value)"
                                        stopOpacity={0.22}
                                    />
                                    <stop
                                        offset="100%"
                                        stopColor="var(--color-value)"
                                        stopOpacity={0.02}
                                    />
                                </linearGradient>
                            </defs>
                            <CartesianGrid
                                vertical={false}
                                strokeDasharray="3 3"
                            />
                            <XAxis
                                dataKey="label"
                                tickLine={false}
                                axisLine={false}
                                tickMargin={8}
                                minTickGap={24}
                            />
                            <YAxis
                                tickLine={false}
                                axisLine={false}
                                width={56}
                                tickFormatter={(value: number) =>
                                    formatCurrencyCompact(value, currency)
                                }
                            />
                            <ChartTooltip
                                cursor={{ strokeDasharray: '3 3' }}
                                content={
                                    <ChartTooltipContent
                                        formatter={(value) => (
                                            <span className="flex w-full justify-between gap-4">
                                                <span className="text-muted-foreground">
                                                    Ingresos
                                                </span>
                                                <span className="font-mono font-medium tabular-nums">
                                                    {formatCurrency(
                                                        Number(value),
                                                        currency,
                                                    )}
                                                </span>
                                            </span>
                                        )}
                                    />
                                }
                            />
                            <Area
                                dataKey="value"
                                type="monotone"
                                stroke="var(--color-value)"
                                strokeWidth={2}
                                fill="url(#revenue-fill)"
                                activeDot={{ r: 4, strokeWidth: 2 }}
                            />
                        </AreaChart>
                    </ChartContainer>
                    <ChartDataTable
                        caption={`Ingresos por intervalo, ${periodLabel}`}
                        columns={['Intervalo', 'Ingresos']}
                        rows={slot.points.map((point) => ({
                            label: point.label,
                            value: formatCurrency(point.value, currency),
                        }))}
                    />
                </>
            ) : (
                <EmptyState
                    available={slot.available}
                    module={slot.module}
                    className="h-64"
                />
            )}
        </DashboardCard>
    );
}
