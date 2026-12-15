import { Form, Head, Link } from '@inertiajs/react';
import { ProductFields } from '@/components/products/product-fields';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { PageHeader } from '@/components/records/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { create, index, store } from '@/routes/products';
import type { ProductOptions } from '@/types';

/**
 * Alta de producto. Nace en Borrador; los módulos, versiones y dominios se
 * agregan después desde su ficha.
 */
export default function ProductsCreate({
    options,
}: {
    options: ProductOptions;
}) {
    return (
        <>
            <Head title="Nuevo producto" />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Productos SaaS"
                    title="Nuevo producto"
                    description="Se guarda como borrador. Después podrás agregar módulos, versiones y dominios, y activarlo."
                />

                <Form
                    {...store.form()}
                    className="rounded-xl border border-border bg-card p-5 md:p-8"
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <>
                            <ProductFields options={options} errors={errors} />

                            <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Cancelar</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Registrar producto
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

ProductsCreate.layout = {
    breadcrumbs: [
        { title: 'Productos SaaS', href: index() },
        { title: 'Nuevo producto', href: create() },
    ],
};
