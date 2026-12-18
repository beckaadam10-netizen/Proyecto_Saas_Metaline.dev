import { Link } from '@inertiajs/react';
import { Globe } from 'lucide-react';
import type { ReactNode } from 'react';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { show } from '@/routes/infrastructure/domains';
import type { Domain } from '@/types';
import { DomainBadge, expiryText } from './domain-badges';

/** Dominios de una instalación, o subdominios de un dominio. */
export function DomainList({
    items,
    emptyTitle,
    emptyText,
    action,
}: {
    items: Domain[];
    emptyTitle: string;
    emptyText: string;
    action?: ReactNode;
}) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Globe}
                title={emptyTitle}
                text={emptyText}
                action={action}
            />
        );
    }

    return (
        <div className="space-y-4">
            {action && <div className="flex justify-end">{action}</div>}
            <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                {items.map((item) => {
                    const expiry = expiryText(item.expiryState, item.daysLeft);
                    const ssl = expiryText(item.sslState, item.sslDaysLeft);

                    return (
                        <li
                            key={item.id}
                            className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm"
                        >
                            <div className="min-w-0">
                                <Link
                                    href={show(item.id)}
                                    className="font-medium break-all hover:underline"
                                >
                                    {item.name}
                                </Link>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    {[
                                        item.kindLabel,
                                        item.client?.name,
                                        item.installation?.code,
                                        expiry &&
                                            `Dominio: ${expiry.toLowerCase()}`,
                                        ssl && `SSL: ${ssl.toLowerCase()}`,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </p>
                            </div>
                            <DomainBadge
                                status={item.status}
                                label={item.statusLabel}
                            />
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
