import type { LucideIcon } from 'lucide-react';
import {
    CircleCheck,
    CircleDashed,
    CircleSlash,
    Clock,
    OctagonAlert,
    PauseCircle,
} from 'lucide-react';
import { formatNumber } from '@/lib/format';
import type { DistributionSlot, SubscriptionStatus } from '@/types';
import { DashboardCard } from './dashboard-card';
import { EmptyState } from './empty-state';

/**
 * Paleta de ESTADO (validada: CVD ΔE 8.9, visión normal ΔE 26.4).
 * Cada estado lleva icono + etiqueta + valor visibles: el color nunca
 * comunica el estado por sí solo.
 */
const STATUS: Record<SubscriptionStatus, { color: string; icon: LucideIcon }> =
    {
        pendiente: { color: 'bg-status-neutral', icon: CircleDashed },
        activa: { color: 'bg-status-good', icon: CircleCheck },
        gracia: { color: 'bg-status-warning', icon: Clock },
        vencida: { color: 'bg-status-critical', icon: OctagonAlert },
        suspendida: { color: 'bg-status-neutral', icon: PauseCircle },
        cancelada: { color: 'bg-status-neutral', icon: CircleSlash },
    };

/**
 * Distribución de suscripciones por estado: barras horizontales
 * proporcionales (más legibles que una dona para comparar partes).
 */
export function SubscriptionChart({ slot }: { slot: DistributionSlot }) {
    const total = slot.segments.reduce(
        (sum, segment) => sum + segment.value,
        0,
    );
    const hasData = slot.available && total > 0;

    return (
        <DashboardCard
            title="Suscripciones por estado"
            description={
                hasData
                    ? `${formatNumber(total)} suscripciones en total`
                    : 'Distribución actual'
            }
        >
            {hasData ? (
                <ul
                    className="flex flex-col gap-4"
                    aria-label="Suscripciones por estado"
                >
                    {slot.segments.map((segment) => {
                        const status = STATUS[segment.key];
                        const Icon = status.icon;
                        const share = Math.round((segment.value / total) * 100);

                        return (
                            <li key={segment.key} className="space-y-1.5">
                                <div className="flex items-center justify-between gap-3 text-sm">
                                    <span className="inline-flex items-center gap-2">
                                        <Icon className="size-3.5 text-muted-foreground" />
                                        {segment.label}
                                    </span>
                                    <span className="tabular-nums">
                                        <span className="font-medium">
                                            {formatNumber(segment.value)}
                                        </span>
                                        <span className="ml-1.5 text-xs text-muted-foreground">
                                            {share}%
                                        </span>
                                    </span>
                                </div>
                                <div className="h-2 overflow-hidden rounded-full bg-muted">
                                    <div
                                        className={`h-full rounded-full ${status.color}`}
                                        style={{
                                            width: `${Math.max(share, 2)}%`,
                                        }}
                                    />
                                </div>
                            </li>
                        );
                    })}
                </ul>
            ) : (
                <EmptyState
                    available={slot.available}
                    module={slot.module}
                    className="h-56"
                />
            )}
        </DashboardCard>
    );
}
