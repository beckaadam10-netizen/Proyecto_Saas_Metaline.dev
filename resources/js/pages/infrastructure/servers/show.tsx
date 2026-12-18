import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Boxes,
    History,
    LayoutList,
    OctagonAlert,
    Pencil,
    Plus,
    RefreshCw,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { SERVER_EVENTS } from '@/components/infrastructure/history-events';
import { InstallationList } from '@/components/infrastructure/installation-list';
import {
    ServerBadge,
    SeverityLabel,
    resourcesText,
} from '@/components/infrastructure/server-badges';
import { ServerDialog } from '@/components/infrastructure/server-dialog';
import { DetailTabs } from '@/components/records/detail-tabs';
import { EntityDialog } from '@/components/records/entity-dialog';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { HistoryTab } from '@/components/records/history-tab';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/format';
import { show as showClient } from '@/routes/clients';
import { show as showProvider } from '@/routes/infrastructure/providers';
import { destroy, index, show, status } from '@/routes/infrastructure/servers';
import {
    resolve as resolveIncident,
    store as storeIncident,
} from '@/routes/infrastructure/servers/incidents';
import type {
    HistoryEntry,
    Installation,
    ServerDetail,
    ServerFormOptions,
    ServerIncident,
} from '@/types';

type Props = {
    server: ServerDetail;
    history: HistoryEntry[];
    installations: Installation[];
    /** null si el usuario no puede modificarlo. */
    form: ServerFormOptions | null;
    withCost: boolean;
    can: { update: boolean; delete: boolean };
};

const LINK = 'underline underline-offset-2 hover:text-foreground';

/** Ahora, en el formato de un input datetime-local. */
function nowLocal(): string {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());

    return now.toISOString().slice(0, 16);
}

export default function ServersShow({
    server,
    history,
    installations,
    form,
    withCost,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Servidores', href: index() },
            { title: server.code, href: show(server.id) },
        ],
    });

    const longText = (text: string | null) =>
        text && <span className="whitespace-pre-line">{text}</span>;

    return (
        <>
            <Head title={`${server.code} · ${server.name}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {server.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {server.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {server.typeLabel} · {server.modeLabel}
                            {server.client && (
                                <>
                                    {' para '}
                                    <Link
                                        href={showClient(server.client.id)}
                                        className={LINK}
                                    >
                                        {server.client.name}
                                    </Link>
                                </>
                            )}
                            {server.provider && (
                                <>
                                    {' · '}
                                    <Link
                                        href={showProvider(server.provider.id)}
                                        className={LINK}
                                    >
                                        {server.provider.name}
                                    </Link>
                                </>
                            )}
                        </p>
                        <div className="mt-2 flex flex-wrap items-center gap-3">
                            <ServerBadge
                                status={server.status}
                                label={server.statusLabel}
                            />
                            {server.openIncidents > 0 && (
                                <span className="flex items-center gap-1 text-xs text-destructive-foreground">
                                    <OctagonAlert className="size-3.5" />
                                    {server.openIncidents === 1
                                        ? '1 incidencia abierta'
                                        : `${server.openIncidents} incidencias abiertas`}
                                </span>
                            )}
                        </div>
                    </div>
                    {form && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            <StatusAction
                                key={server.status}
                                server={server}
                                statuses={form.statuses}
                            />
                            <ServerDialog
                                options={form}
                                server={server}
                                withCost={withCost}
                                trigger={
                                    <Button variant="outline">
                                        <Pencil />
                                        Editar
                                    </Button>
                                }
                            />
                            {can.delete && (
                                <ConfirmAction
                                    trigger={
                                        <Button
                                            variant="ghost"
                                            className="text-destructive-foreground hover:bg-destructive/10"
                                        >
                                            <Trash2 />
                                            Eliminar
                                        </Button>
                                    }
                                    title="Eliminar servidor"
                                    description="Solo para corregir un registro hecho por error. Si el servidor existió, cámbialo a Retirado: así conserva su historial."
                                    confirmLabel="Eliminar"
                                    form={destroy.form(server.id)}
                                    destructive
                                />
                            )}
                        </div>
                    )}
                </header>

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact label="Recursos" value={resourcesText(server)} />
                    <KeyFact label="IP pública" value={server.publicIp} mono />
                    <KeyFact
                        label="Próxima renovación"
                        value={server.renewsOn && formatDate(server.renewsOn)}
                        hint={
                            server.renewsSoon
                                ? 'Dentro de 30 días o vencida'
                                : undefined
                        }
                    />
                    {withCost ? (
                        <KeyFact
                            label="Costo mensual"
                            value={
                                server.monthlyCost !== null && server.currency
                                    ? formatCurrency(
                                          server.monthlyCost,
                                          server.currency,
                                      )
                                    : null
                            }
                        />
                    ) : (
                        <KeyFact label="Región" value={server.region} />
                    )}
                </section>

                <DetailTabs
                    label="Secciones del servidor"
                    tabs={[
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        [
                                            'Sistema operativo',
                                            server.operatingSystem,
                                        ],
                                        ['Región', server.region],
                                        ['Ubicación', server.location],
                                        [
                                            'Contratado el',
                                            server.contractedOn &&
                                                formatDate(server.contractedOn),
                                        ],
                                        [
                                            'Dónde está el acceso',
                                            server.secretReference,
                                        ],
                                        [
                                            'Observaciones',
                                            longText(server.notes),
                                        ],
                                        [
                                            'Registrado por',
                                            server.createdBy &&
                                                `${server.createdBy}${server.createdAt ? `, ${formatDateTime(server.createdAt)}` : ''}`,
                                        ],
                                    ]}
                                />
                            ),
                        },
                        {
                            key: 'instalaciones',
                            label: 'Instalaciones',
                            icon: Boxes,
                            count: server.installationsCount,
                            content: (
                                <InstallationList
                                    items={installations}
                                    form={null}
                                    showTarget
                                    emptyText={
                                        server.mode === 'exclusivo'
                                            ? 'Este servidor es exclusivo: sus instalaciones solo pueden ser de su cliente.'
                                            : 'Las instalaciones que se asignen a este servidor aparecerán aquí.'
                                    }
                                />
                            ),
                        },
                        {
                            key: 'incidencias',
                            label: 'Incidencias',
                            icon: OctagonAlert,
                            count: server.incidents.length,
                            content: (
                                <IncidentsTab
                                    server={server}
                                    canManage={can.update}
                                    severities={form?.severities ?? []}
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
                                    events={SERVER_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio del servidor."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function StatusAction({
    server,
    statuses,
}: {
    server: ServerDetail;
    statuses: ServerFormOptions['statuses'];
}) {
    const [target, setTarget] = useState('');

    return (
        <ConfirmAction
            trigger={
                <Button>
                    <RefreshCw />
                    Cambiar estado
                </Button>
            }
            title="Cambiar estado del servidor"
            description={`Estado actual: ${server.statusLabel}. Solo cambia el registro: no se hace nada en el servidor.`}
            confirmLabel="Cambiar estado"
            form={status.form(server.id)}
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
                            items={statuses.filter(
                                (item) => item.value !== server.status,
                            )}
                            value={target}
                            onValueChange={setTarget}
                            placeholder="Selecciona un estado"
                        />
                    </FormField>
                    <FormField id="note" label="Motivo" error={errors.note}>
                        <Textarea
                            id="note"
                            name="note"
                            rows={2}
                            maxLength={230}
                        />
                    </FormField>
                </div>
            )}
        </ConfirmAction>
    );
}

function IncidentsTab({
    server,
    canManage,
    severities,
}: {
    server: ServerDetail;
    canManage: boolean;
    severities: ServerFormOptions['severities'];
}) {
    const addButton = canManage && (
        <EntityDialog
            trigger={
                <Button size="sm">
                    <Plus />
                    Registrar incidencia
                </Button>
            }
            title="Registrar incidencia"
            description="Un problema del servidor: caída, lentitud, disco lleno…"
            submitLabel="Registrar"
            form={storeIncident.form(server.id)}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="title"
                        label="Qué pasó"
                        required
                        error={errors.title}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="title"
                            name="title"
                            maxLength={150}
                            required
                        />
                    </FormField>
                    <FormField
                        id="severity"
                        label="Severidad"
                        required
                        error={errors.severity}
                    >
                        <OptionSelect
                            name="severity"
                            items={severities}
                            defaultValue="media"
                        />
                    </FormField>
                    <FormField
                        id="occurred_at"
                        label="Cuándo"
                        required
                        error={errors.occurred_at}
                    >
                        <Input
                            id="occurred_at"
                            name="occurred_at"
                            type="datetime-local"
                            defaultValue={nowLocal()}
                            max={nowLocal()}
                            required
                        />
                    </FormField>
                    <FormField
                        id="description"
                        label="Detalle"
                        error={errors.description}
                        hint="Sin contraseñas, claves ni tokens."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="description"
                            name="description"
                            rows={4}
                            maxLength={5000}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );

    if (server.incidents.length === 0) {
        return (
            <TabEmptyState
                icon={OctagonAlert}
                title="Sin incidencias"
                text="Registra aquí las caídas y problemas del servidor, y cómo se resolvieron."
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            {addButton && <div className="flex justify-end">{addButton}</div>}
            <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                {server.incidents.map((incident) => (
                    <IncidentRow
                        key={incident.id}
                        serverId={server.id}
                        incident={incident}
                        canManage={canManage}
                    />
                ))}
            </ul>
        </div>
    );
}

function IncidentRow({
    serverId,
    incident,
    canManage,
}: {
    serverId: number;
    incident: ServerIncident;
    canManage: boolean;
}) {
    return (
        <li className="flex flex-col gap-3 px-5 py-4 text-sm lg:flex-row lg:items-start lg:justify-between">
            <div className="min-w-0">
                <p className="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span className="font-medium">{incident.title}</span>
                    <SeverityLabel
                        severity={incident.severity}
                        label={`Severidad ${incident.severityLabel.toLowerCase()}`}
                    />
                </p>
                <p className="mt-0.5 text-xs text-muted-foreground">
                    {formatDateTime(incident.occurredAt)}
                    {incident.createdBy && ` · ${incident.createdBy}`}
                </p>
                {incident.description && (
                    <p className="mt-1.5 whitespace-pre-line text-muted-foreground">
                        {incident.description}
                    </p>
                )}
                {!incident.isOpen && (
                    <p className="mt-2 rounded-lg bg-success/5 px-3 py-2">
                        <span className="font-medium">Resuelta</span>
                        {incident.resolvedAt &&
                            ` el ${formatDateTime(incident.resolvedAt)}`}
                        {incident.resolvedBy && ` por ${incident.resolvedBy}`}
                        {incident.resolution && (
                            <span className="mt-0.5 block whitespace-pre-line text-muted-foreground">
                                {incident.resolution}
                            </span>
                        )}
                    </p>
                )}
            </div>
            {incident.isOpen && canManage && (
                <ConfirmAction
                    trigger={
                        <Button variant="outline" size="sm">
                            Marcar resuelta
                        </Button>
                    }
                    title="Resolver incidencia"
                    description={incident.title}
                    confirmLabel="Marcar resuelta"
                    form={resolveIncident.form({
                        server: serverId,
                        incident: incident.id,
                    })}
                >
                    {(errors) => (
                        <FormField
                            id="resolution"
                            label="Cómo se resolvió"
                            required
                            error={errors.resolution}
                        >
                            <Textarea
                                id="resolution"
                                name="resolution"
                                rows={4}
                                maxLength={3000}
                                required
                            />
                        </FormField>
                    )}
                </ConfirmAction>
            )}
        </li>
    );
}
