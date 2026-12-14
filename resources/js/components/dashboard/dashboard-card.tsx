import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * Contenedor de las secciones del dashboard: título, descripción,
 * acción opcional y contenido.
 */
export function DashboardCard({
    title,
    description,
    action,
    children,
    className,
    contentClassName,
}: {
    title: string;
    description?: string;
    action?: ReactNode;
    children: ReactNode;
    className?: string;
    contentClassName?: string;
}) {
    return (
        <section
            className={cn(
                'flex min-w-0 flex-col rounded-xl border border-border bg-card text-card-foreground',
                className,
            )}
        >
            <header className="flex items-start justify-between gap-4 border-b border-border px-5 py-4">
                <div className="min-w-0">
                    <h2 className="text-sm font-semibold tracking-tight">
                        {title}
                    </h2>
                    {description && (
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {action}
            </header>
            <div className={cn('flex flex-1 flex-col p-5', contentClassName)}>
                {children}
            </div>
        </section>
    );
}
