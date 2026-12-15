import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/**
 * Campo de formulario: etiqueta (con marca de obligatorio), control,
 * ayuda opcional y error de validación del servidor.
 */
export function FormField({
    id,
    label,
    required = false,
    hint,
    error,
    className,
    children,
}: {
    id: string;
    label: string;
    required?: boolean;
    hint?: string;
    error?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div
            className={cn('grid content-start gap-1.5', className)}
            data-field-error={error ? '' : undefined}
        >
            <Label htmlFor={id}>
                {label}
                {required && (
                    <span
                        className="text-primary dark:text-accent-foreground"
                        aria-hidden="true"
                    >
                        *
                    </span>
                )}
            </Label>
            {children}
            {hint && !error && (
                <p className="text-xs text-muted-foreground">{hint}</p>
            )}
            <InputError message={error} />
        </div>
    );
}
