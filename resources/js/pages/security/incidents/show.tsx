import { Head, setLayoutProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    ClipboardCheck,
    History,
    LayoutList,
    MessageSquareText,
    Pencil,
    RefreshCw,
    ShieldCheck,
    UserRound,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { IncidentBadge } from '@/components/security/incident-badge';
import { IncidentDialog } from '@/components/security/incident-dialog';
import { LevelBadge } from '@/components/security/level-badge';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime } from '@/lib/format';
import { follow, index, show, status } from '@/routes/security/incidents';
import type {
    IncidentDetail,
    IncidentFormOptions,
    IncidentStatus,
    IncidentUpdate,
    Option,
} from '@/types';

type Props = {
    incident: IncidentDetail;
    nextStatuses: Option<IncidentStatus>[];
    /** null si está cerrado o el usuario no puede gestionarlo. */
    form: IncidentFormOptions | null;
};

const KINDS: Record<
    IncidentUpdate['kind'],
    { label: string; icon: LucideIcon }
> = {
    observacion: { label: 'Observación', icon: MessageSquareText },
    accion: { label: 'Acción correctiva', icon: ClipboardCheck },
    estado: { label: 'Estado', icon: RefreshCw },
    responsable: { label: 'Responsable', icon: UserRound },
    datos: { label: 'Datos', icon: Pencil },
};

export default function IncidentsShow({ incident, nextStatuses, form }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Incidentes de seguridad', href: index() },
            { title: incident.code, href: show(incident.id) },
        ],
    });

    return (
        <>
            <Head title={`${incident.code} · ${incident.title}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {incident.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                            {incident.title}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {incident.typeLabel}
                        </p>
                        <div className="mt-2 flex flex-wrap gap-2">
                            <IncidentBadge
                                status={incident.status}
                                label={incident.statusLabel}
                            />
                            <LevelBadge
                                level={incident.level}
                                label={incident.levelLabel}
                            />
                        </div>
                    </div>
                    {form && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            <FollowAction incident={incident} kind="accion" />
                            <FollowAction
                                incident={incident}
                                kind="observacion"
                            />
                            <StatusAction
                                key={incident.status}
                                incident={incident}
                                statuses={nextStatuses}
                            />
                            <IncidentDialog
                                options={form}
                                incident={incident}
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

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Detectado"
                        value={formatDateTime(incident.detectedAt)}
                    />
                    <KeyFact label="Responsable" value={incident.assignee} />
                    <KeyFact
                        label="Resuelto"
                        value={
                            incident.resolvedAt &&
                            formatDateTime(incident.resolvedAt)
                        }
                    />
                    <KeyFact
                        label="Cerrado"
                        value={
                            incident.closedAt &&
                            formatDateTime(incident.closedAt)
                        }
                    />
                </section>

                <DetailTabs
                    label="Secciones del incidente"
                    tabs={[
                        {
                            key: 'seguimiento',
                            label: 'Seguimiento',
                            icon: History,
                            count: incident.updates.length,
                            content: <UpdatesTab items={incident.updates} />,
                        },
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        [
                                            'Qué pasó',
                                            <span
                                                key="descripcion"
                                                className="whitespace-pre-line"
                                            >
                                                {incident.description}
                                            </span>,
                                        ],
                                        [
                                            'Registrado por',
                                            incident.createdBy &&
                                                `${incident.createdBy}${incident.createdAt ? `, ${formatDateTime(incident.createdAt)}` : ''}`,
                                        ],
                                    ]}
                                />
                            ),
                        },
                        {
                            key: 'eventos',
                            label: 'Eventos',
                            icon: ShieldCheck,
                            count: incident.events.length,
                            content: <EventsTab incident={incident} />,
                        },
                    ]}
                />
            </div>
        </>
    );
}

function UpdatesTab({ items }: { items: IncidentUpdate[] }) {
    return (
        <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {items.map((item) => {
                const { label, icon: Icon } = KINDS[item.kind];

                return (
                    <li
                        key={item.id}
                        className="flex items-start gap-3 px-5 py-4 text-sm"
                    >
                        <span className="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground">
                            <Icon className="size-3.5" />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="font-medium">
                                {item.summary ?? label}
                            </p>
                            {item.body && (
                                <p className="mt-1 whitespace-pre-line">
                                    {item.body}
                                </p>
                            )}
                            <p className="mt-1 text-xs text-muted-foreground">
                                {item.user}, {formatDateTime(item.at)}
                            </p>
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}

function EventsTab({ incident }: { incident: IncidentDetail }) {
    if (incident.events.length === 0) {
        return (
            <TabEmptyState
                icon={ShieldCheck}
                title="Sin eventos vinculados"
                text="Al crear un incidente desde un evento de seguridad, el evento queda aquí."
            />
        );
    }

    return (
        <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {incident.events.map((item) => (
                <li
                    key={item.id}
                    className="flex flex-wrap items-start justify-between gap-3 px-5 py-4 text-sm"
                >
                    <div className="min-w-0">
                        <p className="font-medium">{item.label}</p>
                        <p className="mt-0.5 text-xs break-all text-muted-foreground">
                            {[
                                item.user ?? item.email,
                                item.ip,
                                item.device,
                                formatDateTime(item.at),
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                        {item.reason && <p className="mt-1">{item.reason}</p>}
                    </div>
                    <LevelBadge level={item.level} label={item.levelLabel} />
                </li>
            ))}
        </ul>
    );
}

function FollowAction({
    incident,
    kind,
}: {
    incident: IncidentDetail;
    kind: 'accion' | 'observacion';
}) {
    const action = kind === 'accion';

    return (
        <ConfirmAction
            trigger={
                <Button variant={action ? 'default' : 'outline'}>
                    {action ? <ClipboardCheck /> : <MessageSquareText />}
                    {action ? 'Registrar acción' : 'Agregar observación'}
                </Button>
            }
            title={
                action ? 'Registrar acción correctiva' : 'Agregar observación'
            }
            description={
                action
                    ? 'Qué se hizo para corregirlo o evitar que se repita. Hace falta al menos una para resolver el incidente.'
                    : 'Queda en el seguimiento y no se puede borrar.'
            }
            confirmLabel="Guardar"
            form={follow.form(incident.id)}
        >
            {(errors) => (
                <>
                    <input type="hidden" name="kind" value={kind} />
                    <FormField
                        id="body"
                        label={action ? 'Qué se hizo' : 'Observación'}
                        required
                        error={errors.body}
                        hint="Sin contraseñas ni claves."
                    >
                        <Textarea
                            id="body"
                            name="body"
                            rows={4}
                            maxLength={3000}
                            required
                        />
                    </FormField>
                </>
            )}
        </ConfirmAction>
    );
}

function StatusAction({
    incident,
    statuses,
}: {
    incident: IncidentDetail;
    statuses: Option<IncidentStatus>[];
}) {
    const [target, setTarget] = useState('');

    return (
        <ConfirmAction
            trigger={
                <Button variant="outline">
                    <RefreshCw />
                    Cambiar estado
                </Button>
            }
            title="Cambiar estado del incidente"
            description={
                target === 'cerrado'
                    ? 'Al cerrarlo ya no se podrá cambiar ni agregar nada. Su historial se conserva.'
                    : `Estado actual: ${incident.statusLabel}.`
            }
            confirmLabel="Cambiar estado"
            form={status.form(incident.id)}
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
                    <FormField
                        id="note"
                        label="Explicación"
                        required
                        error={errors.note}
                    >
                        <Textarea
                            id="note"
                            name="note"
                            rows={3}
                            maxLength={2000}
                            required
                        />
                    </FormField>
                </div>
            )}
        </ConfirmAction>
    );
}
