import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { FormField } from '@/components/records/form-field';
import { FormSection } from '@/components/records/form-section';
import { PageHeader } from '@/components/records/page-header';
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
import { edit, index, show, update } from '@/routes/plans';
import type { Option, PlanFormValues } from '@/types';

/**
 * Edición de la ficha. Los precios, las funcionalidades y los límites se
 * gestionan desde el detalle del plan.
 */
export default function PlansEdit({
    plan,
    options,
}: {
    plan: PlanFormValues;
    options: { currencies: Option[] };
}) {
    const [currency, setCurrency] = useState(plan.currency);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Planes y funcionalidades', href: index() },
            { title: plan.name, href: show(plan.id) },
            { title: 'Editar', href: edit(plan.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${plan.name}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={plan.code}
                    title="Editar plan"
                    description={`Producto: ${plan.product.name}. Los cambios quedan en el historial.`}
                />

                <Form
                    {...update.form(plan.id)}
                    className="rounded-xl border border-border bg-card p-5 md:p-8"
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <>
                            <FormSection
                                title="Información del plan"
                                description="Los precios se cambian desde la pestaña Precios del plan."
                            >
                                <div className="grid gap-5">
                                    <FormField
                                        id="name"
                                        label="Nombre"
                                        required
                                        error={errors.name}
                                    >
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={plan.name}
                                            required
                                            maxLength={80}
                                            autoComplete="off"
                                        />
                                    </FormField>
                                    <FormField
                                        id="description"
                                        label="Descripción"
                                        error={errors.description}
                                    >
                                        <Textarea
                                            id="description"
                                            name="description"
                                            defaultValue={plan.description}
                                            rows={3}
                                            maxLength={500}
                                        />
                                    </FormField>
                                    <FormField
                                        id="currency"
                                        label="Moneda"
                                        required
                                        error={errors.currency}
                                        hint={
                                            plan.canChangeCurrency
                                                ? undefined
                                                : 'El plan ya fue activado: para usar otra moneda, crea otro plan.'
                                        }
                                    >
                                        {/* Un Select deshabilitado no se envía. */}
                                        {!plan.canChangeCurrency && (
                                            <input
                                                type="hidden"
                                                name="currency"
                                                value={plan.currency}
                                            />
                                        )}
                                        <Select
                                            name={
                                                plan.canChangeCurrency
                                                    ? 'currency'
                                                    : undefined
                                            }
                                            value={currency}
                                            onValueChange={setCurrency}
                                            disabled={!plan.canChangeCurrency}
                                        >
                                            <SelectTrigger
                                                id="currency"
                                                className="w-full"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {options.currencies.map(
                                                    (option) => (
                                                        <SelectItem
                                                            key={option.value}
                                                            value={option.value}
                                                        >
                                                            {option.label}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>
                                        {plan.hasPrices &&
                                            currency !== plan.currency && (
                                                <p
                                                    role="status"
                                                    className="text-sm font-medium"
                                                >
                                                    Al guardar se retirarán los
                                                    precios actuales, porque
                                                    están en la otra moneda.
                                                    Tendrás que definirlos de
                                                    nuevo.
                                                </p>
                                            )}
                                    </FormField>
                                </div>
                            </FormSection>

                            <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <Link href={show(plan.id)}>Cancelar</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Guardar cambios
                                </Button>
                            </div>

                            <FocusFirstError errors={errors} />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
