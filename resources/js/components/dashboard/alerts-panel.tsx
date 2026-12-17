import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    Blocks,
    CircleCheck,
    CreditCard,
    Server,
    ShieldAlert,
    TriangleAlert,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { DashboardAlert } from '@/types';
import { DashboardCard } from './dashboard-card';

const ICONS: Record<DashboardAlert['key'], LucideIcon> = {
    expired_subscriptions: TriangleAlert,
    pending_payments: CreditCard,
    projects: Blocks,
    infrastructure: Server,
    security: ShieldAlert,
};

const SEVERITY_STYLES: Record<DashboardAlert['severity'], string> = {
    danger: 'border-primary/25 bg-accent/60 text-accent-foreground',
    warning:
        'border-amber-300/60 bg-amber-50 text-amber-900 dark:border-amber-500/25 dark:bg-amber-500/10 dark:text-amber-200',
};

/**
 * Alertas activas del período. Cada alerta llega solo si el rol puede verla
 * y si su módulo está integrado (p. ej. infraestructura, cuando exista).
 */
export function AlertsPanel({ alerts }: { alerts: DashboardAlert[] }) {
    return (
        <DashboardCard
            title="Alertas"
            description="Situaciones que requieren atención"
        >
            {alerts.length === 0 ? (
                <div className="flex items-center gap-3 rounded-lg border border-border bg-muted/40 px-4 py-3">
                    <CircleCheck className="size-5 shrink-0 text-success" />
                    <div>
                        <p className="text-sm font-medium">Todo en orden</p>
                        <p className="text-xs text-muted-foreground">
                            No hay alertas en este período.
                        </p>
                    </div>
                </div>
            ) : (
                <ul className="flex flex-col gap-3">
                    {alerts.map((alert) => {
                        const Icon = ICONS[alert.key];
                        const content = (
                            <>
                                <Icon className="mt-0.5 size-4 shrink-0" />
                                <div className="min-w-0">
                                    <p className="text-sm font-semibold">
                                        {alert.title}
                                    </p>
                                    {alert.description && (
                                        <p className="mt-0.5 text-xs opacity-80">
                                            {alert.description}
                                        </p>
                                    )}
                                </div>
                            </>
                        );
                        const className = cn(
                            'flex items-start gap-3 rounded-lg border px-4 py-3',
                            SEVERITY_STYLES[alert.severity],
                        );

                        return (
                            <li key={alert.key}>
                                {alert.href ? (
                                    <Link
                                        href={alert.href}
                                        className={cn(
                                            className,
                                            'hover:opacity-90',
                                        )}
                                    >
                                        {content}
                                    </Link>
                                ) : (
                                    <div className={className}>{content}</div>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}
        </DashboardCard>
    );
}
