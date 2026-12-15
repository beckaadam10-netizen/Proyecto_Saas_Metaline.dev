import { Form, Head, Link } from '@inertiajs/react';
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
import { create, index, store } from '@/routes/plans';
import type { Option } from '@/types';

/**
 * Alta de plan. Nace en Borrador y oculto; después se configuran sus
 * funcionalidades y límites.
 */
export default function PlansCreate({
    options,
    selectedProduct,
}: {
    options: { products: Option[]; currencies: Option[] };
    selectedProduct: string | null;
}) {
    const [currency, setCurrency] = useState('BOB');

    return (
        <>
            <Head title="Nuevo plan" />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Planes y funcionalidades"
                    title="Nuevo plan"
                    description="Se guarda como borrador y oculto. Después podrás elegir sus funcionalidades y límites, y activarlo."
                />

                <Form
                    {...store.form()}
                    className="rounded-xl border border-border bg-card p-5 md:p-8"
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <>
                            <FormSection
                                title="Información del plan"
                                description="El producto no se puede cambiar después: de él dependen las funcionalidades y los límites."
                            >
                                <div className="grid gap-5">
                                    <FormField
                                        id="product_id"
                                        label="Producto SaaS"
                                        required
                                        error={errors.product_id}
                                    >
                                        <Select
                                            name="product_id"
                                            defaultValue={
                                                selectedProduct ?? undefined
                                            }
                                        >
                                            <SelectTrigger
                                                id="product_id"
                                                className="w-full"
                                            >
                                                <SelectValue placeholder="Selecciona un producto" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {options.products.map(
                                                    (product) => (
                                                        <SelectItem
                                                            key={product.value}
                                                            value={
                                                                product.value
                                                            }
                                                        >
                                                            {product.label}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>
                                    </FormField>
                                    <FormField
                                        id="name"
                                        label="Nombre"
                                        required
                                        error={errors.name}
                                    >
                                        <Input
                                            id="name"
                                            name="name"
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
                                            rows={3}
                                            maxLength={500}
                                        />
                                    </FormField>
                                </div>
                            </FormSection>

                            <FormSection
                                title="Precios"
                                description="Opcionales por ahora. Para activar el plan necesitarás al menos uno."
                            >
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <FormField
                                        id="currency"
                                        label="Moneda"
                                        required
                                        error={errors.currency}
                                        hint="No se podrá cambiar después de activar el plan."
                                        className="sm:col-span-2"
                                    >
                                        <Select
                                            name="currency"
                                            value={currency}
                                            onValueChange={setCurrency}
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
                                    </FormField>
                                    {[
                                        ['mensual', 'Precio mensual'],
                                        ['anual', 'Precio anual'],
                                    ].map(([period, label]) => (
                                        <FormField
                                            key={period}
                                            id={`price-${period}`}
                                            label={`${label} (${currency === 'BOB' ? 'Bs' : currency})`}
                                            error={errors[`prices.${period}`]}
                                        >
                                            <Input
                                                id={`price-${period}`}
                                                name={`prices[${period}]`}
                                                type="number"
                                                inputMode="decimal"
                                                min={0}
                                                step="0.01"
                                            />
                                        </FormField>
                                    ))}
                                </div>
                            </FormSection>

                            <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Cancelar</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Registrar plan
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

PlansCreate.layout = {
    breadcrumbs: [
        { title: 'Planes y funcionalidades', href: index() },
        { title: 'Nuevo plan', href: create() },
    ],
};
