import type { ReactNode } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { store, update } from '@/routes/security/users';
import type { AdminAccount, Option } from '@/types';
import { PasswordConfirmField } from './password-confirm-field';

/** Alta o edición de una cuenta. La contraseña la crea su dueño. */
export function UserDialog({
    roles,
    user,
    isSelf = false,
    trigger,
}: {
    roles: Option[];
    user?: AdminAccount;
    isSelf?: boolean;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title={user ? `Editar a ${user.name}` : 'Nueva cuenta'}
            description={
                user
                    ? 'Los cambios de rol se aplican al instante.'
                    : 'Al crearla se genera un enlace para que la persona elija su propia contraseña.'
            }
            submitLabel={user ? 'Guardar cambios' : 'Crear cuenta'}
            form={user ? update.form(user.id) : store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Nombre completo"
                        required
                        error={errors.name}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={user?.name}
                            maxLength={255}
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <FormField
                        id="email"
                        label="Correo electrónico"
                        required
                        error={errors.email}
                        hint="Con él inicia sesión y recupera el acceso."
                    >
                        <Input
                            id="email"
                            name="email"
                            type="email"
                            defaultValue={user?.email}
                            maxLength={255}
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <FormField
                        id="role"
                        label="Rol"
                        required
                        error={errors.role}
                        hint={
                            isSelf ? 'Tu propio rol no se cambia.' : undefined
                        }
                    >
                        <OptionSelect
                            name="role"
                            items={roles}
                            defaultValue={user?.role ?? undefined}
                            placeholder="Selecciona un rol"
                            disabled={isSelf}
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
