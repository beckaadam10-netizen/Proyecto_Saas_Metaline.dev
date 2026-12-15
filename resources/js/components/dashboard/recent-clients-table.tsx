import { Link } from '@inertiajs/react';
import type { RecentClientRow, TableSlot } from '@/types';
import type { Column } from './dashboard-table';
import { DashboardTable } from './dashboard-table';

const columns: Column<RecentClientRow>[] = [
    {
        header: 'Cliente',
        cell: (row) =>
            row.href ? (
                <Link href={row.href} className="font-medium hover:underline">
                    {row.name}
                </Link>
            ) : (
                <span className="font-medium">{row.name}</span>
            ),
    },
    {
        header: 'Contacto',
        cell: (row) => (
            <span className="text-muted-foreground">{row.contact ?? '—'}</span>
        ),
        hideOnMobile: true,
    },
    {
        header: 'Alta',
        cell: (row) => (
            <time dateTime={row.createdAt} className="text-muted-foreground">
                {row.createdAgo}
            </time>
        ),
        align: 'right',
    },
];

export function RecentClientsTable({
    slot,
}: {
    slot: TableSlot<RecentClientRow>;
}) {
    return (
        <DashboardTable
            title="Clientes recientes"
            description="Últimas altas del período"
            slot={slot}
            columns={columns}
            emptyMessage="Sin clientes nuevos en este período"
        />
    );
}
