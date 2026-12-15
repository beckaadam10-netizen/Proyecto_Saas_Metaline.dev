import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import { ClientGeneralFields } from '@/components/clients/client-general-fields';
import { FocusFirstError } from '@/components/clients/focus-first-error';
import { FormSection } from '@/components/clients/form-section';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { edit, index, show, update } from '@/routes/clients';
import type { ClientFormValues, ClientOptions } from '@/types';

type Props = {
    client: ClientFormValues & { id: number; code: string };
    options: ClientOptions;
};

/**
 * Edición de los datos generales. El estado, los contactos y las
 * direcciones se gestionan desde la ficha del cliente.
 */
export default function ClientsEdit({ client, options }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Clientes y empresas', href: index() },
            { title: client.trade_name, href: show(client.id) },
            { title: 'Editar', href: edit(client.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${client.trade_name}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <header>
                    <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                        {client.code}
                    </p>
                    <h1 className="mt-1.5 text-2xl font-semibold tracking-tight">
                        Editar cliente
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Los cambios quedan registrados en el historial del
                        cliente.
                    </p>
                </header>

                <Form
                    {...update.form(client.id)}
                    className="rounded-xl border border-border bg-card p-5 md:p-8"
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <>
                            <FormSection
                                title="Información general"
                                description="Identificación comercial y fiscal del cliente."
                            >
                                <ClientGeneralFields
                                    values={client}
                                    options={options}
                                    errors={errors}
                                />
                            </FormSection>

                            <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <Link href={show(client.id)}>Cancelar</Link>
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
