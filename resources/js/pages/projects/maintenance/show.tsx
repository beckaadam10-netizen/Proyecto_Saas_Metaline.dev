import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Ban,
    Banknote,
    CalendarCheck,
    History,
    LayoutList,
    Pencil,
    ReceiptText,
} from 'lucide-react';
import { ObligationBadge } from '@/components/billing/billing-badges';
import { ConfirmAction } from '@/components/confirm-action';
import { Tag } from '@/components/products/product-badges';
import {
    EditContractDialog,
    RenewContractDialog,
} from '@/components/projects/contract-dialogs';
import { CONTRACT_EVENTS } from '@/components/projects/history-events';
import { OperationBadge } from '@/components/projects/operation-badge';
import { contractNote } from '@/components/projects/operation-lists';
import { ActionButton } from '@/components/records/action-button';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { HistoryTab } from '@/components/records/history-tab';
import { ReasonField } from '@/components/records/reason-field';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/format';
import { show as showObligation } from '@/routes/billing/obligations';
import { create as createPayment } from '@/routes/billing/payments';
import { show as showClient } from '@/routes/clients';
import { index as projects, show as showProject } from '@/routes/projects';
import { cancel, charge, index, show } from '@/routes/projects/maintenance';
import type {
    HistoryEntry,
    MaintenanceContractDetail,
    MaintenanceFormOptions,
    MaintenanceInstallment,
} from '@/types';

type Props = {
    contract: MaintenanceContractDetail;
    history: HistoryEntry[];
    form: MaintenanceFormOptions;
    can: {
        update: boolean;
        renew: boolean;
        cancel: boolean;
        registerPayment: boolean;
    };
};

const LINK = 'underline underline-offset-2 hover:text-foreground';

export default function MaintenanceShow({
    contract,
    history,
    form,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Sistemas a la medida', href: projects() },
            { title: 'Mantenimiento', href: index() },
            { title: contract.code, href: show(contract.id) },
        ],
    });

    const longText = (text: string | null) =>
        text && <span className="whitespace-pre-line">{text}</span>;

    return (
        <>
            <Head title={`${contract.code} · ${contract.name}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {contract.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {contract.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            <Link
                                href={showProject(contract.project.id)}
                                className={LINK}
                            >
                                {contract.project.name}
                            </Link>
                            {' · '}
                            <Link
                                href={showClient(contract.client.id)}
                                className={LINK}
                            >
                                {contract.client.name}
                            </Link>
                        </p>
                        <div className="mt-2">
                            <OperationBadge
                                status={contract.status}
                                label={contract.statusLabel}
                            />
                        </div>
                    </div>
                    <div className="flex shrink-0 flex-wrap gap-2">
                        {can.renew && (
                            <RenewContractDialog
                                // Al renovar cambian las fechas propuestas.
                                key={contract.endsOn}
                                contract={contract}
                                options={form}
                                trigger={
                                    <Button>
                                        <CalendarCheck />
                                        Renovar
                                    </Button>
                                }
                            />
                        )}
                        {can.update && (
                            <EditContractDialog
                                contract={contract}
                                trigger={
                                    <Button variant="outline">
                                        <Pencil />
                                        Editar
                                    </Button>
                                }
                            />
                        )}
                        {can.cancel && (
                            <ConfirmAction
                                trigger={
                                    <Button
                                        variant="ghost"
                                        className="text-destructive-foreground hover:bg-destructive/10"
                                    >
                                        <Ban />
                                        Cancelar contrato
                                    </Button>
                                }
                                title="Cancelar contrato"
                                description="Es definitivo. Las cuotas futuras sin pagos se cancelan; las que ya vencieron se siguen debiendo. El historial se conserva."
                                confirmLabel="Cancelar definitivamente"
                                form={cancel.form(contract.id)}
                                destructive
                            >
                                {(errors) => <ReasonField errors={errors} />}
                            </ConfirmAction>
                        )}
                    </div>
                </header>

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Inicio del período"
                        value={formatDate(contract.startsOn)}
                    />
                    <KeyFact
                        label="Termina"
                        value={formatDate(contract.endsOn)}
                        hint={contractNote(contract) ?? undefined}
                    />
                    <KeyFact
                        label="Forma de cobro"
                        value={contract.periodLabel}
                    />
                    {contract.price !== null && contract.currency && (
                        <KeyFact
                            label="Precio por cuota"
                            value={
                                contract.price > 0
                                    ? formatCurrency(
                                          contract.price,
                                          contract.currency,
                                      )
                                    : 'Sin costo'
                            }
                        />
                    )}
                </section>

                <DetailTabs
                    label="Secciones del contrato"
                    tabs={[
                        ...(contract.installments
                            ? [
                                  {
                                      key: 'cuotas',
                                      label: 'Cuotas',
                                      icon: ReceiptText,
                                      count: contract.installments.length,
                                      content: (
                                          <InstallmentsTab
                                              contract={contract}
                                              items={contract.installments}
                                              canCharge={can.update}
                                              canPay={can.registerPayment}
                                          />
                                      ),
                                  },
                              ]
                            : []),
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        ['Alcance', longText(contract.scope)],
                                        [
                                            'Condiciones',
                                            longText(contract.conditions),
                                        ],
                                    ]}
                                />
                            ),
                        },
                        {
                            key: 'renovaciones',
                            label: 'Períodos',
                            icon: CalendarCheck,
                            count: contract.terms.length,
                            content: <TermsTab contract={contract} />,
                        },
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={CONTRACT_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio del contrato."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function InstallmentsTab({
    contract,
    items,
    canCharge,
    canPay,
}: {
    contract: MaintenanceContractDetail;
    items: MaintenanceInstallment[];
    canCharge: boolean;
    canPay: boolean;
}) {
    const currency = contract.currency ?? 'BOB';

    return (
        <div className="space-y-3">
            <p className="text-sm text-muted-foreground">
                La cuenta de cada cuota se genera sola 10 días antes. Las
                anteriores al registro del contrato se generan a mano, si hace
                falta cobrarlas.
            </p>
            <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                {items.map((item) => {
                    const cancelled = item.charge?.status === 'cancelada';

                    return (
                        <li
                            key={item.startsOn}
                            className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm"
                        >
                            <div>
                                <p className="font-medium">
                                    {formatDate(item.startsOn)} –{' '}
                                    {formatDate(item.endsOn)}
                                </p>
                                {item.charge && (
                                    <Link
                                        href={showObligation(item.charge.id)}
                                        className="mt-0.5 inline-block font-mono text-xs text-muted-foreground underline underline-offset-2 hover:text-foreground"
                                    >
                                        {item.charge.code}
                                    </Link>
                                )}
                            </div>
                            <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                                {item.charge ? (
                                    <ObligationBadge
                                        status={item.charge.status}
                                        label={item.charge.statusLabel}
                                    />
                                ) : (
                                    <span className="text-xs text-muted-foreground">
                                        {item.amount > 0
                                            ? 'Por generar'
                                            : 'Sin costo'}
                                    </span>
                                )}
                                <span className="font-medium tabular-nums">
                                    {formatCurrency(item.amount, currency)}
                                </span>
                                {canPay &&
                                    item.charge &&
                                    item.charge.balance > 0 && (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <Link
                                                href={createPayment({
                                                    query: {
                                                        cuenta: String(
                                                            item.charge.id,
                                                        ),
                                                    },
                                                })}
                                            >
                                                <Banknote />
                                                Registrar pago
                                            </Link>
                                        </Button>
                                    )}
                                {canCharge &&
                                    item.amount > 0 &&
                                    (!item.charge || cancelled) && (
                                        <ActionButton
                                            variant="outline"
                                            action={charge(contract.id)}
                                            data={{ starts_on: item.startsOn }}
                                        >
                                            {cancelled
                                                ? 'Generar de nuevo'
                                                : 'Generar cobro'}
                                        </ActionButton>
                                    )}
                            </div>
                        </li>
                    );
                })}
            </ol>
        </div>
    );
}

function TermsTab({ contract }: { contract: MaintenanceContractDetail }) {
    return (
        <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {contract.terms.map((term) => (
                <li
                    key={term.id}
                    className="flex flex-wrap items-start justify-between gap-3 px-5 py-4 text-sm"
                >
                    <div>
                        <p className="flex flex-wrap items-center gap-2 font-medium">
                            {formatDate(term.startsOn)} –{' '}
                            {formatDate(term.endsOn)}
                            <Tag>
                                {term.number === 1
                                    ? 'Original'
                                    : `Renovación ${term.number - 1}`}
                            </Tag>
                        </p>
                        {term.notes && (
                            <p className="mt-1 whitespace-pre-line text-muted-foreground">
                                {term.notes}
                            </p>
                        )}
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {term.createdBy && `${term.createdBy}, `}
                            {formatDateTime(term.createdAt)}
                        </p>
                    </div>
                    <p className="text-right">
                        {term.price !== null && contract.currency && (
                            <span className="block font-medium tabular-nums">
                                {formatCurrency(term.price, contract.currency)}
                            </span>
                        )}
                        <span className="text-xs text-muted-foreground">
                            {term.periodLabel}
                        </span>
                    </p>
                </li>
            ))}
        </ol>
    );
}
