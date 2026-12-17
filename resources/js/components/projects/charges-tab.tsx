import { Link } from '@inertiajs/react';
import {
    Banknote,
    Link2,
    Pencil,
    Plus,
    ReceiptText,
    Trash2,
    Unlink,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { ObligationBadge } from '@/components/billing/billing-badges';
import { ConfirmAction } from '@/components/confirm-action';
import { ActionButton } from '@/components/records/action-button';
import { EntityDialog } from '@/components/records/entity-dialog';
import { KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatCurrency, formatDate, todayIsoDate } from '@/lib/format';
import { show as showObligation } from '@/routes/billing/obligations';
import { create as createPayment } from '@/routes/billing/payments';
import {
    charge,
    destroy,
    link,
    preset,
    store,
    update,
} from '@/routes/projects/milestones';
import type { Option, ProjectMilestone, ProjectPlan } from '@/types';

/** Igual que MilestoneService::PRESETS. */
const PRESETS = [
    { key: '50-50', label: '50 % anticipo y 50 % entrega' },
    { key: '40-30-30', label: '40 % anticipo, 30 % avance y 30 % entrega' },
    { key: '100', label: 'Un solo pago' },
];

/** Plan de cobros: lo previsto, lo generado y lo cobrado. */
export function ChargesTab({
    projectId,
    plan,
    kinds,
    linkable,
    canManage,
    canRegisterPayment,
}: {
    projectId: number;
    plan: ProjectPlan;
    kinds: Option[];
    /** Cuentas sueltas del cliente que se pueden sumar al plan. */
    linkable: Option[];
    canManage: boolean;
    canRegisterPayment: boolean;
}) {
    const money = (value: number) => formatCurrency(value, plan.currency);
    const full = plan.unplanned <= 0;

    const addButtons = canManage && !full && (
        <>
            {linkable.length > 0 && (
                <EntityDialog
                    trigger={
                        <Button variant="outline" size="sm">
                            <Link2 />
                            Vincular una cuenta
                        </Button>
                    }
                    title="Vincular una cuenta existente"
                    description={`Suma al plan una cuenta por cobrar que ya tenías, con los pagos que haya recibido. Quedan ${money(plan.unplanned)} por planificar.`}
                    submitLabel="Vincular cuenta"
                    form={link.form(projectId)}
                >
                    {(errors) => (
                        <div className="space-y-5">
                            <FormField
                                id="obligation_id"
                                label="Cuenta"
                                required
                                error={errors.obligation_id}
                            >
                                <OptionSelect
                                    name="obligation_id"
                                    items={linkable}
                                    defaultValue={
                                        linkable.length === 1
                                            ? linkable[0].value
                                            : undefined
                                    }
                                    placeholder="Selecciona una cuenta"
                                />
                            </FormField>
                            <FormField
                                id="kind"
                                label="Tipo de cobro"
                                required
                                error={errors.kind}
                            >
                                <OptionSelect
                                    name="kind"
                                    items={kinds}
                                    defaultValue="anticipo"
                                />
                            </FormField>
                            <RecordError errors={errors} />
                        </div>
                    )}
                </EntityDialog>
            )}
            <MilestoneDialog
                projectId={projectId}
                plan={plan}
                kinds={kinds}
                trigger={
                    <Button size="sm">
                        <Plus />
                        Agregar cobro
                    </Button>
                }
            />
        </>
    );

    return (
        <div className="space-y-5">
            <section
                aria-label="Resumen de cobros"
                className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
            >
                <KeyFact label="Presupuesto" value={money(plan.budget)} />
                <KeyFact
                    label="Cobrado"
                    value={money(plan.collected)}
                    hint="Pagos confirmados, menos reembolsos"
                />
                <KeyFact label="Falta cobrar" value={money(plan.pending)} />
                <KeyFact
                    label="Sin planificar"
                    value={money(plan.unplanned)}
                    hint={
                        full
                            ? 'El plan cubre todo el presupuesto'
                            : `El plan suma ${money(plan.planned)}`
                    }
                />
            </section>

            {plan.items.length === 0 ? (
                <TabEmptyState
                    icon={ReceiptText}
                    title="Sin plan de cobros"
                    text="Reparte el presupuesto en anticipos, etapas o entrega. Puedes empezar con un plan habitual y ajustarlo."
                    action={
                        canManage && (
                            <div className="flex flex-col items-center gap-4">
                                <div className="flex flex-wrap justify-center gap-2">
                                    {PRESETS.map((item) => (
                                        <ActionButton
                                            key={item.key}
                                            variant="outline"
                                            action={preset(projectId)}
                                            data={{ preset: item.key }}
                                        >
                                            {item.label}
                                        </ActionButton>
                                    ))}
                                </div>
                                <div className="flex flex-wrap justify-center gap-2">
                                    {addButtons}
                                </div>
                            </div>
                        )
                    }
                />
            ) : (
                <>
                    {addButtons && (
                        <div className="flex flex-wrap justify-end gap-2">
                            {addButtons}
                        </div>
                    )}
                    <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                        {plan.items.map((item) => (
                            <MilestoneRow
                                key={item.id}
                                projectId={projectId}
                                plan={plan}
                                kinds={kinds}
                                item={item}
                                canManage={canManage}
                                canRegisterPayment={canRegisterPayment}
                            />
                        ))}
                    </ul>
                </>
            )}
        </div>
    );
}

function MilestoneRow({
    projectId,
    plan,
    kinds,
    item,
    canManage,
    canRegisterPayment,
}: {
    projectId: number;
    plan: ProjectPlan;
    kinds: Option[];
    item: ProjectMilestone;
    canManage: boolean;
    canRegisterPayment: boolean;
}) {
    const { obligation } = item;
    const cancelled = obligation?.status === 'cancelada';
    const billed = obligation !== null && !cancelled;
    const ids = { project: projectId, milestone: item.id };
    const money = (value: number) => formatCurrency(value, plan.currency);

    return (
        <li className="flex flex-col gap-3 px-5 py-4 text-sm lg:flex-row lg:items-center lg:justify-between">
            <div className="min-w-0">
                <p className="font-medium">{item.name}</p>
                <p className="mt-0.5 text-xs text-muted-foreground">
                    {item.kindLabel}
                    {item.dueOn &&
                        ` · ${obligation ? 'vence' : 'previsto para'} el ${formatDate(item.dueOn)}`}
                    {obligation && (
                        <>
                            {' · '}
                            <Link
                                href={showObligation(obligation.id)}
                                className="font-mono underline underline-offset-2 hover:text-foreground"
                            >
                                {obligation.code}
                            </Link>
                        </>
                    )}
                </p>
            </div>

            <div className="flex flex-wrap items-center gap-x-4 gap-y-3 lg:justify-end">
                {obligation ? (
                    <ObligationBadge
                        status={obligation.status}
                        label={obligation.statusLabel}
                    />
                ) : (
                    <span className="text-xs text-muted-foreground">
                        Por generar
                    </span>
                )}
                <div className="text-right tabular-nums">
                    <p
                        className={
                            cancelled
                                ? 'text-muted-foreground line-through'
                                : 'font-medium'
                        }
                    >
                        {money(item.amount)}
                    </p>
                    {billed &&
                        obligation.balance > 0 &&
                        obligation.balance < obligation.amount && (
                            <p className="text-xs text-muted-foreground">
                                faltan {money(obligation.balance)}
                            </p>
                        )}
                </div>
                <div className="flex flex-wrap gap-1">
                    {billed && obligation.balance > 0 && canRegisterPayment && (
                        <Button variant="outline" size="sm" asChild>
                            <Link
                                href={createPayment({
                                    query: { cuenta: String(obligation.id) },
                                })}
                            >
                                <Banknote />
                                Registrar pago
                            </Link>
                        </Button>
                    )}
                    {canManage && !billed && (
                        <EntityDialog
                            trigger={
                                <Button variant="outline" size="sm">
                                    <ReceiptText />
                                    {cancelled
                                        ? 'Generar de nuevo'
                                        : 'Generar cobro'}
                                </Button>
                            }
                            title={`Generar cobro: ${item.name}`}
                            description={`Crea una cuenta por cobrar de ${money(item.amount)}. Desde ahí registras el pago o le envías una proforma al cliente.`}
                            submitLabel="Generar cobro"
                            form={charge.form(ids)}
                        >
                            {(errors) => (
                                <div className="space-y-4">
                                    <FormField
                                        id="due_on"
                                        label="Vence el"
                                        required
                                        error={errors.due_on}
                                    >
                                        <Input
                                            id="due_on"
                                            name="due_on"
                                            type="date"
                                            min={todayIsoDate()}
                                            defaultValue={
                                                item.dueOn &&
                                                item.dueOn >= todayIsoDate()
                                                    ? item.dueOn
                                                    : undefined
                                            }
                                            required
                                        />
                                    </FormField>
                                    <RecordError errors={errors} />
                                </div>
                            )}
                        </EntityDialog>
                    )}
                    {canManage && !obligation && (
                        <MilestoneDialog
                            projectId={projectId}
                            plan={plan}
                            kinds={kinds}
                            item={item}
                            trigger={
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    aria-label={`Editar ${item.name}`}
                                >
                                    <Pencil />
                                </Button>
                            }
                        />
                    )}
                    {canManage && (!billed || item.linked) && (
                        <ConfirmAction
                            trigger={
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    aria-label={`${item.linked ? 'Desvincular' : 'Quitar'} ${item.name}`}
                                >
                                    {item.linked ? <Unlink /> : <Trash2 />}
                                </Button>
                            }
                            title={
                                item.linked
                                    ? 'Desvincular la cuenta'
                                    : 'Quitar del plan'
                            }
                            description={
                                item.linked
                                    ? `${obligation?.code} dejará de contar para este proyecto. La cuenta y sus pagos no cambian.`
                                    : `“${item.name}” dejará de aparecer en el plan. Queda en el historial del proyecto.`
                            }
                            confirmLabel={
                                item.linked ? 'Desvincular' : 'Quitar'
                            }
                            form={destroy.form(ids)}
                            destructive
                        />
                    )}
                </div>
            </div>
        </li>
    );
}

function MilestoneDialog({
    projectId,
    plan,
    kinds,
    item,
    trigger,
}: {
    projectId: number;
    plan: ProjectPlan;
    kinds: Option[];
    item?: ProjectMilestone;
    trigger: ReactNode;
}) {
    const available = plan.unplanned + (item?.amount ?? 0);

    return (
        <EntityDialog
            trigger={trigger}
            title={item ? 'Editar cobro' : 'Agregar cobro'}
            description={`Como máximo ${formatCurrency(available, plan.currency)}, lo que queda del presupuesto.`}
            submitLabel={item ? 'Guardar cambios' : 'Agregar al plan'}
            form={
                item
                    ? update.form({ project: projectId, milestone: item.id })
                    : store.form(projectId)
            }
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Concepto"
                        required
                        error={errors.name}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={item?.name}
                            maxLength={120}
                            required
                        />
                    </FormField>
                    <FormField
                        id="kind"
                        label="Tipo de cobro"
                        required
                        error={errors.kind}
                        className="sm:col-span-2"
                    >
                        <OptionSelect
                            name="kind"
                            items={kinds}
                            defaultValue={item?.kind}
                            placeholder="Selecciona un tipo"
                        />
                    </FormField>
                    <FormField
                        id="amount"
                        label={`Importe (${plan.currency})`}
                        required
                        error={errors.amount}
                    >
                        <Input
                            id="amount"
                            name="amount"
                            type="number"
                            inputMode="decimal"
                            min="0.01"
                            max={available.toFixed(2)}
                            step="0.01"
                            defaultValue={item?.amount}
                            required
                        />
                    </FormField>
                    <FormField
                        id="due_on"
                        label="Fecha prevista"
                        error={errors.due_on}
                    >
                        <Input
                            id="due_on"
                            name="due_on"
                            type="date"
                            defaultValue={item?.dueOn ?? ''}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}
