import { Link } from '@inertiajs/react';
import { DashboardCard } from '@/components/dashboard/dashboard-card';
import type { ShareRow } from '@/types';

/**
 * Reparto de un total en barras horizontales de un solo tono: comparan
 * magnitudes, no identidades. Cada barra lleva su nombre y valor
 * visibles, así que no hace falta leyenda.
 */
export function ShareBars({
    title,
    description,
    rows,
    format,
    showTotal = true,
    empty,
}: {
    title: string;
    description: string;
    rows: ShareRow[];
    format: (value: number) => string;
    /** false si sumar las filas no significa nada. */
    showTotal?: boolean;
    empty: string;
}) {
    const max = Math.max(...rows.map((row) => Math.abs(row.value)), 0);
    const total = rows.reduce((sum, row) => sum + row.value, 0);

    return (
        <DashboardCard
            title={title}
            description={description}
            action={
                showTotal &&
                rows.length > 0 && (
                    <p className="text-right text-sm font-semibold tabular-nums">
                        {format(total)}
                    </p>
                )
            }
        >
            {rows.length === 0 ? (
                <p className="flex flex-1 items-center justify-center py-10 text-center text-sm text-muted-foreground">
                    {empty}
                </p>
            ) : (
                <ul className="flex flex-col gap-4" aria-label={title}>
                    {rows.map((row) => {
                        const share =
                            max > 0 ? (Math.abs(row.value) / max) * 100 : 0;

                        return (
                            <li key={row.key} className="space-y-1.5">
                                <div className="flex items-baseline justify-between gap-3 text-sm">
                                    {row.href ? (
                                        <Link
                                            href={row.href}
                                            className="min-w-0 truncate hover:underline"
                                        >
                                            {row.label}
                                        </Link>
                                    ) : (
                                        <span className="min-w-0 truncate">
                                            {row.label}
                                        </span>
                                    )}
                                    <span className="shrink-0 font-medium tabular-nums">
                                        {format(row.value)}
                                    </span>
                                </div>
                                <div className="h-2 overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full rounded-full bg-chart-1"
                                        style={{
                                            width: `${row.value === 0 ? 0 : Math.max(share, 1.5)}%`,
                                        }}
                                    />
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
        </DashboardCard>
    );
}
