import { Info } from 'lucide-react';
import type { ReactNode } from 'react';

/** Aviso en una ficha: qué significa el estado y qué se puede hacer. */
export function Notice({
    icon: Icon = Info,
    children,
}: {
    icon?: typeof Info;
    children: ReactNode;
}) {
    return (
        <div
            role="status"
            className="flex items-start gap-2.5 rounded-xl border border-border bg-card px-5 py-3.5 text-sm"
        >
            <Icon className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
            <div className="min-w-0 flex-1">{children}</div>
        </div>
    );
}
