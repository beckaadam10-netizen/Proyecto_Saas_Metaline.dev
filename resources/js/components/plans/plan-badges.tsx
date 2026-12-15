import type { LucideIcon } from 'lucide-react';
import {
    CircleCheck,
    CircleDashed,
    CircleSlash,
    Eye,
    EyeOff,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { PlanStatus } from '@/types';

const BASE =
    'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap';

const STATUS: Record<PlanStatus, { icon: LucideIcon; className: string }> = {
    borrador: {
        icon: CircleDashed,
        className: 'border-border bg-muted text-muted-foreground',
    },
    activo: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    inactivo: {
        icon: CircleSlash,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/** Estado del plan: icono + texto, nunca solo color. */
export function PlanStatusBadge({
    status,
    label,
}: {
    status: PlanStatus;
    label: string;
}) {
    const { icon: Icon, className } = STATUS[status];

    return (
        <span className={cn(BASE, className)}>
            <Icon className="size-3.5" />
            {label}
        </span>
    );
}

export function VisibilityBadge({ isPublic }: { isPublic: boolean }) {
    const Icon = isPublic ? Eye : EyeOff;

    return (
        <span
            className={cn(
                BASE,
                isPublic
                    ? 'border-transparent bg-accent text-accent-foreground'
                    : 'border-border text-muted-foreground',
            )}
        >
            <Icon className="size-3.5" />
            {isPublic ? 'Publicado' : 'Oculto'}
        </span>
    );
}
