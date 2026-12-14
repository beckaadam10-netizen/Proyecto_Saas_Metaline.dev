import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';
import { formatNumber } from '@/lib/format';
import type { SeriesSlot } from '@/types';
import { ChartDataTable } from './chart-data-table';
import { DashboardCard } from './dashboard-card';
import { EmptyState } from './empty-state';

const config = {
    value: { label: 'Nuevos clientes', color: 'var(--chart-1)' },
} satisfies ChartConfig;

/**
 * Nuevos clientes por intervalo: conteos discretos → barras de un solo tono
 * con extremos redondeados de 4px anclados a la base.
 */
export function NewClientsChart({
    slot,
    periodLabel,
}: {
    slot: SeriesSlot;
    periodLabel: string;
}) {
    const total = slot.points.reduce((sum, point) => sum + point.value, 0);
    const hasData = slot.available && total > 0;

    return (
        <DashboardCard
            title="Nuevos clientes"
            description={periodLabel}
            action={
                hasData && (
                    <p className="text-right">
                        <span className="block text-lg font-semibold tabular-nums">
                            {formatNumber(total)}
                        </span>
                        <span className="text-[11px] text-muted-foreground">
                            en el período
                        </span>
                    </p>
                )
            }
        >
            {hasData ? (
                <>
                    <ChartContainer config={config} className="h-64 w-full">
                        <BarChart
                            data={slot.points}
                            margin={{ left: 4, right: 8, top: 8 }}
                            barCategoryGap="20%"
                        >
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
                                width={32}
                                allowDecimals={false}
                            />
                            <ChartTooltip
                                cursor={{ fill: 'var(--muted)' }}
                                content={<ChartTooltipContent />}
                            />
                            <Bar
                                dataKey="value"
                                fill="var(--color-value)"
                                radius={[4, 4, 0, 0]}
                                maxBarSize={36}
                            />
                        </BarChart>
                    </ChartContainer>
                    <ChartDataTable
                        caption={`Nuevos clientes por intervalo, ${periodLabel}`}
                        columns={['Intervalo', 'Nuevos clientes']}
                        rows={slot.points.map((point) => ({
                            label: point.label,
                            value: formatNumber(point.value),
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
