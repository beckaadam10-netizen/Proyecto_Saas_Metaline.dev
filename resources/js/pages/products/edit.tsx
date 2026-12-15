import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import { ProductFields } from '@/components/products/product-fields';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { PageHeader } from '@/components/records/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { edit, index, show, update } from '@/routes/products';
import type { ProductFormValues, ProductOptions } from '@/types';

/**
 * Edición de la ficha. El estado, los módulos, las versiones y los dominios
 * se gestionan desde el detalle del producto.
 */
export default function ProductsEdit({
    product,
    options,
}: {
    product: ProductFormValues;
    options: ProductOptions;
}) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Productos SaaS', href: index() },
            { title: product.name, href: show(product.id) },
            { title: 'Editar', href: edit(product.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${product.name}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={product.code}
                    title="Editar producto"
                    description="Los cambios quedan registrados en el historial del producto."
                />

                <Form
                    {...update.form(product.id)}
                    className="rounded-xl border border-border bg-card p-5 md:p-8"
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <>
                            <ProductFields
                                values={product}
                                options={options}
                                errors={errors}
                            />

                            <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <Link href={show(product.id)}>
                                        Cancelar
                                    </Link>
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
