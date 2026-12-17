import { Form, Head, Link } from '@inertiajs/react';
import { Repeat } from 'lucide-react';
import { useState } from 'react';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { FormField } from '@/components/records/form-field';
import { FormSection } from '@/components/records/form-section';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import {
    PlanSelectionFields,
    usePlanSelection,
} from '@/components/subscriptions/plan-selection';
import { RecordError } from '@/components/records/record-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { todayIsoDate } from '@/lib/format';
import { index as clientsIndex } from '@/routes/clients';
import { index as plansIndex } from '@/routes/plans';
import { create, index, store } from '@/routes/subscriptions';
import type { OfferedPlan } from '@/types';

type Props = {
    clients: { value: string; label: string; name: string }[];
    plans: OfferedPlan[];
    selectedClient: string | null;
    graceDays: number;
    maxGraceDays: number;
};

/**
 * Contratación. Nace Pendiente y guarda una copia del plan; se activa
 * después, con el respaldo del pago.
 */
export default function SubscriptionsCreate({
    clients,
    plans,
    selectedClient,
    graceDays,
    maxGraceDays,
}: Props) {
    const nameOf = (id: string | null) =>
        clients.find((client) => client.value === id)?.name ?? '';

    const [clientId, setClientId] = useState(selectedClient);
    const [tenant, setTenant] = useState(nameOf(selectedClient));
    const selection = usePlanSelection(plans);

    const selectClient = (id: string) => {
        // Propone el nombre del cliente mientras no se haya escrito otro.
        if (tenant === '' || tenant === nameOf(clientId)) {
            setTenant(nameOf(id));
        }

        setClientId(id);
    };

    const missing =
        clients.length === 0
            ? {
                  title: 'No hay clientes activos',
                  text: 'Para contratar, el cliente debe estar en estado Activo.',
                  href: clientsIndex(),
                  action: 'Ir a clientes',
              }
            : plans.length === 0
              ? {
                    title: 'No hay planes que se puedan contratar',
                    text: 'Hace falta un plan activo y publicado, de un producto activo con disponibilidad “Disponible”.',
                    href: plansIndex(),
                    action: 'Ir a planes',
                }
              : null;

    return (
        <>
            <Head title="Nueva suscripción" />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Suscripciones"
                    title="Nueva suscripción"
                    description="Queda pendiente hasta que la actives, y se genera el cobro del primer período. Se guarda una copia del plan: los cambios futuros del catálogo no la afectarán."
                />

                {missing ? (
                    <TabEmptyState
                        icon={Repeat}
                        title={missing.title}
                        text={missing.text}
                        action={
                            <Button asChild>
                                <Link href={missing.href}>
                                    {missing.action}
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
                                    description="Quién contrata y qué empresa usará el producto. Pueden ser distintas."
                                >
                                    <div className="grid gap-5">
                                        <FormField
                                            id="client_id"
                                            label="Cliente"
                                            required
                                            error={errors.client_id}
                                        >
                                            <Select
                                                name="client_id"
                                                value={clientId ?? undefined}
                                                onValueChange={selectClient}
                                            >
                                                <SelectTrigger
                                                    id="client_id"
                                                    className="w-full"
                                                >
                                                    <SelectValue placeholder="Selecciona un cliente activo" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {clients.map((client) => (
                                                        <SelectItem
                                                            key={client.value}
                                                            value={client.value}
                                                        >
                                                            {client.label}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </FormField>
                                        <FormField
                                            id="tenant_name"
                                            label="Empresa que usará el producto"
                                            required
                                            error={errors.tenant_name}
                                            hint="Cada empresa puede tener una sola suscripción vigente del mismo producto."
                                        >
                                            <Input
                                                id="tenant_name"
                                                name="tenant_name"
                                                value={tenant}
                                                onChange={(event) =>
                                                    setTenant(
                                                        event.target.value,
                                                    )
                                                }
                                                maxLength={120}
                                                required
                                            />
                                        </FormField>
                                    </div>
                                </FormSection>

                                <FormSection
                                    title="Plan y precio"
                                    description="Solo aparecen los planes que se pueden contratar ahora."
                                >
                                    <PlanSelectionFields
                                        plans={plans}
                                        selection={selection}
                                        errors={errors}
                                        showProduct
                                    />
                                </FormSection>

                                <FormSection
                                    title="Condiciones"
                                    description="La gracia son los días que el cliente conserva el acceso después de vencer."
                                >
                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <FormField
                                            id="contracted_on"
                                            label="Fecha de contratación"
                                            required
                                            error={errors.contracted_on}
                                        >
                                            <Input
                                                id="contracted_on"
                                                name="contracted_on"
                                                type="date"
                                                defaultValue={todayIsoDate()}
                                                max={todayIsoDate()}
                                                required
                                            />
                                        </FormField>
                                        <FormField
                                            id="grace_days"
                                            label="Días de gracia"
                                            required
                                            error={errors.grace_days}
                                        >
                                            <Input
                                                id="grace_days"
                                                name="grace_days"
                                                type="number"
                                                min={0}
                                                max={maxGraceDays}
                                                defaultValue={graceDays}
                                                required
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
                                                rows={3}
                                                maxLength={2000}
                                            />
                                        </FormField>
                                    </div>
                                </FormSection>

                                <RecordError
                                    errors={
                                        errors.client_id
                                            ? {}
                                            : (errors as Record<string, string>)
                                    }
                                />
                                <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                                    <Button variant="outline" asChild>
                                        <Link href={index()}>Volver</Link>
                                    </Button>
                                    <Button type="submit" disabled={processing}>
                                        {processing && <Spinner />}
                                        Registrar suscripción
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

SubscriptionsCreate.layout = {
    breadcrumbs: [
        { title: 'Suscripciones', href: index() },
        { title: 'Nueva suscripción', href: create() },
    ],
};
