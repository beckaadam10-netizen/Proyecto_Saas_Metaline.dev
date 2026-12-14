import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import type { TableSlot } from '@/types';
import { DashboardCard } from './dashboard-card';
import { EmptyState } from './empty-state';

export type Column<Row> = {
    header: string;
    cell: (row: Row) => ReactNode;
    align?: 'left' | 'right';
    /** Oculta la columna en pantallas pequeñas. */
    hideOnMobile?: boolean;
};

/**
 * Tabla limpia para las secciones del dashboard, con estado vacío.
 */
export function DashboardTable<Row extends { id: number }>({
    title,
    description,
    slot,
    columns,
    emptyMessage,
}: {
    title: string;
    description?: string;
    slot: TableSlot<Row>;
    columns: Column<Row>[];
    emptyMessage?: string;
}) {
    return (
        <DashboardCard
            title={title}
            description={description}
            contentClassName="p-0"
        >
            {slot.rows.length > 0 ? (
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                {columns.map((column) => (
                                    <th
                                        key={column.header}
                                        scope="col"
                                        className={cn(
                                            'px-5 py-2.5 font-medium',
                                            column.align === 'right' &&
                                                'text-right',
                                            column.hideOnMobile &&
                                                'hidden sm:table-cell',
                                        )}
                                    >
                                        {column.header}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {slot.rows.map((row) => (
                                <tr key={row.id} className="hover:bg-muted/40">
                                    {columns.map((column) => (
                                        <td
                                            key={column.header}
                                            className={cn(
                                                'px-5 py-3 whitespace-nowrap',
                                                column.align === 'right' &&
                                                    'text-right tabular-nums',
                                                column.hideOnMobile &&
                                                    'hidden sm:table-cell',
                                            )}
                                        >
                                            {column.cell(row)}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : (
                <EmptyState
                    available={slot.available}
                    module={slot.module}
                    message={emptyMessage}
                />
            )}
        </DashboardCard>
    );
}
