import { Form, Head, Link, usePoll } from '@inertiajs/react';
import { Activity, Info, RefreshCw, SlidersHorizontal } from 'lucide-react';
import { ExpiryCell } from '@/components/infrastructure/domain-badges';
import {
    AlertList,
    CheckState,
    MonitoringNav,
} from '@/components/infrastructure/monitoring';
import { Pagination } from '@/components/pagination';
import { EntityDialog } from '@/components/records/entity-dialog';
import { KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { Notice } from '@/components/records/notice';
import { OptionSelect } from '@/components/records/option-select';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/format';
import { show as showDomain } from '@/routes/infrastructure/domains';
import {
    alerts as alertsRoute,
    index,
    run,
    settings as saveSettings,
} from '@/routes/infrastructure/monitoring';
import type {
    MonitorAlert,
    MonitoredDomain,
    MonitorSettings,
    Paginated,
} from '@/types';

type Props = {
    domains: Paginated<MonitoredDomain>;
    alerts: MonitorAlert[];
    openAlerts: number;
    activeServers: number;
    lastCheckAt: string | null;
    settings: MonitorSettings;
    canManage: boolean;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function MonitoringIndex({
    domains,
    alerts,
    openAlerts,
    activeServers,
    lastCheckAt,
    settings,
    canManage,
}: Props) {
    usePoll(30_000, {
        only: ['domains', 'alerts', 'openAlerts', 'lastCheckAt'],
    });

    return (
        <>
            <Head title="Monitoreo" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura"
                    title="Monitoreo"
                    description="El panel visita cada dominio activo cada 15 minutos y mira si responde y cuándo vence su certificado. No entra a los servidores."
                    actions={
                        canManage && (
                            <div className="flex flex-wrap gap-2">
                                <SettingsAction settings={settings} />
                                <Form
                                    {...run.form()}
                                    options={{ preserveScroll: true }}
                                >
                                    {({ processing }) => (
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            <RefreshCw />
                                            Revisar ahora
                                        </Button>
                                    )}
                                </Form>
                            </div>
                        )
                    }
                />
                <MonitoringNav />

                {!settings.checksEnabled && (
                    <Notice>
                        Las revisiones automáticas están desactivadas. Lo que
                        ves es lo último que se comprobó.
                    </Notice>
                )}

                <section
                    aria-label="Resumen"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Alertas abiertas"
                        value={String(openAlerts)}
                    />
                    <KeyFact
                        label="Dominios vigilados"
                        value={String(domains.total)}
                    />
                    <KeyFact
                        label="Última revisión"
                        value={
                            lastCheckAt
                                ? formatDateTime(lastCheckAt)
                                : 'Ninguna todavía'
                        }
                    />
                    <KeyFact
                        label="CPU, memoria y disco"
                        value="No disponible"
                        hint={`${activeServers} ${activeServers === 1 ? 'servidor activo' : 'servidores activos'}, sin integración`}
                    />
                </section>

                <section className="space-y-3">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="font-semibold">Alertas abiertas</h2>
                        {openAlerts > alerts.length && (
                            <Link
                                href={alertsRoute()}
                                className="text-sm underline underline-offset-2"
                            >
                                Ver las {openAlerts}
                            </Link>
                        )}
                    </div>
                    {alerts.length === 0 ? (
                        <p className="rounded-xl border border-border bg-card px-5 py-4 text-sm text-muted-foreground">
                            No hay alertas abiertas.
                        </p>
                    ) : (
                        <AlertList items={alerts} canManage={canManage} />
                    )}
                </section>

                <section className="space-y-3">
                    <h2 className="font-semibold">Dominios</h2>
                    {domains.data.length === 0 ? (
                        <TabEmptyState
                            icon={Activity}
                            title="No hay dominios que vigilar"
                            text="Los dominios activos que registres en Dominios se revisarán solos."
                        />
                    ) : (
                        <div className="overflow-hidden rounded-xl border border-border bg-card">
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                            <th scope="col" className={HEADER}>
                                                Dominio
                                            </th>
                                            <th scope="col" className={HEADER}>
                                                Estado
                                            </th>
                                            <th
                                                scope="col"
                                                className={`hidden md:table-cell ${HEADER}`}
                                            >
                                                Certificado SSL
                                            </th>
                                            <th
                                                scope="col"
                                                className={`hidden sm:table-cell ${HEADER}`}
                                            >
                                                Revisado
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {domains.data.map((item) => (
                                            <tr key={item.id}>
                                                <td className="px-4 py-3">
                                                    <Link
                                                        href={showDomain(
                                                            item.id,
                                                        )}
                                                        className="font-medium break-all hover:underline"
                                                    >
                                                        {item.name}
                                                    </Link>
                                                    <span className="block text-xs text-muted-foreground">
                                                        {item.client ??
                                                            'Metaline'}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <CheckState
                                                        check={item.check}
                                                    />
                                                </td>
                                                <td className="hidden px-4 py-3 whitespace-nowrap md:table-cell">
                                                    <ExpiryCell
                                                        date={item.sslExpiresOn}
                                                        state={item.sslState}
                                                        days={item.sslDaysLeft}
                                                    />
                                                </td>
                                                <td className="hidden px-4 py-3 whitespace-nowrap text-muted-foreground sm:table-cell">
                                                    {item.check
                                                        ? formatDateTime(
                                                              item.check
                                                                  .checkedAt,
                                                          )
                                                        : 'Pendiente'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            {domains.last_page > 1 && (
                                <div className="border-t border-border px-4 py-3">
                                    <Pagination paginator={domains} />
                                </div>
                            )}
                        </div>
                    )}
                </section>

                <Notice icon={Info}>
                    El uso de CPU, memoria y disco necesita instalar un agente o
                    conectar al proveedor. Mientras tanto, las caídas de
                    servidor se anotan como incidencias en su ficha y aparecen
                    aquí.
                </Notice>
            </div>
        </>
    );
}

function SettingsAction({ settings }: { settings: MonitorSettings }) {
    return (
        <EntityDialog
            key={JSON.stringify(settings)}
            trigger={
                <Button variant="outline">
                    <SlidersHorizontal />
                    Umbrales
                </Button>
            }
            title="Umbrales del monitoreo"
            description="Cuándo debe avisar el panel."
            submitLabel="Guardar"
            form={saveSettings.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="checks_enabled"
                        label="Revisión automática"
                        required
                        error={errors.checks_enabled}
                    >
                        <OptionSelect
                            name="checks_enabled"
                            items={[
                                { value: '1', label: 'Activada' },
                                { value: '0', label: 'Desactivada' },
                            ]}
                            defaultValue={settings.checksEnabled ? '1' : '0'}
                        />
                    </FormField>
                    <FormField
                        id="failures_to_alert"
                        label="Fallos seguidos para avisar"
                        required
                        error={errors.failures_to_alert}
                        hint="Con 1, un corte momentáneo ya avisa."
                    >
                        <Input
                            id="failures_to_alert"
                            name="failures_to_alert"
                            type="number"
                            min={1}
                            max={10}
                            defaultValue={settings.failuresToAlert}
                            required
                        />
                    </FormField>
                    <FormField
                        id="expiry_notice_days"
                        label="Avisar antes de vencer (días)"
                        required
                        error={errors.expiry_notice_days}
                        hint="Para dominios y certificados SSL."
                    >
                        <Input
                            id="expiry_notice_days"
                            name="expiry_notice_days"
                            type="number"
                            min={1}
                            max={180}
                            defaultValue={settings.expiryNoticeDays}
                            required
                        />
                    </FormField>
                    <FormField
                        id="slow_ms"
                        label="Respuesta lenta desde (ms)"
                        error={errors.slow_ms}
                        hint="Vacío: no avisa por lentitud."
                    >
                        <Input
                            id="slow_ms"
                            name="slow_ms"
                            type="number"
                            min={100}
                            max={20000}
                            defaultValue={settings.slowMs ?? ''}
                        />
                    </FormField>
                </div>
            )}
        </EntityDialog>
    );
}

MonitoringIndex.layout = {
    breadcrumbs: [{ title: 'Monitoreo', href: index() }],
};
