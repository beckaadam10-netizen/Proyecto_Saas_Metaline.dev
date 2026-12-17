import { Link } from '@inertiajs/react';
import { PaymentBadge } from '@/components/billing/billing-badges';
import { formatCurrency, formatDate } from '@/lib/format';
import type { RecentPaymentRow, TableSlot } from '@/types';
import type { Column } from './dashboard-table';
import { DashboardTable } from './dashboard-table';

const COLUMNS: Column<RecentPaymentRow>[] = [
    {
        header: 'Cliente',
        cell: (row) => (
            <Link href={row.href} className="group block whitespace-normal">
                <span className="block font-medium group-hover:underline">
                    {row.client}
                </span>
                <time
                    dateTime={row.paidAt}
                    className="block text-xs text-muted-foreground"
                >
                    {formatDate(row.paidAt)}
                </time>
            </Link>
        ),
    },
    {
        header: 'Estado',
        cell: (row) => (
            <PaymentBadge status={row.status} label={row.statusLabel} />
        ),
        hideOnMobile: true,
    },
    {
        header: 'Importe',
        cell: (row) => (
            <span className="font-medium">
                {formatCurrency(row.amount, row.currency)}
            </span>
        ),
        align: 'right',
    },
];

export function RecentPaymentsTable({
    slot,
}: {
    slot: TableSlot<RecentPaymentRow>;
}) {
    return (
        <DashboardTable
            title="Últimos pagos"
            description="Pagos registrados en el período"
            slot={slot}
            columns={COLUMNS}
            emptyMessage="Sin pagos en este período"
        />
    );
}
