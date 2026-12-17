import { Link } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import type { ReactNode } from 'react';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { formatCurrency, formatDate } from '@/lib/format';
import { show } from '@/routes/projects/quotations';
import type { QuotationItem } from '@/types';
import { QuotationBadge } from './quotation-badge';

/** Cotizaciones de un proyecto, o revisiones de una cotización. */
export function QuotationList({
    items,
    currentId,
    action,
}: {
    items: QuotationItem[];
    /** La que se está viendo: no lleva enlace. */
    currentId?: number;
    action?: ReactNode;
}) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={FileText}
                title="Sin cotizaciones"
                text="Prepara una propuesta con módulos y precios. Al aprobarse, fija el presupuesto del proyecto."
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
                            {item.id === currentId ? (
                                <span className="font-medium">
                                    {item.reference} (esta)
                                </span>
                            ) : (
                                <Link
                                    href={show(item.id)}
                                    className="font-medium hover:underline"
                                >
                                    {item.reference}
                                </Link>
                            )}
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {item.projectName}
                                {item.issuedOn &&
                                    ` · enviada el ${formatDate(item.issuedOn)}`}
                            </p>
                        </div>
                        <div className="flex items-center gap-4">
                            <QuotationBadge
                                status={item.status}
                                label={item.statusLabel}
                            />
                            <span className="font-medium tabular-nums">
                                {formatCurrency(item.total, item.currency)}
                            </span>
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}
