import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    CircleCheck,
    CircleSlash,
    ExternalLink,
    History,
    LayoutList,
    Pencil,
    Server as ServerIcon,
    Trash2,
} from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { PROVIDER_EVENTS } from '@/components/infrastructure/history-events';
import { ProviderBadge } from '@/components/infrastructure/provider-badge';
import { ProviderDialog } from '@/components/infrastructure/provider-dialog';
import {
    ServerBadge,
    resourcesText,
} from '@/components/infrastructure/server-badges';
import { ActionButton } from '@/components/records/action-button';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { HistoryTab } from '@/components/records/history-tab';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import { index as infrastructure } from '@/routes/infrastructure';
import {
    destroy,
    index,
    show,
    status,
} from '@/routes/infrastructure/providers';
import { show as showServer } from '@/routes/infrastructure/servers';
import type {
    HistoryEntry,
    InfrastructureProviderDetail,
    ProviderOptions,
    Server,
} from '@/types';

type Props = {
    provider: InfrastructureProviderDetail;
    history: HistoryEntry[];
    options: ProviderOptions;
    /** null si el usuario no ve el inventario técnico. */
    servers: Server[] | null;
    can: { update: boolean; delete: boolean };
};

export default function ProvidersShow({
    provider,
    history,
    options,
    servers,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Infraestructura Cloud', href: infrastructure() },
            { title: 'Proveedores', href: index() },
            { title: provider.code, href: show(provider.id) },
        ],
    });

    const active = provider.status === 'activo';
    const longText = (text: string | null) =>
        text && <span className="whitespace-pre-line">{text}</span>;

    return (
        <>
            <Head title={`${provider.code} · ${provider.name}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {provider.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {provider.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {provider.typeLabel}
                            {provider.website && (
                                <>
                                    {' · '}
                                    <a
                                        href={provider.website}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-center gap-1 underline underline-offset-2 hover:text-foreground"
                                    >
                                        {provider.website.replace(
                                            /^https?:\/\//,
                                            '',
                                        )}
                                        <ExternalLink className="size-3.5" />
                                    </a>
                                </>
                            )}
                        </p>
                        <div className="mt-2">
                            <ProviderBadge
                                status={provider.status}
                                label={provider.statusLabel}
                            />
                        </div>
                    </div>
                    {can.update && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            <ProviderDialog
                                options={options}
                                provider={provider}
                                trigger={
                                    <Button variant="outline">
                                        <Pencil />
                                        Editar
                                    </Button>
                                }
                            />
                            <ActionButton
                                variant="outline"
                                action={status(provider.id)}
                                data={{
                                    status: active ? 'inactivo' : 'activo',
                                }}
                            >
                                {active ? <CircleSlash /> : <CircleCheck />}
                                {active ? 'Desactivar' : 'Activar'}
                            </ActionButton>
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
                                    title="Eliminar proveedor"
                                    description="Solo para corregir un registro hecho por error. Su historial se conserva en la auditoría."
                                    confirmLabel="Eliminar"
                                    form={destroy.form(provider.id)}
                                    destructive
                                />
                            )}
                        </div>
                    )}
                </header>

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-3"
                >
                    <KeyFact
                        label="Integración"
                        value={provider.integrationLabel}
                        hint="Sin conexión automática"
                    />
                    <KeyFact
                        label="Moneda en que factura"
                        value={provider.currency}
                    />
                    <KeyFact
                        label="Cuenta o referencia"
                        value={provider.accountReference}
                        mono
                    />
                </section>

                <DetailTabs
                    label="Secciones del proveedor"
                    tabs={[
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        ['Contacto', provider.contactName],
                                        [
                                            'Correo',
                                            provider.contactEmail && (
                                                <a
                                                    href={`mailto:${provider.contactEmail}`}
                                                    className="underline underline-offset-2"
                                                >
                                                    {provider.contactEmail}
                                                </a>
                                            ),
                                        ],
                                        ['Teléfono', provider.contactPhone],
                                        [
                                            'Servicios contratados',
                                            longText(provider.services),
                                        ],
                                        [
                                            'Observaciones',
                                            longText(provider.notes),
                                        ],
                                        [
                                            'Registrado por',
                                            provider.createdBy &&
                                                `${provider.createdBy}${provider.createdAt ? `, ${formatDateTime(provider.createdAt)}` : ''}`,
                                        ],
                                    ]}
                                />
                            ),
                        },
                        ...(servers
                            ? [
                                  {
                                      key: 'servidores',
                                      label: 'Servidores',
                                      icon: ServerIcon,
                                      count: servers.length,
                                      content: <ServersTab items={servers} />,
                                  },
                              ]
                            : []),
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={PROVIDER_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio del proveedor."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function ServersTab({ items }: { items: Server[] }) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={ServerIcon}
                title="Sin servidores"
                text="Los servidores de este proveedor aparecerán aquí al registrarlos en Servidores."
            />
        );
    }

    return (
        <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {items.map((item) => (
                <li
                    key={item.id}
                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm"
                >
                    <div className="min-w-0">
                        <Link
                            href={showServer(item.id)}
                            className="font-medium hover:underline"
                        >
                            {item.name}
                        </Link>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            <span className="font-mono">{item.code}</span>
                            {` · ${item.modeLabel}`}
                            {resourcesText(item) && ` · ${resourcesText(item)}`}
                        </p>
                    </div>
                    <ServerBadge
                        status={item.status}
                        label={item.statusLabel}
                    />
                </li>
            ))}
        </ul>
    );
}
