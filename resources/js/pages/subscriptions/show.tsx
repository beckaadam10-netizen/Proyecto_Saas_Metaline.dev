import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    CalendarCheck,
    CalendarClock,
    FileText,
    Gauge,
    History,
    LayoutList,
    RefreshCw,
} from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { HistoryTab } from '@/components/records/history-tab';
import { Notice } from '@/components/records/notice';
import { SUBSCRIPTION_EVENTS } from '@/components/subscriptions/history-events';
import { LimitsTab } from '@/components/subscriptions/limits-tab';
import { NextCharge } from '@/components/subscriptions/next-charge';
import { PeriodsTab } from '@/components/subscriptions/periods-tab';
import { SubscriptionActions } from '@/components/subscriptions/subscription-actions';
import {
    daysText,
    SubscriptionBadge,
} from '@/components/subscriptions/subscription-badge';
import { SyncTab } from '@/components/subscriptions/sync-tab';
import { TermsTab } from '@/components/subscriptions/terms-tab';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/format';
import { show as showClient } from '@/routes/clients';
import { show as showProduct } from '@/routes/products';
import { index, show } from '@/routes/subscriptions';
import { discard } from '@/routes/subscriptions/scheduled';
import type {
    HistoryEntry,
    SubscriptionCharge,
    SubscriptionDetail,
    SubscriptionLimit,
    SubscriptionRenewal,
    SubscriptionSyncEvent,
    SubscriptionVersion,
} from '@/types';

type Props = {
    subscription: SubscriptionDetail;
    limits: SubscriptionLimit[];
    renewals: SubscriptionRenewal[];
    versions: SubscriptionVersion[];
    events: SubscriptionSyncEvent[];
    history: HistoryEntry[];
    charge: SubscriptionCharge | null;
    maxGraceDays: number;
    can: {
        manage: boolean;
        authorizeUnpaid: boolean;
        generateCharge: boolean;
        registerPayment: boolean;
    };
};

export default function SubscriptionsShow({
    subscription,
    limits,
    renewals,
    versions,
    events,
    history,
    charge,
    maxGraceDays,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Suscripciones', href: index() },
            { title: subscription.code, href: show(subscription.id) },
        ],
    });

    const pending = limits.filter(
        (limit) => limit.pendingValue !== null,
    ).length;

    return (
        <>
            <Head
                title={`${subscription.code} · ${subscription.client.name}`}
            />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {subscription.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            <Link
                                href={showClient(subscription.client.id)}
                                className="hover:underline"
                            >
                                {subscription.client.name}
                            </Link>
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {subscription.plan.name} de{' '}
                            <Link
                                href={showProduct(subscription.product.id)}
                                className="underline underline-offset-2 hover:text-foreground"
                            >
                                {subscription.product.name}
                            </Link>
                        </p>
                        <div className="mt-2">
                            <SubscriptionBadge
                                status={subscription.status}
                                label={subscription.statusLabel}
                            />
                        </div>
                    </div>
                    {can.manage && (
                        <SubscriptionActions
                            // Al cambiar de estado cambian los formularios.
                            key={`${subscription.status}-${subscription.periodEndsOn}-${charge?.status}`}
                            subscription={subscription}
                            charge={charge}
                            canAuthorize={can.authorizeUnpaid}
                            maxGraceDays={maxGraceDays}
                        />
                    )}
                </header>

                <StatusNotice subscription={subscription} />

                <NextCharge
                    subscription={subscription}
                    charge={charge}
                    can={can}
                />

                {subscription.scheduled && (
                    <Notice icon={CalendarClock}>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            <span>
                                <span className="font-medium">
                                    {subscription.scheduled.typeLabel}{' '}
                                    programada:
                                </span>{' '}
                                {subscription.scheduled.planName},{' '}
                                {formatCurrency(
                                    subscription.scheduled.price,
                                    subscription.scheduled.currency,
                                )}{' '}
                                {subscription.scheduled.billingPeriodLabel.toLowerCase()}
                                {subscription.scheduled.effectiveOn
                                    ? `, desde el ${formatDate(subscription.scheduled.effectiveOn)} si se renueva.`
                                    : ', desde la próxima renovación.'}
                            </span>
                            {can.manage && (
                                <ConfirmAction
                                    trigger={
                                        <Button variant="outline" size="sm">
                                            Anular cambio
                                        </Button>
                                    }
                                    title="Anular cambio programado"
                                    description="La suscripción seguirá con las condiciones actuales. El cambio anulado queda en el historial."
                                    confirmLabel="Anular cambio"
                                    form={discard.form(subscription.id)}
                                />
                            )}
                        </span>
                    </Notice>
                )}

                {pending > 0 && (
                    <Notice icon={Gauge}>
                        {pending === 1
                            ? 'Hay 1 límite con una reducción pendiente.'
                            : `Hay ${pending} límites con reducciones pendientes.`}{' '}
                        Compruébalo en la pestaña Límites.
                    </Notice>
                )}

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Empresa que usa el producto"
                        value={subscription.tenantName}
                    />
                    <KeyFact
                        label="Precio acordado"
                        value={formatCurrency(
                            subscription.price,
                            subscription.currency,
                        )}
                        hint={subscription.billingPeriodLabel}
                    />
                    <KeyFact
                        label="Vencimiento"
                        value={
                            subscription.periodEndsOn
                                ? formatDate(subscription.periodEndsOn)
                                : null
                        }
                        hint={
                            subscription.daysLeft !== null &&
                            subscription.status !== 'cancelada'
                                ? daysText(subscription.daysLeft)
                                : undefined
                        }
                    />
                    <KeyFact
                        label="Períodos registrados"
                        value={String(renewals.length)}
                        hint={
                            subscription.startsOn
                                ? `Desde el ${formatDate(subscription.startsOn)}`
                                : undefined
                        }
                    />
                </section>

                <DetailTabs
                    label="Secciones de la suscripción"
                    tabs={[
                        {
                            key: 'resumen',
                            label: 'Resumen',
                            icon: LayoutList,
                            content: <SummaryTab subscription={subscription} />,
                        },
                        {
                            key: 'condiciones',
                            label: 'Condiciones',
                            icon: FileText,
                            content: (
                                <TermsTab
                                    subscription={subscription}
                                    versions={versions}
                                    canManage={can.manage}
                                />
                            ),
                        },
                        {
                            key: 'limites',
                            label: 'Límites',
                            icon: Gauge,
                            count: limits.length,
                            content: (
                                <LimitsTab
                                    subscriptionId={subscription.id}
                                    items={limits}
                                    canManage={
                                        can.manage &&
                                        subscription.status !== 'cancelada'
                                    }
                                    canAdjust={subscription.actions.change}
                                />
                            ),
                        },
                        {
                            key: 'periodos',
                            label: 'Períodos',
                            icon: CalendarCheck,
                            count: renewals.length,
                            content: <PeriodsTab items={renewals} />,
                        },
                        {
                            key: 'sincronizacion',
                            label: 'Sincronización',
                            icon: RefreshCw,
                            content: (
                                <SyncTab
                                    subscription={subscription}
                                    events={events}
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
                                    events={SUBSCRIPTION_EVENTS}
                                    emptyText="Aquí aparecerá cada operación sobre la suscripción."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

/** Qué significa el estado y qué se puede hacer. */
function StatusNotice({ subscription }: { subscription: SubscriptionDetail }) {
    const text: Partial<Record<SubscriptionDetail['status'], string>> = {
        pendiente:
            'Contratada, pero sin activar: el cliente todavía no tiene acceso.',
        gracia: subscription.graceEndsOn
            ? `El período terminó. El cliente conserva el acceso hasta el ${formatDate(subscription.graceEndsOn)}; después pasará a Vencida.`
            : undefined,
        vencida: 'El cliente ya no tiene acceso. Renueva para retomarla.',
        suspendida: subscription.actions.reactivate
            ? 'El cliente no tiene acceso. El período pagado sigue vigente: puedes reactivarla.'
            : 'El cliente no tiene acceso y el período terminó: para reactivarla hay que renovar.',
    };
    const message =
        text[subscription.status] ??
        (subscription.status === 'activa' &&
        !subscription.actions.renew &&
        subscription.renewableFrom
            ? `Se podrá renovar desde el ${formatDate(subscription.renewableFrom)}.`
            : null);

    return message ? <Notice>{message}</Notice> : null;
}

function SummaryTab({ subscription }: { subscription: SubscriptionDetail }) {
    return (
        <DefinitionList
            rows={[
                ['Cliente', subscription.client.name],
                ['Empresa que usa el producto', subscription.tenantName],
                ['Producto', subscription.product.name],
                ['Plan contratado', subscription.plan.name],
                [
                    'Fecha de contratación',
                    formatDate(subscription.contractedOn),
                ],
                [
                    'Inicio del servicio',
                    subscription.startsOn
                        ? formatDate(subscription.startsOn)
                        : null,
                ],
                [
                    'Último período registrado',
                    subscription.periodStartsOn && subscription.periodEndsOn
                        ? `${formatDate(subscription.periodStartsOn)} – ${formatDate(subscription.periodEndsOn)}`
                        : null,
                ],
                ['Días de gracia', String(subscription.graceDays)],
                [
                    'Registrada por',
                    subscription.createdBy &&
                        `${subscription.createdBy}${subscription.createdAt ? `, ${formatDateTime(subscription.createdAt)}` : ''}`,
                ],
                [
                    'Observaciones',
                    subscription.notes && (
                        <span className="whitespace-pre-line">
                            {subscription.notes}
                        </span>
                    ),
                ],
            ]}
        />
    );
}
