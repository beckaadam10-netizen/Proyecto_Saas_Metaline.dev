import { Form, Head, Link } from '@inertiajs/react';
import { Users } from 'lucide-react';
import { useState } from 'react';
import { ObligationFields } from '@/components/billing/obligation-fields';
import { OptionSelect } from '@/components/records/option-select';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { FormField } from '@/components/records/form-field';
import { FormSection } from '@/components/records/form-section';
import { PageHeader } from '@/components/records/page-header';
import { RecordError } from '@/components/records/record-error';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { todayIsoDate } from '@/lib/format';
import { index as billing } from '@/routes/billing';
import { create, index, store } from '@/routes/billing/obligations';
import { create as createClient } from '@/routes/clients';
import type { Option } from '@/types';

type Props = {
    clients: Option[];
    selectedClient: string | null;
    options: { serviceTypes: Option[]; currencies: Option[] };
};

export default function ObligationsCreate({
    clients,
    selectedClient,
    options,
}: Props) {
    const [issuedOn, setIssuedOn] = useState(todayIsoDate());

    return (
        <>
            <Head title="Nueva cuenta por cobrar" />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pagos y facturación"
                    title="Nueva cuenta por cobrar"
                    description="Registra lo que el cliente debe pagar. No es una factura ni un comprobante fiscal."
                />

                {clients.length === 0 ? (
                    <TabEmptyState
                        icon={Users}
                        title="Aún no hay clientes"
                        text="Toda cuenta por cobrar pertenece a un cliente."
                        action={
                            <Button asChild>
                                <Link href={createClient()}>
                                    Registrar cliente
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <Form
                        {...store.form()}
                        className="rounded-xl border border-border bg-card p-5 md:p-8"
                        options={{ preserveScroll: true }}
                    >
                        {({ processing, errors }) => (
                            <>
                                <FormSection
                                    title="Cliente"
                                    description="El cliente y la moneda no se pueden cambiar después."
                                >
                                    <div className="grid gap-5 sm:grid-cols-2">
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
                                                defaultValue={
                                                    selectedClient ?? undefined
                                                }
                                                placeholder="Selecciona un cliente"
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
                                                defaultValue="BOB"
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
                                                    setIssuedOn(
                                                        event.target.value,
                                                    )
                                                }
                                                max={todayIsoDate()}
                                                required
                                            />
                                        </FormField>
                                    </div>
                                </FormSection>

                                <FormSection
                                    title="Qué se cobra"
                                    description="El vencimiento es el último día para pagar sin atraso."
                                >
                                    <ObligationFields
                                        errors={errors}
                                        serviceTypes={options.serviceTypes}
                                        minDue={issuedOn}
                                    />
                                </FormSection>

                                <RecordError
                                    errors={errors as Record<string, string>}
                                />
                                <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                                    <Button variant="outline" asChild>
                                        <Link href={index()}>Volver</Link>
                                    </Button>
                                    <Button type="submit" disabled={processing}>
                                        {processing && <Spinner />}
                                        Registrar cuenta
                                    </Button>
                                </div>

                                <FocusFirstError errors={errors} />
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

ObligationsCreate.layout = {
    breadcrumbs: [
        { title: 'Pagos y facturación', href: billing() },
        { title: 'Cuentas por cobrar', href: index() },
        { title: 'Nueva cuenta', href: create() },
    ],
};
