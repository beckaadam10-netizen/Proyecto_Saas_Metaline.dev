import { Head, setLayoutProps } from '@inertiajs/react';
import {
    Ban,
    History,
    LayoutList,
    Pencil,
    Receipt,
    RefreshCw,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { CostBadge } from '@/components/infrastructure/cost-badges';
import { CostDialog } from '@/components/infrastructure/cost-dialog';
import { COST_EVENTS } from '@/components/infrastructure/history-events';
import PasswordInput from '@/components/password-input';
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
import {
    formatCurrency,
    formatDate,
    formatDateTime,
    todayIsoDate,
} from '@/lib/format';
import {
    destroy,
    index,
    pay,
    show,
    status,
} from '@/routes/infrastructure/costs';
import { voidMethod as voidPayment } from '@/routes/infrastructure/costs/payments';
import type {
    CostFormOptions,
    CostStatus,
    HistoryEntry,
    InfrastructureCostDetail,
    Option,
} from '@/types';

type Props = {
    cost: InfrastructureCostDetail;
    history: HistoryEntry[];
    statuses: Option<CostStatus>[];
    form: CostFormOptions;
    can: { pay: boolean; delete: boolean };
};

export default function CostsShow({
    cost,
    history,
    statuses,
    form,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Costos de infraestructura', href: index() },
            { title: cost.name, href: show(cost.id) },
        ],
    });

    const lastPayment = cost.payments.find((item) => item.voidedAt === null);

    return (
        <>
            <Head title={cost.name} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {cost.categoryLabel}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                            {cost.name}
                        </h1>
                        {cost.provider && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                {cost.provider}
                            </p>
                        )}
                        <div className="mt-2">
                            <CostBadge
                                status={cost.status}
                                label={cost.statusLabel}
                            />
                        </div>
                    </div>
                    <div className="flex shrink-0 flex-wrap gap-2">
                        {can.pay && <PayAction cost={cost} options={form} />}
                        <StatusAction
                            key={cost.status}
                            cost={cost}
                            statuses={statuses}
                        />
                        <CostDialog
                            key={cost.nextDueOn}
                            options={form}
                            cost={cost}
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
                                title="Eliminar costo"
                                description="Solo para corregir uno registrado por error. Si ya no se paga, cámbialo a Finalizado."
                                confirmLabel="Eliminar"
                                form={destroy.form(cost.id)}
                                destructive
                            />
                        )}
                    </div>
                </header>

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Estimado por pago"
                        value={formatCurrency(cost.amount, cost.currency)}
                        hint={cost.cycleLabel}
                    />
                    <KeyFact
                        label="Equivale al mes"
                        value={
                            cost.monthlyAmount === null
                                ? null
                                : formatCurrency(
                                      cost.monthlyAmount,
                                      cost.currency,
                                  )
                        }
                        hint={
                            cost.monthlyAmount === null
                                ? 'Es un pago único'
                                : undefined
                        }
                    />
                    <KeyFact
                        label="Próximo pago"
                        value={cost.nextDueOn && formatDate(cost.nextDueOn)}
                        hint={
                            cost.dueState === 'vencido'
                                ? 'Pago pendiente'
                                : cost.dueState === 'por_vencer'
                                  ? 'Vence pronto'
                                  : undefined
                        }
                    />
                    <KeyFact
                        label="Último pago"
                        value={
                            lastPayment &&
                            formatCurrency(
                                lastPayment.amount,
                                lastPayment.currency,
                            )
                        }
                        hint={lastPayment && formatDate(lastPayment.paidOn)}
                    />
                </section>

                <DetailTabs
                    label="Secciones del costo"
                    tabs={[
                        {
                            key: 'pagos',
                            label: 'Pagos',
                            icon: Receipt,
                            count: cost.payments.length,
                            content: <PaymentsTab cost={cost} />,
                        },
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        ['Proveedor', cost.provider],
                                        ['Servidor', cost.server],
                                        ['Instalación', cost.installation],
                                        ['Producto SaaS', cost.product],
                                        [
                                            'Observaciones',
                                            cost.notes && (
                                                <span className="whitespace-pre-line">
                                                    {cost.notes}
                                                </span>
                                            ),
                                        ],
                                        [
                                            'Registrado por',
                                            cost.createdBy &&
                                                `${cost.createdBy}${cost.createdAt ? `, ${formatDateTime(cost.createdAt)}` : ''}`,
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
                                    events={COST_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio del costo."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function PaymentsTab({ cost }: { cost: InfrastructureCostDetail }) {
    if (cost.payments.length === 0) {
        return (
            <TabEmptyState
                icon={Receipt}
                title="Sin pagos registrados"
                text="Lo estimado no cuenta como gasto real hasta que registres el pago."
            />
        );
    }

    return (
        <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {cost.payments.map((item) => (
                <li
                    key={item.id}
                    className="flex flex-wrap items-start justify-between gap-3 px-5 py-4 text-sm"
                >
                    <div className="min-w-0">
                        <p
                            className={
                                item.voidedAt
                                    ? 'font-medium text-muted-foreground line-through'
                                    : 'font-medium'
                            }
                        >
                            {formatCurrency(item.amount, item.currency)}
                        </p>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {[
                                `Pagado el ${formatDate(item.paidOn)}`,
                                item.dueOn &&
                                    `vencía el ${formatDate(item.dueOn)}`,
                                item.reference && `ref. ${item.reference}`,
                                item.createdBy,
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                        {item.notes && <p className="mt-1.5">{item.notes}</p>}
                        {item.voidedAt && (
                            <p className="mt-1.5 text-xs text-destructive-foreground">
                                Anulado el {formatDateTime(item.voidedAt)} por{' '}
                                {item.voidedBy ?? '—'}: {item.voidReason}
                            </p>
                        )}
                    </div>
                    {!item.voidedAt && (
                        <ConfirmAction
                            trigger={
                                <Button variant="ghost" size="sm">
                                    <Ban />
                                    Anular
                                </Button>
                            }
                            title="Anular pago"
                            description="El pago queda en el historial como anulado y deja de sumar. Ese vencimiento vuelve a estar pendiente."
                            confirmLabel="Anular pago"
                            form={voidPayment.form({
                                cost: cost.id,
                                payment: item.id,
                            })}
                            destructive
                        >
                            {(errors) => (
                                <div className="space-y-4">
                                    <FormField
                                        id="reason"
                                        label="Motivo"
                                        required
                                        error={errors.reason}
                                    >
                                        <Textarea
                                            id="reason"
                                            name="reason"
                                            rows={2}
                                            maxLength={230}
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        id="password"
                                        label="Tu contraseña"
                                        required
                                        error={errors.password}
                                    >
                                        <PasswordInput
                                            id="password"
                                            name="password"
                                            autoComplete="current-password"
                                            required
                                        />
                                    </FormField>
                                </div>
                            )}
                        </ConfirmAction>
                    )}
                </li>
            ))}
        </ol>
    );
}

function PayAction({
    cost,
    options,
}: {
    cost: InfrastructureCostDetail;
    options: CostFormOptions;
}) {
    return (
        <EntityDialog
            trigger={
                <Button>
                    <Receipt />
                    Registrar pago
                </Button>
            }
            title="Registrar pago"
            description={
                cost.nextDueOn
                    ? `Cubre el vencimiento del ${formatDate(cost.nextDueOn)}. Anota lo que de verdad se pagó.`
                    : 'Anota lo que de verdad se pagó al proveedor.'
            }
            submitLabel="Registrar"
            form={pay.form(cost.id)}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="amount"
                        label="Importe pagado"
                        required
                        error={errors.amount}
                    >
                        <Input
                            id="amount"
                            name="amount"
                            type="number"
                            min="0.01"
                            step="0.01"
                            inputMode="decimal"
                            defaultValue={cost.amount}
                            required
                        />
                    </FormField>
                    <FormField
                        id="currency"
                        label="Moneda"
                        required
                        error={errors.currency}
                    >
                        <OptionSelect
                            name="currency"
                            items={options.currencies}
                            defaultValue={cost.currency}
                        />
                    </FormField>
                    <FormField
                        id="paid_on"
                        label="Pagado el"
                        required
                        error={errors.paid_on}
                    >
                        <Input
                            id="paid_on"
                            name="paid_on"
                            type="date"
                            max={todayIsoDate()}
                            defaultValue={todayIsoDate()}
                            required
                        />
                    </FormField>
                    <FormField
                        id="reference"
                        label="Referencia"
                        error={errors.reference}
                        hint="Número de factura o transacción."
                    >
                        <Input
                            id="reference"
                            name="reference"
                            maxLength={80}
                            autoComplete="off"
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
                            maxLength={255}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

function StatusAction({
    cost,
    statuses,
}: {
    cost: InfrastructureCostDetail;
    statuses: Option<CostStatus>[];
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
            title="Cambiar estado del costo"
            description={`Estado actual: ${cost.statusLabel}. Solo los activos cuentan en lo estimado. No cancela nada con el proveedor.`}
            confirmLabel="Cambiar estado"
            form={status.form(cost.id)}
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
                                (item) => item.value !== cost.status,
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
