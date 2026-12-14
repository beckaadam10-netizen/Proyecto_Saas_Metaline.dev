import type { LucideIcon } from 'lucide-react';
import { Inbox, PackageOpen } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * Estado vacío de una pieza del dashboard.
 *
 * - available = false → el módulo que la alimenta aún no existe.
 * - available = true  → el módulo existe, pero no hay datos en el período.
 */
export function EmptyState({
    available,
    module,
    message,
    className,
}: {
    available: boolean;
    module: string;
    message?: string;
    className?: string;
}) {
    const Icon: LucideIcon = available ? Inbox : PackageOpen;

    return (
        <div
            className={cn(
                'flex flex-1 flex-col items-center justify-center gap-2 px-4 py-8 text-center',
                className,
            )}
        >
            <span className="flex size-9 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                <Icon className="size-4" />
            </span>
            <p className="text-sm font-medium">
                {available
                    ? (message ?? 'Sin datos en este período')
                    : 'Aún sin datos'}
            </p>
            <p className="max-w-[260px] text-xs leading-relaxed text-muted-foreground">
                {available
                    ? 'Prueba con un período más amplio.'
                    : `Se mostrará cuando se active el módulo ${module}.`}
            </p>
        </div>
    );
}
