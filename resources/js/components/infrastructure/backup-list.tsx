import { Link } from '@inertiajs/react';
import { HardDriveDownload } from 'lucide-react';
import type { ReactNode } from 'react';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { formatDateTime, formatMegabytes } from '@/lib/format';
import { show } from '@/routes/infrastructure/backups';
import type { Backup } from '@/types';
import { BackupBadge } from './backup-badge';

/** Respaldos de una instalación o de una base de datos. */
export function BackupList({
    items,
    action,
}: {
    items: Backup[];
    action?: ReactNode;
}) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={HardDriveDownload}
                title="Sin respaldos registrados"
                text="Aquí verás cada respaldo, si se completó y quién comprobó la copia."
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
                                className="font-medium hover:underline"
                            >
                                {item.name}
                            </Link>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {[
                                    item.code,
                                    item.typeLabel,
                                    item.targetName,
                                    formatDateTime(
                                        item.finishedAt ?? item.scheduledFor,
                                    ),
                                    item.sizeMb !== null &&
                                        formatMegabytes(item.sizeMb),
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                        </div>
                        <BackupBadge
                            status={item.status}
                            label={item.statusLabel}
                        />
                    </li>
                ))}
            </ul>
        </div>
    );
}
