import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { History, LayoutList, Pencil, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { TICKET_EVENTS } from '@/components/projects/history-events';
import { OperationBadge } from '@/components/projects/operation-badge';
import { PriorityLabel } from '@/components/projects/project-badges';
import { TicketDialog } from '@/components/projects/ticket-dialog';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { HistoryTab } from '@/components/records/history-tab';
import { OptionSelect } from '@/components/records/option-select';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatDateTime } from '@/lib/format';
import { show as showClient } from '@/routes/clients';
import { index as projects, show as showProject } from '@/routes/projects';
import { index, show, status } from '@/routes/projects/tickets';
import type {
    HistoryEntry,
    Option,
    SupportTicketDetail,
    TicketFormOptions,
} from '@/types';

type StatusOption = Option & { needsText: boolean; isOpen: boolean };

type Props = {
    ticket: SupportTicketDetail;
    history: HistoryEntry[];
    statuses: StatusOption[];
    /** null si el usuario no puede modificarlo. */
    form: TicketFormOptions | null;
};

const LINK = 'underline underline-offset-2 hover:text-foreground';

export default function TicketsShow({
    ticket,
    history,
    statuses,
    form,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Sistemas a la medida', href: projects() },
            { title: 'Soporte', href: index() },
            { title: ticket.code, href: show(ticket.id) },
        ],
    });

    return (
        <>
            <Head title={`${ticket.code} · ${ticket.title}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {ticket.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {ticket.title}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            <Link
                                href={showProject(ticket.project.id)}
                                className={LINK}
                            >
                                {ticket.project.name}
                            </Link>
                            {' · '}
                            <Link
                                href={showClient(ticket.client.id)}
                                className={LINK}
                            >
                                {ticket.client.name}
                            </Link>
                        </p>
                        <div className="mt-2 flex flex-wrap items-center gap-3">
                            <OperationBadge
                                status={ticket.status}
                                label={ticket.statusLabel}
                            />
                            <PriorityLabel
                                priority={ticket.priority}
                                label={`Prioridad ${ticket.priorityLabel.toLowerCase()}`}
                            />
                        </div>
                    </div>
                    {form && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            <StatusAction
                                key={ticket.status}
                                ticket={ticket}
                                statuses={statuses}
                            />
                            <TicketDialog
                                options={form}
                                ticket={ticket}
                                trigger={
                                    <Button variant="outline">
                                        <Pencil />
                                        Editar
                                    </Button>
                                }
                            />
                        </div>
                    )}
                </header>

                {ticket.solution && (
                    <section
                        aria-labelledby="solution"
                        className="rounded-xl border border-success/30 bg-success/5 px-5 py-4 text-sm"
                    >
                        <h2 id="solution" className="font-semibold">
                            Solución
                            {ticket.resolvedOn &&
                                `, ${formatDate(ticket.resolvedOn)}`}
                        </h2>
                        <p className="mt-1.5 whitespace-pre-line">
                            {ticket.solution}
                        </p>
                    </section>
                )}

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-3"
                >
                    <KeyFact
                        label="Responsable"
                        value={ticket.responsible ?? 'Sin asignar'}
                    />
                    <KeyFact label="Categoría" value={ticket.categoryLabel} />
                    <KeyFact
                        label="Reportado"
                        value={formatDate(ticket.reportedOn)}
                    />
                </section>

                <DetailTabs
                    label="Secciones del ticket"
                    tabs={[
                        {
                            key: 'detalle',
                            label: 'Detalle',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        [
                                            'Descripción',
                                            ticket.description && (
                                                <span className="whitespace-pre-line">
                                                    {ticket.description}
                                                </span>
                                            ),
                                        ],
                                        [
                                            'Registrado por',
                                            ticket.createdBy &&
                                                `${ticket.createdBy}${ticket.createdAt ? `, ${formatDateTime(ticket.createdAt)}` : ''}`,
                                        ],
                                    ]}
                                />
                            ),
                        },
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={TICKET_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio del ticket."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

/** Terminarlo pide la solución; reabrirlo, el motivo. */
function StatusAction({
    ticket,
    statuses,
}: {
    ticket: SupportTicketDetail;
    statuses: StatusOption[];
}) {
    const [target, setTarget] = useState('');
    const selected = statuses.find((item) => item.value === target);

    return (
        <ConfirmAction
            trigger={
                <Button>
                    <RefreshCw />
                    Cambiar estado
                </Button>
            }
            title="Cambiar estado del ticket"
            description={`Estado actual: ${ticket.statusLabel}.`}
            confirmLabel="Cambiar estado"
            form={status.form(ticket.id)}
        >
            {(errors) => (
                <div className="space-y-4">
                    <FormField
                        id="status"
                        label="Nuevo estado"
                        required
                        error={errors.status}
                    >
                        <OptionSelect
                            name="status"
                            items={statuses}
                            value={target}
                            onValueChange={setTarget}
                            placeholder="Selecciona un estado"
                        />
                    </FormField>
                    {selected?.needsText && (
                        <FormField
                            id="text"
                            label={
                                selected.isOpen
                                    ? 'Por qué se reabre'
                                    : 'Solución aplicada'
                            }
                            required
                            error={errors.text}
                            hint={
                                selected.isOpen
                                    ? undefined
                                    : 'O el motivo, si se cierra sin resolver.'
                            }
                        >
                            <Textarea
                                id="text"
                                name="text"
                                rows={4}
                                maxLength={3000}
                                required
                            />
                        </FormField>
                    )}
                </div>
            )}
        </ConfirmAction>
    );
}
