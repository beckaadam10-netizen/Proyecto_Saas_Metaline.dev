import { Input } from '@/components/ui/input';
import { PHONE_HINT, PHONE_PATTERN } from '@/lib/client-validation';
import type { ClientContact } from '@/types';
import { FormField } from '@/components/records/form-field';

/**
 * Campos de un contacto. `prefix` permite anidarlos (p. ej. "contact")
 * para enviarlos como contact[full_name] en el alta del cliente.
 */
export function ContactFields({
    prefix,
    values,
    errors,
}: {
    prefix?: string;
    values?: Partial<ClientContact>;
    errors: Record<string, string>;
}) {
    const name = (field: string) => (prefix ? `${prefix}[${field}]` : field);
    const error = (field: string) =>
        errors[prefix ? `${prefix}.${field}` : field];
    const id = (field: string) => `${prefix ?? 'contact'}-${field}`;

    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <FormField
                id={id('full_name')}
                label="Nombre completo"
                required
                error={error('full_name')}
            >
                <Input
                    id={id('full_name')}
                    name={name('full_name')}
                    defaultValue={values?.fullName}
                    required
                    maxLength={150}
                    autoComplete="name"
                />
            </FormField>

            <FormField
                id={id('position')}
                label="Cargo"
                error={error('position')}
            >
                <Input
                    id={id('position')}
                    name={name('position')}
                    defaultValue={values?.position ?? ''}
                    maxLength={100}
                    autoComplete="organization-title"
                />
            </FormField>

            <FormField
                id={id('email')}
                label="Correo electrónico"
                error={error('email')}
            >
                <Input
                    id={id('email')}
                    name={name('email')}
                    type="email"
                    defaultValue={values?.email ?? ''}
                    maxLength={255}
                    autoComplete="email"
                />
            </FormField>

            <FormField
                id={id('phone')}
                label="Teléfono"
                error={error('phone')}
                hint={PHONE_HINT}
            >
                <Input
                    id={id('phone')}
                    name={name('phone')}
                    type="tel"
                    defaultValue={values?.phone ?? ''}
                    pattern={PHONE_PATTERN}
                    maxLength={30}
                    autoComplete="tel"
                />
            </FormField>

            <FormField
                id={id('whatsapp')}
                label="WhatsApp"
                error={error('whatsapp')}
            >
                <Input
                    id={id('whatsapp')}
                    name={name('whatsapp')}
                    type="tel"
                    defaultValue={values?.whatsapp ?? ''}
                    pattern={PHONE_PATTERN}
                    maxLength={30}
                />
            </FormField>
        </div>
    );
}
