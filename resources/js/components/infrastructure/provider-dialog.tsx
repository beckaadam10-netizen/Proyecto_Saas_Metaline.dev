import type { ReactNode } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { store, update } from '@/routes/infrastructure/providers';
import type { InfrastructureProviderDetail, ProviderOptions } from '@/types';

const NO_SECRETS = 'Sin contraseñas, claves ni tokens.';

/** Alta o edición de un proveedor. */
export function ProviderDialog({
    options,
    provider,
    trigger,
}: {
    options: ProviderOptions;
    provider?: InfrastructureProviderDetail;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title={provider ? `Editar ${provider.code}` : 'Nuevo proveedor'}
            submitLabel={provider ? 'Guardar cambios' : 'Registrar proveedor'}
            form={provider ? update.form(provider.id) : store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Nombre"
                        required
                        error={errors.name}
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={provider?.name}
                            maxLength={80}
                            required
                        />
                    </FormField>
                    <FormField
                        id="type"
                        label="Tipo"
                        required
                        error={errors.type}
                    >
                        <OptionSelect
                            name="type"
                            items={options.types}
                            defaultValue={provider?.type ?? 'nube'}
                        />
                    </FormField>
                    <FormField
                        id="website"
                        label="Página web"
                        error={errors.website}
                    >
                        <Input
                            id="website"
                            name="website"
                            type="url"
                            placeholder="https://"
                            defaultValue={provider?.website ?? ''}
                            maxLength={190}
                        />
                    </FormField>
                    <FormField
                        id="currency"
                        label="Moneda en que factura"
                        required
                        error={errors.currency}
                    >
                        <OptionSelect
                            name="currency"
                            items={options.currencies}
                            defaultValue={provider?.currency ?? 'USD'}
                        />
                    </FormField>
                    <FormField
                        id="contact_name"
                        label="Contacto"
                        error={errors.contact_name}
                    >
                        <Input
                            id="contact_name"
                            name="contact_name"
                            defaultValue={provider?.contactName ?? ''}
                            maxLength={120}
                        />
                    </FormField>
                    <FormField
                        id="contact_email"
                        label="Correo"
                        error={errors.contact_email}
                    >
                        <Input
                            id="contact_email"
                            name="contact_email"
                            type="email"
                            defaultValue={provider?.contactEmail ?? ''}
                            maxLength={150}
                        />
                    </FormField>
                    <FormField
                        id="contact_phone"
                        label="Teléfono"
                        error={errors.contact_phone}
                    >
                        <Input
                            id="contact_phone"
                            name="contact_phone"
                            type="tel"
                            defaultValue={provider?.contactPhone ?? ''}
                            maxLength={40}
                        />
                    </FormField>
                    <FormField
                        id="account_reference"
                        label="Cuenta o referencia interna"
                        error={errors.account_reference}
                        hint={`Por ejemplo, el ID de la cuenta. ${NO_SECRETS}`}
                    >
                        <Input
                            id="account_reference"
                            name="account_reference"
                            defaultValue={provider?.accountReference ?? ''}
                            maxLength={120}
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="services"
                        label="Servicios contratados"
                        error={errors.services}
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="services"
                            name="services"
                            defaultValue={provider?.services ?? ''}
                            rows={3}
                            maxLength={2000}
                        />
                    </FormField>
                    <FormField
                        id="notes"
                        label="Observaciones"
                        error={errors.notes}
                        hint={NO_SECRETS}
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="notes"
                            name="notes"
                            defaultValue={provider?.notes ?? ''}
                            rows={3}
                            maxLength={3000}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}
