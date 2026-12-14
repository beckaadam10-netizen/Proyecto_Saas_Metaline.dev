import { CircleAlert, Info, ShieldAlert } from 'lucide-react';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ActivityRow, TableSlot } from '@/types';
import { DashboardCard } from './dashboard-card';
import { EmptyState } from './empty-state';

const SEVERITY = {
    info: { icon: Info, className: 'bg-muted text-muted-foreground' },
    warning: {
        icon: CircleAlert,
        className:
            'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
    },
    danger: {
        icon: ShieldAlert,
        className: 'bg-accent text-accent-foreground',
    },
} as const;

/**
 * Actividad reciente (bitácora de seguridad del Paso 2). Quien tiene
 * "seguridad.ver" ve todas las cuentas; el resto, solo la suya.
 */
export function RecentActivity({
    slot,
    global,
}: {
    slot: TableSlot<ActivityRow>;
    global: boolean;
}) {
    return (
        <DashboardCard
            title="Actividad reciente"
            description={
                global
                    ? 'Accesos y seguridad de todas las cuentas'
                    : 'Actividad de tu cuenta'
            }
            contentClassName="p-0"
        >
            {slot.rows.length > 0 ? (
                <ul className="divide-y divide-border">
                    {slot.rows.map((row) => {
                        const { icon: Icon, className } =
                            SEVERITY[row.severity];

                        return (
                            <li
                                key={row.id}
                                className="flex items-start gap-3 px-5 py-3"
                            >
                                <span
                                    className={cn(
                                        'mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md',
                                        className,
                                    )}
                                >
                                    <Icon className="size-3.5" />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="text-sm font-medium">
                                        {row.label}
                                    </p>
                                    <p className="mt-0.5 truncate text-xs text-muted-foreground">
                                        {[
                                            global ? row.actor : null,
                                            row.device,
                                            row.ip,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                </div>
                                <time
                                    dateTime={row.at}
                                    title={formatDateTime(row.at)}
                                    className="shrink-0 text-xs text-muted-foreground"
                                >
                                    {row.ago}
                                </time>
                            </li>
                        );
                    })}
                </ul>
            ) : (
                <EmptyState
                    available={slot.available}
                    module={slot.module}
                    message="Sin actividad en este período"
                />
            )}
        </DashboardCard>
    );
}
