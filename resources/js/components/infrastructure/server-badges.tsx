import type { LucideIcon } from 'lucide-react';
import {
    Archive,
    CircleCheck,
    CircleSlash,
    PauseCircle,
    Wrench,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { ServerIncident, ServerStatus } from '@/types';

const TONES: Record<ServerStatus, { icon: LucideIcon; className: string }> = {
    activo: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    mantenimiento: {
        icon: Wrench,
        className:
            'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
    },
    suspendido: {
        icon: PauseCircle,
        className:
            'border-destructive/30 bg-destructive/10 text-destructive-foreground',
    },
    inactivo: {
        icon: CircleSlash,
        className: 'border-border bg-muted text-muted-foreground',
    },
    retirado: {
        icon: Archive,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/** Estado registrado de un servidor: icono y texto, nunca solo color. */
export function ServerBadge({
    status,
    label,
}: {
    status: ServerStatus;
    label: string;
}) {
    const { icon: Icon, className } = TONES[status];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
                className,
            )}
        >
            <Icon className="size-3.5" />
            {label}
        </span>
    );
}

const SEVERITY: Record<ServerIncident['severity'], string> = {
    baja: 'text-muted-foreground',
    media: 'text-foreground',
    alta: 'text-amber-700 dark:text-amber-300',
    critica: 'text-destructive-foreground',
};

/** Severidad de una incidencia, siempre con su texto. */
export function SeverityLabel({
    severity,
    label,
}: {
    severity: ServerIncident['severity'];
    label: string;
}) {
    return (
        <span className={cn('text-xs font-medium', SEVERITY[severity])}>
            {label}
        </span>
    );
}

/** "4 núcleos · 8 GB RAM · 160 GB NVMe"; lo que falte no se muestra. */
export function resourcesText(server: {
    cpuCores: number | null;
    ramGb: number | null;
    storageGb: number | null;
    storageTypeLabel: string | null;
}): string | null {
    const parts = [
        server.cpuCores &&
            `${server.cpuCores} ${server.cpuCores === 1 ? 'núcleo' : 'núcleos'}`,
        server.ramGb && `${server.ramGb.toLocaleString('es-BO')} GB RAM`,
        server.storageGb &&
            `${server.storageGb.toLocaleString('es-BO')} GB${server.storageTypeLabel ? ` ${server.storageTypeLabel}` : ''}`,
    ].filter(Boolean);

    return parts.length > 0 ? parts.join(' · ') : null;
}
