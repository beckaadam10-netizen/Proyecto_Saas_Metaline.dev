import type { LucideIcon } from 'lucide-react';
import { CircleCheck, CircleX, Clock } from 'lucide-react';
import { formatCurrency, formatDate } from '@/lib/format';
import type { RecentPaymentRow, TableSlot } from '@/types';
import type { Column } from './dashboard-table';
import { DashboardTable } from './dashboard-table';

/** Estado del pago: icono + texto (nunca solo color). */
const STATUS: Record<
    RecentPaymentRow['status'],
    { label: string; icon: LucideIcon; className: string }
> = {
    pagado: { label: 'Pagado', icon: CircleCheck, className: 'text-success' },
    pendiente: {
        label: 'Pendiente',
        icon: Clock,
        className: 'text-muted-foreground',
    },
    fallido: {
        label: 'Fallido',
        icon: CircleX,
        className: 'text-destructive-foreground',
    },
};

export function RecentPaymentsTable({
    slot,
    currency,
}: {
    slot: TableSlot<RecentPaymentRow>;
    currency: string;
}) {
    const columns: Column<RecentPaymentRow>[] = [
        {
            header: 'Cliente',
            cell: (row) => <span className="font-medium">{row.client}</span>,
        },
        {
            header: 'Estado',
            cell: (row) => {
                const status = STATUS[row.status];
                const Icon = status.icon;

                return (
                    <span
                        className={`inline-flex items-center gap-1.5 text-xs ${status.className}`}
                    >
                        <Icon className="size-3.5" />
                        {status.label}
                    </span>
                );
            },
            hideOnMobile: true,
        },
        {
            header: 'Fecha',
            cell: (row) => (
                <time dateTime={row.paidAt} className="text-muted-foreground">
                    {formatDate(row.paidAt)}
                </time>
            ),
            hideOnMobile: true,
        },
        {
            header: 'Importe',
            cell: (row) => (
                <span className="font-medium">
                    {formatCurrency(row.amount, currency)}
                </span>
            ),
            align: 'right',
        },
    ];

    return (
        <DashboardTable
            title="Últimos pagos"
            description="Pagos registrados en el período"
            slot={slot}
            columns={columns}
            emptyMessage="Sin pagos en este período"
        />
    );
}
