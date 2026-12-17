import { Link } from '@inertiajs/react';
import { Ban, CircleCheck, CircleX, Pencil, Undo2, Wallet } from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import PasswordInput from '@/components/password-input';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { ReasonField } from '@/components/records/reason-field';
import { RecordError } from '@/components/records/record-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatCurrency, formatDate, todayIsoDate } from '@/lib/format';
import {
    confirm,
    credit,
    edit,
    refund,
    reject,
    voidMethod,
} from '@/routes/billing/payments';
import type {
    ObligationItem,
    PaymentDetail,
    PaymentMethodOption,
} from '@/types';
import type { Allocations } from './allocation-fields';
import { AllocationFields } from './allocation-fields';
import { OptionSelect } from '@/components/records/option-select';

export type PaymentAbilities = {
    update: boolean;
    confirm: boolean;
    void: boolean;
    refund: boolean;
    applyCredit: boolean;
    attach: boolean;
    receipt: boolean;
    invoice: boolean;
};

/** Operaciones según el estado y el rol. Laravel vuelve a validarlas. */
export function PaymentActions({
    payment,
    openObligations,
    methods,
    submissionId,
    can,
}: {
    payment: PaymentDetail;
    openObligations: ObligationItem[];
    methods: PaymentMethodOption[];
    submissionId: string;
    can: PaymentAbilities;
}) {
    const amount = formatCurrency(payment.amount, payment.currency);

    return (
        <div className="flex shrink-0 flex-wrap gap-2">
            {can.confirm && (
                <ConfirmAction
                    trigger={
                        <Button>
                            <CircleCheck />
                            Confirmar pago
                        </Button>
                    }
                    title="Confirmar pago"
                    description={`Confirma solo si comprobaste que los ${amount} llegaron (${payment.method}${payment.reference ? `, ref. ${payment.reference}` : ''}, ${formatDate(payment.paidOn)}). Contará como ingreso y después no se podrá editar.`}
                    confirmLabel="Sí, el dinero llegó"
                    form={confirm.form(payment.id)}
                />
            )}

            {can.applyCredit && openObligations.length > 0 && (
                <EntityDialog
                    trigger={
                        <Button>
                            <Wallet />
                            Aplicar saldo a favor
                        </Button>
                    }
                    title="Aplicar saldo a favor"
                    description={`Hay ${formatCurrency(payment.credit, payment.currency)} disponibles de este pago.`}
                    submitLabel="Aplicar saldo"
                    form={credit.form(payment.id)}
                >
                    {(errors) => (
                        <CreditFields
                            payment={payment}
                            obligations={openObligations}
                            errors={errors}
                        />
                    )}
                </EntityDialog>
            )}

            {can.update && (
                <Button variant="outline" asChild>
                    <Link href={edit(payment.id)}>
                        <Pencil />
                        Corregir
                    </Link>
                </Button>
            )}

            {can.confirm && (
                <ConfirmAction
                    trigger={
                        <Button
                            variant="ghost"
                            className="text-destructive-foreground hover:bg-destructive/10"
                        >
                            <CircleX />
                            Rechazar
                        </Button>
                    }
                    title="Rechazar pago"
                    description="Úsalo si no se pudo comprobar que el dinero llegó. El registro se conserva y no cuenta como ingreso."
                    confirmLabel="Rechazar pago"
                    form={reject.form(payment.id)}
                    destructive
                >
                    {(errors) => <ReasonField errors={errors} />}
                </ConfirmAction>
            )}

            {can.refund && (
                <EntityDialog
                    trigger={
                        <Button variant="outline">
                            <Undo2 />
                            Reembolsar
                        </Button>
                    }
                    title="Registrar reembolso"
                    description="Anota dinero que ya devolviste al cliente. El sistema no hace la transferencia."
                    submitLabel="Registrar reembolso"
                    form={refund.form(payment.id)}
                >
                    {(errors) => (
                        <RefundFields
                            payment={payment}
                            methods={methods}
                            submissionId={submissionId}
                            errors={errors}
                        />
                    )}
                </EntityDialog>
            )}

            {can.void && (
                <ConfirmAction
                    trigger={
                        <Button
                            variant="ghost"
                            className="text-destructive-foreground hover:bg-destructive/10"
                        >
                            <Ban />
                            Anular
                        </Button>
                    }
                    title="Anular pago"
                    description="Solo si se confirmó por error y el dinero nunca llegó: deja de contar como ingreso y las cuentas vuelven a deberse. Si lo recibiste y lo devolviste, registra un reembolso."
                    confirmLabel="Anular definitivamente"
                    form={voidMethod.form(payment.id)}
                    destructive
                >
                    {(errors) => (
                        <div className="space-y-4">
                            <ReasonField errors={errors} />
                            <PasswordField errors={errors} />
                        </div>
                    )}
                </ConfirmAction>
            )}
        </div>
    );
}

function CreditFields({
    payment,
    obligations,
    errors,
}: {
    payment: PaymentDetail;
    obligations: ObligationItem[];
    errors: Record<string, string>;
}) {
    const [values, setValues] = useState<Allocations>({});

    return (
        <>
            <AllocationFields
                obligations={obligations}
                values={values}
                onChange={setValues}
                available={payment.credit}
                currency={payment.currency}
                errors={errors}
            />
            <RecordError errors={errors} />
        </>
    );
}

function RefundFields({
    payment,
    methods,
    submissionId,
    errors,
}: {
    payment: PaymentDetail;
    methods: PaymentMethodOption[];
    submissionId: string;
    errors: Record<string, string>;
}) {
    // Solo se devuelve lo que queda de cada concepto.
    const sources = [
        ...payment.allocations
            .filter((item) => item.net > 0)
            .map((item) => ({
                value: String(item.id),
                name: `${item.code} · ${item.concept}`,
                max: item.net,
            })),
        ...(payment.credit > 0
            ? [
                  {
                      value: 'credito',
                      name: 'Saldo a favor',
                      max: payment.credit,
                  },
              ]
            : []),
    ];
    const [source, setSource] = useState(
        sources.length === 1 ? sources[0].value : '',
    );
    const selected = sources.find((item) => item.value === source);
    const isCredit = source === 'credito';

    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <input type="hidden" name="submission_id" value={submissionId} />
            <FormField
                id="allocation_id"
                label="De dónde se devuelve"
                required
                error={errors.allocation_id}
                className="sm:col-span-2"
                hint={
                    selected && !isCredit
                        ? 'El cliente volverá a deber ese importe en la cuenta.'
                        : undefined
                }
            >
                <OptionSelect
                    name="allocation_id"
                    items={sources.map((item) => ({
                        value: item.value,
                        label: `${item.name} (${formatCurrency(item.max, payment.currency)})`,
                    }))}
                    value={source}
                    onValueChange={setSource}
                    placeholder="Selecciona la cuenta o el saldo"
                />
            </FormField>
            <FormField
                id="amount"
                label={`Importe (${payment.currency})`}
                required
                error={errors.amount}
                hint={
                    selected &&
                    `Como máximo ${formatCurrency(selected.max, payment.currency)}.`
                }
            >
                <Input
                    id="amount"
                    name="amount"
                    type="number"
                    inputMode="decimal"
                    min="0.01"
                    max={selected?.max}
                    step="0.01"
                    required
                />
            </FormField>
            <FormField
                id="refunded_on"
                label="Fecha del reembolso"
                required
                error={errors.refunded_on}
            >
                <Input
                    id="refunded_on"
                    name="refunded_on"
                    type="date"
                    min={payment.paidOn}
                    max={todayIsoDate()}
                    defaultValue={todayIsoDate()}
                    required
                />
            </FormField>
            <FormField
                id="payment_method_id"
                label="Cómo se devolvió"
                required
                error={errors.payment_method_id}
            >
                <OptionSelect
                    name="payment_method_id"
                    items={methods}
                    placeholder="Selecciona un método"
                />
            </FormField>
            <FormField
                id="reference"
                label="Referencia"
                error={errors.reference}
            >
                <Input id="reference" name="reference" maxLength={100} />
            </FormField>
            <div className="space-y-5 sm:col-span-2">
                <ReasonField errors={errors} />
                <PasswordField errors={errors} />
                <RecordError errors={errors} />
            </div>
        </div>
    );
}

function PasswordField({ errors }: { errors: Record<string, string> }) {
    return (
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
    );
}
