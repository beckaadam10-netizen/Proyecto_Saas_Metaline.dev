import type { ReactNode } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { store } from '@/routes/security/api';
import type { CredentialFormOptions } from '@/types';
import { PasswordConfirmField } from './password-confirm-field';

/** Alta de una credencial para una instalación. */
export function CredentialDialog({
    options,
    trigger,
}: {
    options: CredentialFormOptions;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title="Nueva credencial"
            description="Al crearla verás su secreto una sola vez. Cada instalación debe tener la suya."
            submitLabel="Crear credencial"
            form={store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="installation_id"
                        label="Instalación"
                        required
                        error={errors.installation_id}
                        hint={
                            options.installations.length === 0
                                ? 'Registra primero una en Infraestructura.'
                                : undefined
                        }
                        className="sm:col-span-2"
                    >
                        <OptionSelect
                            name="installation_id"
                            items={options.installations}
                            placeholder="Selecciona una instalación"
                        />
                    </FormField>
                    <FormField
                        id="name"
                        label="Nombre"
                        required
                        error={errors.name}
                        hint="Para reconocerla, por ejemplo: Producción."
                    >
                        <Input
                            id="name"
                            name="name"
                            maxLength={100}
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <FormField
                        id="expires_on"
                        label="Vence el"
                        required
                        error={errors.expires_on}
                        hint="Como máximo, un año."
                    >
                        <Input
                            id="expires_on"
                            name="expires_on"
                            type="date"
                            defaultValue={options.defaultExpiry}
                            max={options.maxExpiry}
                            required
                        />
                    </FormField>
                    <fieldset className="space-y-2 sm:col-span-2">
                        <legend className="text-sm font-medium">
                            Permisos
                        </legend>
                        {options.abilities.map((ability) => (
                            <label
                                key={ability.value}
                                className="flex items-center gap-2.5 text-sm"
                            >
                                <input
                                    type="checkbox"
                                    name="abilities[]"
                                    value={ability.value}
                                    defaultChecked
                                    className="size-4 rounded border-input accent-primary"
                                />
                                {ability.label}
                            </label>
                        ))}
                        {errors.abilities && (
                            <p className="text-sm text-destructive-foreground">
                                {errors.abilities}
                            </p>
                        )}
                    </fieldset>
                    <FormField
                        id="allowed_ips"
                        label="IP autorizadas"
                        error={
                            errors.allowed_ips ??
                            Object.entries(errors).find(([key]) =>
                                key.startsWith('allowed_ips.'),
                            )?.[1]
                        }
                        hint="Opcional, una por línea. Vacío: desde cualquier IP."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="allowed_ips"
                            name="allowed_ips"
                            rows={2}
                            className="font-mono"
                        />
                    </FormField>
                    <PasswordConfirmField
                        errors={errors}
                        className="sm:col-span-2"
                    />
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}
