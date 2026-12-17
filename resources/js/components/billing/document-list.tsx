import { Link } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import type { ReactNode } from 'react';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate } from '@/lib/format';
import { file, show } from '@/routes/billing/documents';
import type { BillingDocumentItem } from '@/types';
import { DocumentBadge } from './billing-badges';

/** Documentos de una cuenta, un pago o un cliente. */
export function DocumentList({
    items,
    emptyText,
    actions,
}: {
    items: BillingDocumentItem[];
    emptyText: string;
    actions?: ReactNode;
}) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={FileText}
                title="Sin documentos"
                text={emptyText}
                action={
                    actions && (
                        <div className="flex flex-wrap justify-center gap-2">
                            {actions}
                        </div>
                    )
                }
            />
        );
    }

    return (
        <div className="space-y-4">
            {actions && (
                <div className="flex flex-wrap justify-end gap-2">
                    {actions}
                </div>
            )}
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
                                {item.typeLabel}{' '}
                                {item.fiscalNumber
                                    ? `N.º ${item.fiscalNumber}`
                                    : item.code}
                            </Link>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {formatDate(item.issuedOn)} · {item.concept}
                            </p>
                        </div>
                        <div className="flex items-center gap-3">
                            <DocumentBadge
                                status={item.status}
                                label={item.statusLabel}
                            />
                            <span className="font-medium tabular-nums">
                                {formatCurrency(item.total, item.currency)}
                            </span>
                            {item.hasFile && (
                                <Button variant="outline" size="sm" asChild>
                                    <a
                                        href={file.url(item.id)}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        aria-label={`Ver PDF de ${item.code}`}
                                    >
                                        PDF
                                    </a>
                                </Button>
                            )}
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}
