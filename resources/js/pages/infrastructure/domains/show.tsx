import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Activity,
    CalendarCheck,
    Globe,
    History,
    LayoutList,
    ListTree,
    Pencil,
    Plus,
    RefreshCw,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { ChecksTab } from '@/components/infrastructure/checks-tab';
import { DnsTab } from '@/components/infrastructure/dns-tab';
import {
    DomainBadge,
    expiryText,
} from '@/components/infrastructure/domain-badges';
import { DomainDialog } from '@/components/infrastructure/domain-dialog';
import { DomainList } from '@/components/infrastructure/domain-list';
import { DOMAIN_EVENTS } from '@/components/infrastructure/history-events';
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
import { formatDate, formatDateTime, todayIsoDate } from '@/lib/format';
import { show as showClient } from '@/routes/clients';
import {
    destroy,
    index,
    renew,
    show,
    status,
} from '@/routes/infrastructure/domains';
import { show as showInstallation } from '@/routes/infrastructure/installations';
import { show as showProvider } from '@/routes/infrastructure/providers';
import { show as showServer } from '@/routes/infrastructure/servers';
import type {
    Domain,
    DomainDetail,
    DomainFormOptions,
    DomainMonitoring,
    DomainStatus,
    HistoryEntry,
    Option,
} from '@/types';

type Props = {
    domain: DomainDetail;
    subdomains: Domain[];
    history: HistoryEntry[];
    monitoring: DomainMonitoring;
    statuses: Option<DomainStatus>[];
    /** null si el usuario no puede modificarlo. */
    form: DomainFormOptions | null;
    can: { update: boolean; renew: boolean; delete: boolean };
};

const LINK = 'underline underline-offset-2 hover:text-foreground';

export default function DomainsShow({
    domain,
    subdomains,
    history,
    monitoring,
    statuses,
    form,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Dominios', href: index() },
            { title: domain.name, href: show(domain.id) },
        ],
    });

    const isDomain = domain.kind === 'dominio';

    return (
        <>
            <Head title={domain.name} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {domain.kindLabel}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-all">
                            {domain.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {domain.client ? (
                                <Link
                                    href={showClient(domain.client.id)}
                                    className={LINK}
                                >
                                    {domain.client.name}
                                </Link>
                            ) : (
                                'Propio de Metaline'
                            )}
                            {domain.parent && (
                                <>
                                    {' · cuelga de '}
                                    <Link
                                        href={show(domain.parent.id)}
                                        className={LINK}
                                    >
                                        {domain.parent.name}
                                    </Link>
                                </>
                            )}
                        </p>
                        <div className="mt-2">
                            <DomainBadge
                                status={domain.status}
                                label={domain.statusLabel}
                            />
                        </div>
                    </div>
                    {form && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            {can.renew && <RenewAction domain={domain} />}
                            <StatusAction
                                key={domain.status}
                                domain={domain}
                                statuses={statuses}
                            />
                            <DomainDialog
                                // Al renovar o editar cambian los valores propuestos.
                                key={`${domain.expiresOn}-${domain.sslExpiresOn}`}
                                options={form}
                                domain={domain}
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
                                    title="Eliminar dominio"
                                    description="Solo para corregir un registro hecho por error. Si ya no se usa, cámbialo a Cancelado o Transferido: así conserva su historial."
                                    confirmLabel="Eliminar"
                                    form={destroy.form(domain.id)}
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
                    <KeyFact
                        label={
                            isDomain ? 'Vencimiento' : 'Vencimiento del dominio'
                        }
                        value={domain.expiresOn && formatDate(domain.expiresOn)}
                        hint={
                            expiryText(domain.expiryState, domain.daysLeft) ??
                            undefined
                        }
                    />
                    <KeyFact
                        label="Certificado SSL"
                        value={
                            domain.sslExpiresOn &&
                            `Hasta el ${formatDate(domain.sslExpiresOn)}`
                        }
                        hint={
                            expiryText(domain.sslState, domain.sslDaysLeft) ??
                            domain.sslIssuer ??
                            undefined
                        }
                    />
                    <KeyFact
                        label="Instalación"
                        value={domain.installation?.code}
                        mono
                    />
                    {isDomain ? (
                        <KeyFact
                            label="Registrador"
                            value={domain.registrar?.name}
                            hint={
                                domain.autoRenew
                                    ? 'Renovación automática'
                                    : undefined
                            }
                        />
                    ) : (
                        <KeyFact label="Servidor" value={domain.server?.name} />
                    )}
                </section>

                <DetailTabs
                    label="Secciones del dominio"
                    tabs={[
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: <DataTab domain={domain} />,
                        },
                        {
                            key: 'dns',
                            label: 'DNS',
                            icon: ListTree,
                            count: domain.dnsRecords.length,
                            content: (
                                <DnsTab
                                    domainId={domain.id}
                                    items={domain.dnsRecords}
                                    types={form?.dnsTypes ?? null}
                                />
                            ),
                        },
                        ...(isDomain
                            ? [
                                  {
                                      key: 'subdominios',
                                      label: 'Subdominios',
                                      icon: Globe,
                                      count: subdomains.length,
                                      content: (
                                          <DomainList
                                              items={subdomains}
                                              emptyTitle="Sin subdominios"
                                              emptyText="Los subdominios heredan el vencimiento de este dominio; cada uno puede tener su instalación y su certificado."
                                              action={
                                                  form &&
                                                  can.renew && (
                                                      <DomainDialog
                                                          options={form}
                                                          parentId={domain.id}
                                                          trigger={
                                                              <Button size="sm">
                                                                  <Plus />
                                                                  Registrar
                                                                  subdominio
                                                              </Button>
                                                          }
                                                      />
                                                  )
                                              }
                                          />
                                      ),
                                  },
                                  {
                                      key: 'renovaciones',
                                      label: 'Renovaciones',
                                      icon: CalendarCheck,
                                      count: domain.renewals.length,
                                      content: <RenewalsTab domain={domain} />,
                                  },
                              ]
                            : []),
                        {
                            key: 'monitoreo',
                            label: 'Monitoreo',
                            icon: Activity,
                            content: (
                                <ChecksTab
                                    domainId={domain.id}
                                    monitoring={monitoring}
                                    canUpdate={can.update}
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
                                    events={DOMAIN_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio del dominio."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function DataTab({ domain }: { domain: DomainDetail }) {
    return (
        <DefinitionList
            rows={[
                ...(domain.kind === 'dominio'
                    ? ([
                          [
                              'Registrador',
                              domain.registrar && (
                                  <Link
                                      href={showProvider(domain.registrar.id)}
                                      className={LINK}
                                  >
                                      {domain.registrar.name}
                                  </Link>
                              ),
                          ],
                          [
                              'Registrado el',
                              domain.registeredOn &&
                                  formatDate(domain.registeredOn),
                          ],
                          [
                              'Renovación automática',
                              domain.autoRenew ? 'Sí' : 'No',
                          ],
                      ] as Parameters<typeof DefinitionList>[0]['rows'])
                    : []),
                [
                    'Instalación',
                    domain.installation && (
                        <Link
                            href={showInstallation(domain.installation.id)}
                            className={LINK}
                        >
                            {domain.installation.code}
                        </Link>
                    ),
                ],
                [
                    'Servidor',
                    domain.server && (
                        <Link
                            href={showServer(domain.server.id)}
                            className={LINK}
                        >
                            {domain.server.name}
                        </Link>
                    ),
                ],
                ['Emisor del certificado', domain.sslIssuer],
                [
                    'Observaciones',
                    domain.notes && (
                        <span className="whitespace-pre-line">
                            {domain.notes}
                        </span>
                    ),
                ],
                [
                    'Registrado por',
                    domain.createdBy &&
                        `${domain.createdBy}${domain.createdAt ? `, ${formatDateTime(domain.createdAt)}` : ''}`,
                ],
            ]}
        />
    );
}

function RenewalsTab({ domain }: { domain: DomainDetail }) {
    if (domain.renewals.length === 0) {
        return (
            <TabEmptyState
                icon={CalendarCheck}
                title="Sin renovaciones"
                text="Cada renovación hecha en el registrador quedará aquí, con el vencimiento anterior y el nuevo."
            />
        );
    }

    return (
        <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {domain.renewals.map((item) => (
                <li key={item.id} className="px-5 py-4 text-sm">
                    <p className="font-medium">
                        Hasta el {formatDate(item.expiresOn)}
                    </p>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {[
                            `Renovado el ${formatDate(item.renewedOn)}`,
                            item.previousExpiresOn &&
                                `antes vencía el ${formatDate(item.previousExpiresOn)}`,
                            item.createdBy,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </p>
                    {item.notes && (
                        <p className="mt-1.5 whitespace-pre-line text-muted-foreground">
                            {item.notes}
                        </p>
                    )}
                </li>
            ))}
        </ol>
    );
}

/** Registra una renovación ya hecha en el registrador. */
function RenewAction({ domain }: { domain: DomainDetail }) {
    return (
        <EntityDialog
            trigger={
                <Button>
                    <CalendarCheck />
                    Registrar renovación
                </Button>
            }
            title="Registrar renovación"
            description="Anota una renovación ya hecha en el registrador: el panel no la contrata."
            submitLabel="Registrar"
            form={renew.form(domain.id)}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="renewed_on"
                        label="Renovado el"
                        required
                        error={errors.renewed_on}
                    >
                        <Input
                            id="renewed_on"
                            name="renewed_on"
                            type="date"
                            max={todayIsoDate()}
                            defaultValue={todayIsoDate()}
                            required
                        />
                    </FormField>
                    <FormField
                        id="expires_on"
                        label="Nuevo vencimiento"
                        required
                        error={errors.expires_on}
                        hint={
                            domain.expiresOn
                                ? `Ahora vence el ${formatDate(domain.expiresOn)}.`
                                : undefined
                        }
                    >
                        <Input
                            id="expires_on"
                            name="expires_on"
                            type="date"
                            required
                        />
                    </FormField>
                    <FormField
                        id="notes"
                        label="Observaciones"
                        error={errors.notes}
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="notes"
                            name="notes"
                            rows={2}
                            maxLength={230}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

function StatusAction({
    domain,
    statuses,
}: {
    domain: DomainDetail;
    statuses: Option<DomainStatus>[];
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
            title="Cambiar estado del dominio"
            description={`Estado actual: ${domain.statusLabel}. Solo cambia el registro. Transferido o Cancelado dejan de generar avisos.`}
            confirmLabel="Cambiar estado"
            form={status.form(domain.id)}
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
                                (item) => item.value !== domain.status,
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
