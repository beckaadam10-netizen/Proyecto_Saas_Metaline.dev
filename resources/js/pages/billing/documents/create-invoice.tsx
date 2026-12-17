import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { InvoiceFileField } from '@/components/billing/file-field';
import { OptionSelect } from '@/components/billing/option-select';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { FormField } from '@/components/records/form-field';
import { FormSection } from '@/components/records/form-section';
import { Notice } from '@/components/records/notice';
import { PageHeader } from '@/components/records/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatCurrency, todayIsoDate } from '@/lib/format';
import { index as billing } from '@/routes/billing';
import { index } from '@/routes/billing/documents';
import { create, store } from '@/routes/billing/documents/invoices';
import type { Option } from '@/types';

type Props = {
    clients: Option[];
    selectedClient: string | null;
    /** Cuenta o pago desde el que se abrió. */
    source: {
        field: 'obligation_id' | 'payment_id';
        id: number;
        code: string;
        concept: string;
        currency: string;
        amount: string;
    } | null;
    options: { currencies: Option[] };
};

const AMOUNTS = [
    { key: 'subtotal', label: 'Subtotal', required: true },
    { key: 'discount', label: 'Descuento', required: false },
    { key: 'tax', label: 'Impuestos añadidos', required: false },
] as const;

export default function InvoicesCreate({
    clients,
    selectedClient,
    source,
    options,
}: Props) {
    const [currency, setCurrency] = useState(source?.currency ?? 'BOB');
    const [issuedOn, setIssuedOn] = useState(todayIsoDate());
    const [amounts, setAmounts] = useState({
        subtotal: source?.amount ?? '',
        discount: '',
        tax: '',
    });
    const total =
        Math.round(
            (Number(amounts.subtotal || 0) -
                Number(amounts.discount || 0) +
                Number(amounts.tax || 0)) *
                100,
        ) / 100;

    return (
        <>
            <Head title="Registrar factura" />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pagos y facturación"
                    title="Registrar factura"
                    description={
                        source
                            ? `Quedará asociada a ${source.code}.`
                            : 'Para asociarla a una cuenta o a un pago, regístrala desde su ficha.'
                    }
                />
                <Notice>
                    El sistema no emite facturas fiscales. Copia aquí los datos
                    de una factura que ya emitiste por tu vía habitual.
                </Notice>

                <Form
                    {...store.form()}
                    className="rounded-xl border border-border bg-card p-5 md:p-8"
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <>
                            <FormSection
                                title="Factura"
                                description="El número y la serie, tal como figuran en la factura."
                            >
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <FormField
                                        id="client_id"
                                        label="Cliente"
                                        required
                                        error={
                                            errors.client_id ??
                                            errors.obligation_id ??
                                            errors.payment_id
                                        }
                                        className="sm:col-span-2"
                                    >
                                        <OptionSelect
                                            name="client_id"
                                            items={
                                                source
                                                    ? clients.filter(
                                                          (client) =>
                                                              client.value ===
                                                              selectedClient,
                                                      )
                                                    : clients
                                            }
                                            defaultValue={
                                                selectedClient ?? undefined
                                            }
                                            placeholder="Selecciona un cliente"
                                        />
                                    </FormField>
                                    <FormField
                                        id="fiscal_number"
                                        label="Número de factura"
                                        required
                                        error={errors.fiscal_number}
                                    >
                                        <Input
                                            id="fiscal_number"
                                            name="fiscal_number"
                                            maxLength={40}
                                            required
                                            autoComplete="off"
                                        />
                                    </FormField>
                                    <FormField
                                        id="fiscal_series"
                                        label="Serie"
                                        error={errors.fiscal_series}
                                        hint="Solo si la factura tiene una."
                                    >
                                        <Input
                                            id="fiscal_series"
                                            name="fiscal_series"
                                            maxLength={20}
                                            autoComplete="off"
                                        />
                                    </FormField>
                                    <FormField
                                        id="issued_on"
                                        label="Fecha de emisión"
                                        required
                                        error={errors.issued_on}
                                    >
                                        <Input
                                            id="issued_on"
                                            name="issued_on"
                                            type="date"
                                            value={issuedOn}
                                            onChange={(event) =>
                                                setIssuedOn(event.target.value)
                                            }
                                            max={todayIsoDate()}
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        id="due_on"
                                        label="Fecha de vencimiento"
                                        error={errors.due_on}
                                    >
                                        <Input
                                            id="due_on"
                                            name="due_on"
                                            type="date"
                                            min={issuedOn}
                                        />
                                    </FormField>
                                    <FormField
                                        id="concept"
                                        label="Concepto"
                                        required
                                        error={errors.concept}
                                        className="sm:col-span-2"
                                    >
                                        <Input
                                            id="concept"
                                            name="concept"
                                            defaultValue={source?.concept}
                                            maxLength={150}
                                            required
                                        />
                                    </FormField>
                                </div>
                            </FormSection>

                            <FormSection
                                title="Importes"
                                description="Si el impuesto ya está incluido en el precio, deja ese campo vacío."
                            >
                                <div className="grid gap-5 sm:grid-cols-2">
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
                                    {AMOUNTS.map((field) => (
                                        <FormField
                                            key={field.key}
                                            id={field.key}
                                            label={field.label}
                                            required={field.required}
                                            error={errors[field.key]}
                                        >
                                            <Input
                                                id={field.key}
                                                name={field.key}
                                                type="number"
                                                inputMode="decimal"
                                                min={field.required ? 0.01 : 0}
                                                step="0.01"
                                                value={amounts[field.key]}
                                                onChange={(event) =>
                                                    setAmounts({
                                                        ...amounts,
                                                        [field.key]:
                                                            event.target.value,
                                                    })
                                                }
                                                required={field.required}
                                            />
                                        </FormField>
                                    ))}
                                    <p
                                        role="status"
                                        className="text-sm sm:col-span-2"
                                    >
                                        Total:{' '}
                                        <span className="font-semibold tabular-nums">
                                            {formatCurrency(total, currency)}
                                        </span>
                                    </p>
                                </div>
                            </FormSection>

                            <FormSection title="Archivo y notas">
                                <div className="grid gap-5">
                                    <InvoiceFileField error={errors.file} />
                                    <FormField
                                        id="notes"
                                        label="Observaciones"
                                        error={errors.notes}
                                    >
                                        <Textarea
                                            id="notes"
                                            name="notes"
                                            rows={2}
                                            maxLength={500}
                                        />
                                    </FormField>
                                </div>
                            </FormSection>

                            <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Volver</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Registrar factura
                                </Button>
                            </div>

                            {source && (
                                <input
                                    type="hidden"
                                    name={source.field}
                                    value={source.id}
                                />
                            )}
                            <FocusFirstError errors={errors} />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

InvoicesCreate.layout = {
    breadcrumbs: [
        { title: 'Pagos y facturación', href: billing() },
        { title: 'Documentos', href: index() },
        { title: 'Registrar factura', href: create() },
    ],
};
