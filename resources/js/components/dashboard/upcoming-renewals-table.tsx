import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { formatDate } from '@/lib/format';
import type { TableSlot, UpcomingRenewalRow } from '@/types';
import type { Column } from './dashboard-table';
import { DashboardTable } from './dashboard-table';

const columns: Column<UpcomingRenewalRow>[] = [
    {
        header: 'Cliente',
        cell: (row) =>
            row.href ? (
                <Link href={row.href} className="font-medium hover:underline">
                    {row.client}
                </Link>
            ) : (
                <span className="font-medium">{row.client}</span>
            ),
    },
    {
        header: 'Producto',
        cell: (row) => (
            <span className="text-muted-foreground">{row.product}</span>
        ),
        hideOnMobile: true,
    },
    {
        header: 'Vence',
        cell: (row) => (
            <span className="inline-flex items-center justify-end gap-2">
                <time dateTime={row.endsAt} className="text-muted-foreground">
                    {formatDate(row.endsAt)}
                </time>
                <Badge
                    variant="outline"
                    className={
                        row.daysLeft <= 7
                            ? 'border-status-critical/40'
                            : undefined
                    }
                >
                    {row.daysLeft === 0 ? 'hoy' : `${row.daysLeft} d`}
                </Badge>
            </span>
        ),
        align: 'right',
    },
];

export function UpcomingRenewalsTable({
    slot,
}: {
    slot: TableSlot<UpcomingRenewalRow>;
}) {
    return (
        <DashboardTable
            title="Próximas a vencer"
            description="Suscripciones que vencen en los próximos 30 días"
            slot={slot}
            columns={columns}
            emptyMessage="Ninguna suscripción vence pronto"
        />
    );
}
