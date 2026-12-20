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
import { formatNumber } from '@/lib/format';

const eventsConfig = {
    value: { label: 'Eventos', color: 'var(--chart-1)' },
} satisfies ChartConfig;

/** Par validado (app.css): azul para lo que entró, vino para lo rechazado. */
const accessConfig = {
    accepted: { label: 'Entraron', color: 'var(--series-pending)' },
    rejected: { label: 'Rechazados', color: 'var(--series-collected)' },
} satisfies ChartConfig;

function Axes() {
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
                width={32}
                allowDecimals={false}
            />
        </>
    );
}

function Empty() {
    return (
        <p className="flex h-64 items-center justify-center text-center text-sm text-muted-foreground">
            No hay eventos en este período.
        </p>
    );
}

/** Eventos de cada intervalo: una serie, sin leyenda. */
export function EventsChart({
    points,
    periodLabel,
}: {
    points: { label: string; value: number }[];
    periodLabel: string;
}) {
    return (
        <DashboardCard title="Eventos por período" description={periodLabel}>
            {points.some((point) => point.value > 0) ? (
                <>
                    <ChartContainer
                        config={eventsConfig}
                        className="h-64 w-full"
                    >
                        <BarChart
                            data={points}
                            margin={{ left: 4, right: 8, top: 8 }}
                        >
                            <Axes />
                            <ChartTooltip
                                cursor={{ fill: 'var(--muted)' }}
                                content={<ChartTooltipContent />}
                            />
                            <Bar
                                dataKey="value"
                                fill="var(--color-value)"
                                radius={[4, 4, 0, 0]}
                                maxBarSize={32}
                            />
                        </BarChart>
                    </ChartContainer>
                    <ChartDataTable
                        caption={`Eventos de seguridad, ${periodLabel}`}
                        columns={['Intervalo', 'Eventos']}
                        rows={points.map((point) => ({
                            label: point.label,
                            value: formatNumber(point.value),
                        }))}
                    />
                </>
            ) : (
                <Empty />
            )}
        </DashboardCard>
    );
}

/** Accesos que entraron frente a los rechazados. */
export function AccessChart({
    points,
    periodLabel,
}: {
    points: { label: string; accepted: number; rejected: number }[];
    periodLabel: string;
}) {
    return (
        <DashboardCard title="Intentos de acceso" description={periodLabel}>
            {points.some((point) => point.accepted + point.rejected > 0) ? (
                <>
                    <ChartContainer
                        config={accessConfig}
                        className="h-64 w-full"
                    >
                        <BarChart
                            data={points}
                            margin={{ left: 4, right: 8, top: 8 }}
                            barGap={2}
                        >
                            <Axes />
                            <ChartTooltip
                                cursor={{ fill: 'var(--muted)' }}
                                content={<ChartTooltipContent />}
                            />
                            <ChartLegend content={<ChartLegendContent />} />
                            <Bar
                                dataKey="accepted"
                                fill="var(--color-accepted)"
                                radius={[4, 4, 0, 0]}
                                maxBarSize={20}
                            />
                            <Bar
                                dataKey="rejected"
                                fill="var(--color-rejected)"
                                radius={[4, 4, 0, 0]}
                                maxBarSize={20}
                            />
                        </BarChart>
                    </ChartContainer>
                    <table className="sr-only">
                        <caption>Intentos de acceso, {periodLabel}</caption>
                        <thead>
                            <tr>
                                <th scope="col">Intervalo</th>
                                <th scope="col">Entraron</th>
                                <th scope="col">Rechazados</th>
                            </tr>
                        </thead>
                        <tbody>
                            {points.map((point) => (
                                <tr key={point.label}>
                                    <th scope="row">{point.label}</th>
                                    <td>{formatNumber(point.accepted)}</td>
                                    <td>{formatNumber(point.rejected)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </>
            ) : (
                <Empty />
            )}
        </DashboardCard>
    );
}
