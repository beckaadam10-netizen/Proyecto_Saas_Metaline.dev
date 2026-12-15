import type { LucideIcon } from 'lucide-react';
import { Archive, CircleCheck, CircleDashed, Wrench } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { ProductAvailability, ProductStatus } from '@/types';

const BASE =
    'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap';

const STATUS: Record<ProductStatus, { icon: LucideIcon; className: string }> = {
    borrador: {
        icon: CircleDashed,
        className: 'border-border bg-muted text-muted-foreground',
    },
    activo: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    mantenimiento: {
        icon: Wrench,
        className:
            'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
    },
    retirado: {
        icon: Archive,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/** Estado del producto: icono + texto, nunca solo color. */
export function ProductStatusBadge({
    status,
    label,
}: {
    status: ProductStatus;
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

/** Disponibilidad comercial. Se distingue del estado por no llevar icono. */
export function AvailabilityBadge({
    availability,
    label,
}: {
    availability: ProductAvailability;
    label: string;
}) {
    return (
        <span
            className={cn(
                BASE,
                availability === 'disponible'
                    ? 'border-transparent bg-accent text-accent-foreground'
                    : 'border-border text-muted-foreground',
            )}
        >
            {label}
        </span>
    );
}

/** Etiqueta breve para módulos, versiones y dominios. */
export function Tag({
    tone = 'muted',
    children,
}: {
    tone?: 'muted' | 'accent';
    children: React.ReactNode;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium whitespace-nowrap',
                tone === 'accent'
                    ? 'bg-accent text-accent-foreground'
                    : 'bg-muted text-muted-foreground',
            )}
        >
            {children}
        </span>
    );
}
