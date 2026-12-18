import { Link } from '@inertiajs/react';
import { Database as DatabaseIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { formatMegabytes } from '@/lib/format';
import { show } from '@/routes/infrastructure/databases';
import type { Database } from '@/types';
import { DatabaseBadge } from './database-badge';

/** Bases de datos de una instalación. */
export function DatabaseList({
    items,
    action,
}: {
    items: Database[];
    action?: ReactNode;
}) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={DatabaseIcon}
                title="Sin bases de datos registradas"
                text="Registra la base de datos de esta instalación para llevar su motor, su versión y su tamaño."
                action={action}
            />
        );
    }

    return (
        <div className="space-y-4">
            {action && <div className="flex justify-end">{action}</div>}
            <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                {items.map((item) => (
                    <li
                        key={item.id}
                        className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm"
                    >
                        <div className="min-w-0">
                            <Link
                                href={show(item.id)}
                                className="font-mono font-medium break-all hover:underline"
                            >
                                {item.name}
                            </Link>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {[
                                    [item.engineLabel, item.version]
                                        .filter(Boolean)
                                        .join(' '),
                                    item.server?.name,
                                    item.sizeMb !== null &&
                                        formatMegabytes(item.sizeMb),
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                        </div>
                        <DatabaseBadge
                            status={item.status}
                            label={item.statusLabel}
                        />
                    </li>
                ))}
            </ul>
        </div>
    );
}
