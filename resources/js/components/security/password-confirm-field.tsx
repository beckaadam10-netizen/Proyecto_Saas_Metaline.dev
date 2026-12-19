import PasswordInput from '@/components/password-input';
import { FormField } from '@/components/records/form-field';

/** Contraseña de quien hace la operación; la comprueba Laravel. */
export function PasswordConfirmField({
    errors,
    className,
}: {
    errors: Record<string, string>;
    className?: string;
}) {
    return (
        <FormField
            id="password"
            label="Tu contraseña"
            required
            error={errors.password}
            className={className}
        >
            <PasswordInput
                id="password"
                name="password"
                autoComplete="current-password"
                required
            />
        </FormField>
    );
}
