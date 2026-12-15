import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Building2,
    ExternalLink,
    History,
    LayoutList,
    MapPin,
    MessageSquareText,
    Package,
    Pencil,
    RefreshCw,
    Trash2,
    User,
    UserRound,
} from 'lucide-react';
import { useState } from 'react';
import { AddressesTab } from '@/components/clients/addresses-tab';
import { ClientStatusBadge } from '@/components/clients/client-status-badge';
import { ContactsTab } from '@/components/clients/contacts-tab';
import { DetailTabs } from '@/components/clients/detail-tabs';
import { FormField } from '@/components/clients/form-field';
import { HistoryTab } from '@/components/clients/history-tab';
import { NotesTab } from '@/components/clients/notes-tab';
import { ServicesTab } from '@/components/clients/services-tab';
import { ConfirmAction } from '@/components/confirm-action';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatDateTime } from '@/lib/format';
import { destroy, edit, index, show, status } from '@/routes/clients';
import type {
    ClientAddress,
    ClientContact,
    ClientDetail,
    ClientHistoryEntry,
    ClientNote,
    ClientOptions,
    ClientStatus,
} from '@/types';

type Props = {
    client: ClientDetail;
    contacts: ClientContact[];
    addresses: ClientAddress[];
    notes: ClientNote[];
    history: ClientHistoryEntry[];
    options: ClientOptions;
    can: {
        update: boolean;
        changeStatus: boolean;
        manageDetails: boolean;
        delete: boolean;
    };
};

export default function ClientsShow({
    client,
    contacts,
    addresses,
    notes,
    history,
    options,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Clientes y empresas', href: index() },
            { title: client.tradeName, href: show(client.id) },
        ],
    });

    const primaryContact = contacts.find((contact) => contact.isPrimary);
    const primaryAddress = addresses.find((address) => address.isPrimary);
    const TypeIcon = client.type === 'empresa' ? Building2 : User;

    return (
        <>
            <Head title={client.tradeName} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                {/* Encabezado */}
                <header className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div className="flex items-start gap-4">
                        <span className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-wine-900 text-white dark:bg-wine-700">
                            <TypeIcon className="size-6" />
                        </span>
                        <div className="min-w-0">
                            <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                                {client.code} · {client.typeLabel}
                            </p>
                            <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                                {client.tradeName}
                            </h1>
                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                <ClientStatusBadge
                                    status={client.status}
                                    label={client.statusLabel}
                                />
                                {client.legalName && (
                                    <span className="text-sm text-muted-foreground">
                                        {client.legalName}
                                    </span>
                                )}
                            </div>
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        {can.update && (
                            <Button variant="outline" asChild>
                                <Link href={edit(client.id)}>
                                    <Pencil />
                                    Editar
                                </Link>
                            </Button>
                        )}
                        {can.changeStatus && (
                            <ChangeStatusAction
                                client={client}
                                options={options}
                            />
                        )}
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
                                title={`Eliminar ${client.tradeName}`}
                                description="Solo los prospectos sin servicios contratados pueden eliminarse. La eliminación es lógica (recuperable) y queda en el historial. Confirma con tu contraseña."
                                confirmLabel="Eliminar cliente"
                                form={destroy.form(client.id)}
                                destructive
                            >
                                {(errors) => (
                                    <FormField
                                        id="delete-password"
                                        label="Contraseña actual"
                                        required
                                        error={errors.password}
                                    >
                                        <PasswordInput
                                            id="delete-password"
                                            name="password"
                                            autoComplete="current-password"
                                            required
                                        />
                                    </FormField>
                                )}
                            </ConfirmAction>
                        )}
                    </div>
                </header>

                {/* Datos clave */}
                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="NIT"
                        value={client.taxId}
                        mono
                        hint={client.taxCountryName ?? undefined}
                    />
                    <KeyFact
                        label="Contacto principal"
                        value={primaryContact?.fullName}
                        hint={
                            primaryContact?.email ??
                            primaryContact?.phone ??
                            undefined
                        }
                    />
                    <KeyFact
                        label="Ubicación"
                        value={
                            primaryAddress
                                ? [
                                      primaryAddress.city,
                                      primaryAddress.department,
                                  ]
                                      .filter(Boolean)
                                      .join(', ') || primaryAddress.line
                                : null
                        }
                        hint={primaryAddress?.countryName ?? undefined}
                    />
                    <KeyFact
                        label="Cliente desde"
                        value={formatDate(client.registeredAt)}
                        hint={
                            client.sourceLabel
                                ? `Origen: ${client.sourceLabel}`
                                : undefined
                        }
                    />
                </section>

                <DetailTabs
                    tabs={[
                        {
                            key: 'resumen',
                            label: 'Resumen',
                            icon: LayoutList,
                            content: <SummaryTab client={client} />,
                        },
                        {
                            key: 'contactos',
                            label: 'Contactos',
                            icon: UserRound,
                            count: contacts.length,
                            content: (
                                <ContactsTab
                                    clientId={client.id}
                                    items={contacts}
                                    canManage={can.manageDetails}
                                />
                            ),
                        },
                        {
                            key: 'direcciones',
                            label: 'Direcciones',
                            icon: MapPin,
                            count: addresses.length,
                            content: (
                                <AddressesTab
                                    clientId={client.id}
                                    items={addresses}
                                    options={options}
                                    canManage={can.manageDetails}
                                />
                            ),
                        },
                        {
                            key: 'observaciones',
                            label: 'Observaciones',
                            icon: MessageSquareText,
                            count: notes.length,
                            content: (
                                <NotesTab
                                    clientId={client.id}
                                    items={notes}
                                    canManage={can.manageDetails}
                                />
                            ),
                        },
                        {
                            key: 'servicios',
                            label: 'Servicios contratados',
                            icon: Package,
                            content: <ServicesTab />,
                        },
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: <HistoryTab items={history} />,
                        },
                    ]}
                />
            </div>
        </>
    );
}

function KeyFact({
    label,
    value,
    hint,
    mono = false,
}: {
    label: string;
    value?: string | null;
    hint?: string;
    mono?: boolean;
}) {
    return (
        <div className="min-w-0 rounded-xl border border-border bg-card p-4">
            <p className="text-xs text-muted-foreground">{label}</p>
            <p
                className={`mt-1.5 truncate text-sm font-medium ${mono ? 'font-mono' : ''}`}
            >
                {value || (
                    <span className="font-normal text-muted-foreground">
                        Sin registrar
                    </span>
                )}
            </p>
            {hint && (
                <p className="mt-0.5 truncate text-xs text-muted-foreground">
                    {hint}
                </p>
            )}
        </div>
    );
}

function SummaryTab({ client }: { client: ClientDetail }) {
    const rows: [string, React.ReactNode][] = [
        ['Código', <span className="font-mono">{client.code}</span>],
        ['Tipo', client.typeLabel],
        ['Nombre comercial', client.tradeName],
        ['Razón social', client.legalName],
        [
            'NIT',
            client.taxId ? (
                <span className="font-mono">{client.taxId}</span>
            ) : null,
        ],
        ['País del NIT', client.taxCountryName],
        [
            'Sitio web',
            client.website ? (
                <a
                    href={client.website}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1 hover:underline"
                >
                    {client.website}
                    <ExternalLink className="size-3.5" />
                </a>
            ) : null,
        ],
        ['Origen', client.sourceLabel],
        ['Fecha de registro', formatDate(client.registeredAt)],
        ['Registrado por', client.createdBy],
        [
            'Última modificación',
            client.updatedAt ? formatDateTime(client.updatedAt) : null,
        ],
    ];

    return (
        <dl className="grid overflow-hidden rounded-xl border border-border bg-card sm:grid-cols-2">
            {rows.map(([label, value]) => (
                <div
                    key={label}
                    className="flex flex-col gap-1 border-b border-border px-5 py-3.5 sm:[&:nth-last-child(-n+2)]:border-b-0"
                >
                    <dt className="text-xs text-muted-foreground">{label}</dt>
                    <dd className="text-sm">
                        {value || (
                            <span className="text-muted-foreground">—</span>
                        )}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

/**
 * Cambio de estado con confirmación. Suspender o inactivar exige un motivo
 * (Laravel lo valida y lo guarda en el historial).
 */
function ChangeStatusAction({
    client,
    options,
}: {
    client: ClientDetail;
    options: ClientOptions;
}) {
    const available = options.statuses.filter(
        (option) => option.value !== client.status,
    );
    const [target, setTarget] = useState<ClientStatus>(available[0].value);
    const needsReason = target === 'suspendido' || target === 'inactivo';

    return (
        <ConfirmAction
            trigger={
                <Button variant="outline">
                    <RefreshCw />
                    Cambiar estado
                </Button>
            }
            title="Cambiar estado del cliente"
            description={`Estado actual: ${client.statusLabel}. El cambio queda registrado en el historial.`}
            confirmLabel="Confirmar cambio"
            form={status.form(client.id)}
        >
            {(errors) => (
                <div className="space-y-4">
                    <FormField
                        id="new-status"
                        label="Nuevo estado"
                        required
                        error={errors.status}
                    >
                        <Select
                            name="status"
                            value={target}
                            onValueChange={(value) =>
                                setTarget(value as ClientStatus)
                            }
                        >
                            <SelectTrigger id="new-status" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {available.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField
                        id="status-reason"
                        label="Motivo"
                        required={needsReason}
                        error={errors.reason}
                    >
                        <Textarea
                            id="status-reason"
                            name="reason"
                            rows={3}
                            maxLength={500}
                            required={needsReason}
                            placeholder={
                                needsReason
                                    ? 'Obligatorio para suspender o inactivar.'
                                    : 'Opcional.'
                            }
                        />
                    </FormField>
                </div>
            )}
        </ConfirmAction>
    );
}
