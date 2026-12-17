import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { FormField } from '@/components/records/form-field';
import { FormSection } from '@/components/records/form-section';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatCurrency, todayIsoDate } from '@/lib/format';
import { index, show, store, update } from '@/routes/projects/quotations';
import type { Option, QuotationFormValues } from '@/types';
import {
    emptyLine,
    lineCents,
    QuotationLines,
    toEditable,
} from './quotation-lines';

export type QuotationProject = {
    id: number;
    code: string;
    name: string;
    systemType: string;
    description: string;
    currency: string;
};

type Options = { systemTypes: Option[]; currencies: Option[] };

/** Borrador de una cotización. Laravel vuelve a calcular los totales. */
export function QuotationForm({
    quotation,
    project,
    clients = [],
    selectedClient,
    validUntil,
    terms,
    options,
}: {
    quotation?: QuotationFormValues;
    /** Proyecto desde el que se abrió el formulario. */
    project?: QuotationProject | null;
    clients?: Option[];
    selectedClient?: string | null;
    validUntil?: string;
    terms?: string;
    options: Options;
}) {
    const [currency, setCurrency] = useState(
        quotation?.currency ?? project?.currency ?? 'BOB',
    );
    const [lines, setLines] = useState(() =>
        quotation ? quotation.items.map(toEditable) : [emptyLine()],
    );
    const [discount, setDiscount] = useState(quotation?.discount ?? '');
    const [taxRate, setTaxRate] = useState(quotation?.tax_rate ?? '');

    const subtotal = lines.reduce((sum, line) => sum + lineCents(line), 0);
    const base = subtotal - Math.round(Number(discount || 0) * 100);
    const tax = Math.round((base * Number(taxRate || 0)) / 100);
    const money = (value: number) => formatCurrency(value / 100, currency);

    return (
        <Form
            {...(quotation ? update.form(quotation.id) : store.form())}
            className="rounded-xl border border-border bg-card p-5 md:p-8"
            options={{ preserveScroll: true }}
        >
            {({ processing, errors }) => (
                <>
                    <FormSection
                        title="Propuesta"
                        description="Para quién es y qué se propone desarrollar."
                    >
                        <div className="grid gap-5 sm:grid-cols-2">
                            {quotation ? (
                                <div className="text-sm sm:col-span-2">
                                    <p className="text-xs text-muted-foreground">
                                        Cliente
                                    </p>
                                    <p className="mt-1 font-medium">
                                        {quotation.client}
                                    </p>
                                </div>
                            ) : (
                                <FormField
                                    id="client_id"
                                    label="Cliente"
                                    required
                                    error={
                                        errors.client_id ?? errors.project_id
                                    }
                                    className="sm:col-span-2"
                                >
                                    <OptionSelect
                                        name="client_id"
                                        items={
                                            project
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
                            )}
                            <FormField
                                id="project_name"
                                label="Nombre del proyecto"
                                required
                                error={errors.project_name}
                                className="sm:col-span-2"
                            >
                                <Input
                                    id="project_name"
                                    name="project_name"
                                    defaultValue={
                                        quotation?.project_name ?? project?.name
                                    }
                                    maxLength={150}
                                    required
                                />
                            </FormField>
                            <FormField
                                id="system_type"
                                label="Tipo de sistema"
                                required
                                error={errors.system_type}
                            >
                                <OptionSelect
                                    name="system_type"
                                    items={options.systemTypes}
                                    defaultValue={
                                        quotation?.system_type ??
                                        project?.systemType
                                    }
                                    placeholder="Selecciona un tipo"
                                />
                            </FormField>
                            <FormField
                                id="valid_until"
                                label="Válida hasta"
                                required
                                error={errors.valid_until}
                            >
                                <Input
                                    id="valid_until"
                                    name="valid_until"
                                    type="date"
                                    min={todayIsoDate()}
                                    defaultValue={
                                        quotation?.valid_until ?? validUntil
                                    }
                                    required
                                />
                            </FormField>
                            <FormField
                                id="description"
                                label="Descripción"
                                error={errors.description}
                                className="sm:col-span-2"
                                hint="Aparece en el PDF."
                            >
                                <Textarea
                                    id="description"
                                    name="description"
                                    defaultValue={
                                        quotation?.description ??
                                        project?.description
                                    }
                                    rows={3}
                                    maxLength={5000}
                                />
                            </FormField>
                        </div>
                    </FormSection>

                    <FormSection
                        title="Módulos y precios"
                        description="Los renglones seguidos del mismo módulo se agrupan en el PDF."
                    >
                        <QuotationLines
                            lines={lines}
                            onChange={setLines}
                            currency={currency}
                            errors={errors as Record<string, string>}
                        />
                    </FormSection>

                    <FormSection
                        title="Total"
                        description="Los impuestos se suman al precio. Si ya están incluidos, deja ese campo vacío."
                    >
                        <div className="grid gap-5 sm:grid-cols-3">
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
                                id="discount"
                                label="Descuento (importe)"
                                error={errors.discount}
                            >
                                <Input
                                    id="discount"
                                    name="discount"
                                    type="number"
                                    inputMode="decimal"
                                    min="0"
                                    step="0.01"
                                    value={discount}
                                    onChange={(event) =>
                                        setDiscount(event.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                id="tax_rate"
                                label="Impuestos (%)"
                                error={errors.tax_rate}
                            >
                                <Input
                                    id="tax_rate"
                                    name="tax_rate"
                                    type="number"
                                    inputMode="decimal"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    value={taxRate}
                                    onChange={(event) =>
                                        setTaxRate(event.target.value)
                                    }
                                />
                            </FormField>
                        </div>
                        <dl
                            aria-live="polite"
                            className="mt-5 ml-auto grid max-w-xs grid-cols-2 gap-y-1.5 text-sm"
                        >
                            <dt className="text-muted-foreground">Subtotal</dt>
                            <dd className="text-right tabular-nums">
                                {money(subtotal)}
                            </dd>
                            {tax > 0 && (
                                <>
                                    <dt className="text-muted-foreground">
                                        Impuestos
                                    </dt>
                                    <dd className="text-right tabular-nums">
                                        {money(tax)}
                                    </dd>
                                </>
                            )}
                            <dt className="border-t border-border pt-2 font-semibold">
                                Total
                            </dt>
                            <dd className="border-t border-border pt-2 text-right font-semibold tabular-nums">
                                {money(base + tax)}
                            </dd>
                        </dl>
                    </FormSection>

                    <FormSection title="Condiciones y notas">
                        <div className="grid gap-5">
                            <FormField
                                id="terms"
                                label="Condiciones comerciales"
                                error={errors.terms}
                                hint="Aparecen en el PDF: forma de pago, plazos, garantía, qué no incluye."
                            >
                                <Textarea
                                    id="terms"
                                    name="terms"
                                    defaultValue={quotation?.terms ?? terms}
                                    rows={4}
                                    maxLength={5000}
                                />
                            </FormField>
                            <FormField
                                id="notes"
                                label="Observaciones internas"
                                error={errors.notes}
                                hint="No aparecen en el PDF."
                            >
                                <Textarea
                                    id="notes"
                                    name="notes"
                                    defaultValue={quotation?.notes}
                                    rows={2}
                                    maxLength={2000}
                                />
                            </FormField>
                        </div>
                    </FormSection>

                    <RecordError errors={errors as Record<string, string>} />
                    <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                        <Button variant="outline" asChild>
                            <Link
                                href={quotation ? show(quotation.id) : index()}
                            >
                                Volver
                            </Link>
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            Guardar borrador
                        </Button>
                    </div>

                    {project && (
                        <input
                            type="hidden"
                            name="project_id"
                            value={project.id}
                        />
                    )}
                    <FocusFirstError errors={errors} />
                </>
            )}
        </Form>
    );
}
