import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import { ChartDataTable } from '@/components/dashboard/chart-data-table';
import { DashboardCard } from '@/components/dashboard/dashboard-card';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';
import { formatNumber } from '@/lib/format';

const TITLE = 'Instalaciones nuevas por mes';

const config = {
    value: { label: 'Instalaciones', color: 'var(--chart-1)' },
} satisfies ChartConfig;

/** Evolución de los últimos 12 meses: una serie, sin leyenda. */
export function InstallationsChart({
    points,
}: {
    points: { label: string; value: number }[];
}) {
    return (
        <DashboardCard
            title={TITLE}
            description="Últimos 12 meses, por fecha de instalación"
        >
            {points.some((point) => point.value > 0) ? (
                <>
                    <ChartContainer config={config} className="h-64 w-full">
                        <BarChart
                            data={points}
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
                                minTickGap={16}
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
                        caption={TITLE}
                        columns={['Mes', 'Instalaciones']}
                        rows={points.map((point) => ({
                            label: point.label,
                            value: formatNumber(point.value),
                        }))}
                    />
                </>
            ) : (
                <p className="flex h-64 items-center justify-center text-center text-sm text-muted-foreground">
                    No hay instalaciones nuevas en los últimos 12 meses.
                </p>
            )}
        </DashboardCard>
    );
}
