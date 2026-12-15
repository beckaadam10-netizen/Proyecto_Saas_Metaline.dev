import { Form, Head, Link } from '@inertiajs/react';
import { AddressFields } from '@/components/clients/address-fields';
import { ClientGeneralFields } from '@/components/clients/client-general-fields';
import { ContactFields } from '@/components/clients/contact-fields';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { FormField } from '@/components/records/form-field';
import { FormSection } from '@/components/records/form-section';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { create, index, store } from '@/routes/clients';
import type { ClientOptions } from '@/types';

/**
 * Alta de cliente: datos generales + contacto principal + dirección principal.
 * Laravel valida todo y genera el código de cliente automáticamente.
 */
export default function ClientsCreate({ options }: { options: ClientOptions }) {
    return (
        <>
            <Head title="Nuevo cliente" />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <header>
                    <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                        Clientes y empresas
                    </p>
                    <h1 className="mt-1.5 text-2xl font-semibold tracking-tight">
                        Nuevo cliente
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        El código de cliente se asigna automáticamente al
                        guardar. Los campos con{' '}
                        <span className="text-primary dark:text-accent-foreground">
                            *
                        </span>{' '}
                        son obligatorios.
                    </p>
                </header>

                <Form
                    {...store.form()}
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
                                    values={{}}
                                    options={options}
                                    errors={errors}
                                />
                            </FormSection>

                            <FormSection
                                title="Estado inicial"
                                description="Un cliente nuevo puede registrarse como prospecto o directamente como activo."
                            >
                                <FormField
                                    id="status"
                                    label="Estado"
                                    required
                                    error={errors.status}
                                    className="max-w-xs"
                                >
                                    <Select
                                        name="status"
                                        defaultValue="prospecto"
                                    >
                                        <SelectTrigger
                                            id="status"
                                            className="w-full"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {options.statuses
                                                .filter(
                                                    (status) =>
                                                        status.value ===
                                                            'prospecto' ||
                                                        status.value ===
                                                            'activo',
                                                )
                                                .map((status) => (
                                                    <SelectItem
                                                        key={status.value}
                                                        value={status.value}
                                                    >
                                                        {status.label}
                                                    </SelectItem>
                                                ))}
                                        </SelectContent>
                                    </Select>
                                </FormField>
                            </FormSection>

                            <FormSection
                                title="Contacto principal"
                                description="Persona con la que se coordina el servicio. Podrás agregar más contactos después."
                            >
                                <ContactFields
                                    prefix="contact"
                                    errors={errors}
                                />
                            </FormSection>

                            <FormSection
                                title="Dirección principal"
                                description="Opcional. Puedes agregarla o cambiarla más tarde."
                            >
                                <AddressFields
                                    prefix="address"
                                    options={options}
                                    errors={errors}
                                    required={false}
                                />
                            </FormSection>

                            <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Cancelar</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Registrar cliente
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

ClientsCreate.layout = {
    breadcrumbs: [
        { title: 'Clientes y empresas', href: index() },
        { title: 'Nuevo cliente', href: create() },
    ],
};
