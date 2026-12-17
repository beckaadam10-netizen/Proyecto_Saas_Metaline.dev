import { Form, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { FormField } from '@/components/records/form-field';
import { FormSection } from '@/components/records/form-section';
import { RecordError } from '@/components/records/record-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { todayIsoDate } from '@/lib/format';
import { create, index, show, store, update } from '@/routes/billing/payments';
import type {
    ObligationItem,
    Option,
    PaymentFormValues,
    PaymentMethodOption,
} from '@/types';
import type { Allocations } from './allocation-fields';
import { AllocationFields } from './allocation-fields';
import { OptionSelect } from '@/components/records/option-select';
import { ReceiptField } from './file-field';

export type PaymentFormData = {
    clients: Option[];
    client: { id: number; name: string } | null;
    obligations: ObligationItem[];
    methods: PaymentMethodOption[];
    options: { serviceTypes: Option[]; currencies: Option[] };
};

/**
 * Registro o corrección de un pago pendiente, con su distribución entre las
 * cuentas del cliente.
 */
export function PaymentForm({
    clients,
    client,
    obligations,
    methods,
    options,
    payment,
    selectedObligation,
    submissionId,
}: PaymentFormData & {
    payment?: PaymentFormValues;
    /** Cuenta desde la que se abrió el formulario. */
    selectedObligation?: number | null;
    /** Evita duplicar el pago si el formulario se envía dos veces. */
    submissionId?: string;
}) {
    const start = obligations.find((item) => item.id === selectedObligation);

    const [currency, setCurrency] = useState(
        payment?.currency ?? start?.currency ?? 'BOB',
    );
    const [amount, setAmount] = useState(
        payment?.amount ?? start?.balance.toFixed(2) ?? '',
    );
    const [methodId, setMethodId] = useState(payment?.payment_method_id ?? '');
    const [allocations, setAllocations] = useState<Allocations>(
        payment?.allocations ??
            (start ? { [start.id]: start.balance.toFixed(2) } : {}),
    );
    // Mientras no se toque el reparto, la cuenta de origen sigue al monto.
    const [following, setFollowing] = useState(
        start !== undefined && payment === undefined,
    );

    const changeAmount = (value: string) => {
        setAmount(value);

        if (following && start) {
            setAllocations(
                Number(value) > 0
                    ? {
                          [start.id]: Math.min(
                              Number(value),
                              start.balance,
                          ).toFixed(2),
                      }
                    : {},
            );
        }
    };

    const changeClient = (id: string) => {
        setAllocations({});
        setFollowing(false);
        router.get(
            create.url({ query: { cliente: id } }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['client', 'obligations'],
            },
        );
    };

    const method = methods.find((item) => item.value === methodId);
    const payable = obligations.filter((item) => item.currency === currency);
    const hidden = obligations.length - payable.length;
    const dropped =
        payment !== undefined &&
        Object.keys(payment.allocations).some(
            (id) => !obligations.some((item) => item.id === Number(id)),
        );

    return (
        <Form
            {...(payment ? update.form(payment.id) : store.form())}
            className="rounded-xl border border-border bg-card p-5 md:p-8"
            options={{ preserveScroll: true }}
        >
            {({ processing, errors }) => (
                <>
                    <FormSection
                        title="Pago"
                        description="Los datos tal como figuran en el comprobante del cliente."
                    >
                        <div className="grid gap-5 sm:grid-cols-2">
                            {payment ? (
                                <div className="text-sm sm:col-span-2">
                                    <p className="text-xs text-muted-foreground">
                                        Cliente
                                    </p>
                                    <p className="mt-1 font-medium">
                                        {client?.name}
                                    </p>
                                </div>
                            ) : (
                                <FormField
                                    id="client_id"
                                    label="Cliente"
                                    required
                                    error={errors.client_id}
                                    className="sm:col-span-2"
                                >
                                    <OptionSelect
                                        name="client_id"
                                        items={clients}
                                        value={client ? String(client.id) : ''}
                                        onValueChange={(id) => {
                                            // Radix avisa con '' al rearmar el campo.
                                            if (id) {
                                                changeClient(id);
                                            }
                                        }}
                                        placeholder="Selecciona un cliente"
                                    />
                                </FormField>
                            )}
                            <FormField
                                id="amount"
                                label="Monto"
                                required
                                error={errors.amount}
                            >
                                <Input
                                    id="amount"
                                    name="amount"
                                    type="number"
                                    inputMode="decimal"
                                    min="0.01"
                                    step="0.01"
                                    value={amount}
                                    onChange={(event) =>
                                        changeAmount(event.target.value)
                                    }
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
                                    value={currency}
                                    onValueChange={setCurrency}
                                />
                            </FormField>
                            <FormField
                                id="payment_method_id"
                                label="Método de pago"
                                required
                                error={errors.payment_method_id}
                            >
                                <OptionSelect
                                    name="payment_method_id"
                                    items={methods}
                                    value={methodId}
                                    onValueChange={setMethodId}
                                    placeholder="Selecciona un método"
                                />
                            </FormField>
                            <FormField
                                id="paid_on"
                                label="Fecha de pago"
                                required
                                error={errors.paid_on}
                            >
                                <Input
                                    id="paid_on"
                                    name="paid_on"
                                    type="date"
                                    max={todayIsoDate()}
                                    defaultValue={
                                        payment?.paid_on ?? todayIsoDate()
                                    }
                                    required
                                />
                            </FormField>
                            <FormField
                                id="reference"
                                label="Número de operación o referencia"
                                required={method?.requiresReference}
                                error={errors.reference}
                                className="sm:col-span-2"
                                hint={
                                    method?.requiresReference
                                        ? 'Obligatoria con este método.'
                                        : undefined
                                }
                            >
                                <Input
                                    id="reference"
                                    name="reference"
                                    defaultValue={payment?.reference}
                                    maxLength={100}
                                    required={method?.requiresReference}
                                />
                            </FormField>
                        </div>
                    </FormSection>

                    <FormSection
                        title="A qué se aplica"
                        description="Puedes cubrir varias cuentas, o solo una parte. Lo que no apliques queda como saldo a favor del cliente."
                    >
                        {dropped && (
                            <p className="mb-3 text-sm text-muted-foreground">
                                Una de las cuentas de este pago ya no tiene
                                saldo: al guardar se quitará de la distribución.
                            </p>
                        )}
                        {!client ? (
                            <p className="text-sm text-muted-foreground">
                                Selecciona un cliente para ver sus cuentas
                                pendientes.
                            </p>
                        ) : payable.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {hidden > 0
                                    ? `El cliente no tiene cuentas pendientes en ${currency}.`
                                    : 'El cliente no tiene cuentas pendientes.'}{' '}
                                El pago quedará completo como saldo a favor.
                            </p>
                        ) : (
                            <AllocationFields
                                obligations={payable}
                                values={allocations}
                                onChange={(next) => {
                                    setFollowing(false);
                                    setAllocations(next);
                                }}
                                available={Number(amount || 0)}
                                currency={currency}
                                errors={errors as Record<string, string>}
                            />
                        )}
                        {hidden > 0 && payable.length > 0 && (
                            <p className="mt-3 text-xs text-muted-foreground">
                                {hidden === 1
                                    ? 'Hay 1 cuenta en otra moneda, que no se muestra.'
                                    : `Hay ${hidden} cuentas en otra moneda, que no se muestran.`}
                            </p>
                        )}
                    </FormSection>

                    <FormSection title="Detalle">
                        <div className="grid gap-5 sm:grid-cols-2">
                            {!payment && (
                                <div className="sm:col-span-2">
                                    <ReceiptField error={errors.file} />
                                </div>
                            )}
                            <FormField
                                id="concept"
                                label="Concepto"
                                required
                                error={errors.concept}
                            >
                                <Input
                                    id="concept"
                                    name="concept"
                                    defaultValue={
                                        payment?.concept ?? start?.concept
                                    }
                                    maxLength={150}
                                    required
                                />
                            </FormField>
                            <FormField
                                id="service_type"
                                label="Tipo de servicio"
                                required
                                error={errors.service_type}
                            >
                                <OptionSelect
                                    name="service_type"
                                    items={options.serviceTypes}
                                    defaultValue={
                                        payment?.service_type ??
                                        start?.serviceType
                                    }
                                    placeholder="Selecciona el servicio"
                                />
                            </FormField>
                            <FormField
                                id="description"
                                label="Descripción"
                                error={errors.description}
                                className="sm:col-span-2"
                            >
                                <Textarea
                                    id="description"
                                    name="description"
                                    defaultValue={payment?.description}
                                    rows={2}
                                    maxLength={500}
                                />
                            </FormField>
                            <FormField
                                id="notes"
                                label="Observaciones internas"
                                error={errors.notes}
                                className="sm:col-span-2"
                            >
                                <Textarea
                                    id="notes"
                                    name="notes"
                                    defaultValue={payment?.notes}
                                    rows={2}
                                    maxLength={1000}
                                />
                            </FormField>
                        </div>
                    </FormSection>

                    <RecordError errors={errors as Record<string, string>} />
                    <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                        <Button variant="outline" asChild>
                            <Link href={payment ? show(payment.id) : index()}>
                                Volver
                            </Link>
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            {payment ? 'Guardar corrección' : 'Registrar pago'}
                        </Button>
                    </div>

                    {submissionId && (
                        <input
                            type="hidden"
                            name="submission_id"
                            value={submissionId}
                        />
                    )}
                    <FocusFirstError errors={errors} />
                </>
            )}
        </Form>
    );
}
