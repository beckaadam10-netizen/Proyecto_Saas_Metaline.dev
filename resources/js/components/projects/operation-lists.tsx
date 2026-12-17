import { Link } from '@inertiajs/react';
import { LifeBuoy, Plus, Wrench } from 'lucide-react';
import type { ReactNode } from 'react';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { daysText } from '@/components/subscriptions/subscription-badge';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate } from '@/lib/format';
import { show as showContract } from '@/routes/projects/maintenance';
import { show as showTicket } from '@/routes/projects/tickets';
import type {
    MaintenanceContract,
    MaintenanceFormOptions,
    SupportTicket,
    TicketFormOptions,
} from '@/types';
import { NewContractDialog } from './contract-dialogs';
import { OperationBadge } from './operation-badge';
import { PriorityLabel } from './project-badges';
import { TicketDialog } from './ticket-dialog';

/** "termina en 5 días"; nada si falta mucho o ya no importa. */
export function contractNote(contract: MaintenanceContract): string | null {
    return contract.endsSoon || contract.status === 'vencido'
        ? `${contract.status === 'vencido' ? 'terminó' : 'termina'} ${daysText(contract.daysLeft)}`
        : null;
}

/** Contratos de mantenimiento de un proyecto. */
export function ContractsTab({
    projectId,
    items,
    form,
}: {
    projectId: number;
    items: MaintenanceContract[];
    /** null si el usuario no puede registrar contratos. */
    form: MaintenanceFormOptions | null;
}) {
    const addButton = form && (
        <NewContractDialog
            options={form}
            projectId={projectId}
            trigger={
                <Button size="sm">
                    <Plus />
                    Nuevo contrato
                </Button>
            }
        />
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Wrench}
                title="Sin mantenimiento contratado"
                text="Registra el servicio posterior a la entrega, con sus cuotas y renovaciones."
                action={addButton}
            />
        );
    }

    return (
        <List action={addButton}>
            {items.map((item) => (
                <Row
                    key={item.id}
                    title={
                        <Link
                            href={showContract(item.id)}
                            className="font-medium hover:underline"
                        >
                            {item.name}
                        </Link>
                    }
                    note={
                        <>
                            <span className="font-mono">{item.code}</span>
                            {` · ${formatDate(item.startsOn)} – ${formatDate(item.endsOn)}`}
                            {contractNote(item) && ` · ${contractNote(item)}`}
                        </>
                    }
                >
                    <OperationBadge
                        status={item.status}
                        label={item.statusLabel}
                    />
                    {item.price !== null && item.currency && (
                        <span className="text-right tabular-nums">
                            <span className="block font-medium">
                                {formatCurrency(item.price, item.currency)}
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                {item.periodLabel}
                            </span>
                        </span>
                    )}
                </Row>
            ))}
        </List>
    );
}

/** Tickets de soporte de un proyecto. */
export function TicketsTab({
    projectId,
    items,
    form,
}: {
    projectId: number;
    items: SupportTicket[];
    /** null si el usuario no puede registrar tickets. */
    form: TicketFormOptions | null;
}) {
    const addButton = form && (
        <TicketDialog
            options={form}
            projectId={projectId}
            trigger={
                <Button size="sm">
                    <Plus />
                    Nuevo ticket
                </Button>
            }
        />
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={LifeBuoy}
                title="Sin tickets"
                text="Aquí aparecerán los errores, consultas y pedidos del cliente sobre este sistema."
                action={addButton}
            />
        );
    }

    return (
        <List action={addButton}>
            {items.map((item) => (
                <Row
                    key={item.id}
                    title={
                        <Link
                            href={showTicket(item.id)}
                            className="font-medium hover:underline"
                        >
                            {item.title}
                        </Link>
                    }
                    note={
                        <>
                            <span className="font-mono">{item.code}</span>
                            {` · ${item.categoryLabel} · ${formatDate(item.reportedOn)} · ${item.responsible ?? 'Sin asignar'}`}
                        </>
                    }
                >
                    {item.isOpen && (
                        <PriorityLabel
                            priority={item.priority}
                            label={item.priorityLabel}
                        />
                    )}
                    <OperationBadge
                        status={item.status}
                        label={item.statusLabel}
                    />
                </Row>
            ))}
        </List>
    );
}

function List({
    action,
    children,
}: {
    action: ReactNode;
    children: ReactNode;
}) {
    return (
        <div className="space-y-4">
            {action && <div className="flex justify-end">{action}</div>}
            <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                {children}
            </ul>
        </div>
    );
}

function Row({
    title,
    note,
    children,
}: {
    title: ReactNode;
    note: ReactNode;
    children: ReactNode;
}) {
    return (
        <li className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm">
            <div className="min-w-0">
                {title}
                <p className="mt-0.5 text-xs text-muted-foreground">{note}</p>
            </div>
            <div className="flex items-center gap-4">{children}</div>
        </li>
    );
}
