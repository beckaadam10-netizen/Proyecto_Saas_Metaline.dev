import { useEffect, useRef } from 'react';

/**
 * Cuando el servidor devuelve errores, lleva la vista y el foco al primer
 * campo con error. En formularios largos el mensaje quedaría fuera de pantalla.
 */
export function FocusFirstError({
    errors,
}: {
    errors: Record<string, string>;
}) {
    const ref = useRef<HTMLSpanElement>(null);

    useEffect(() => {
        if (Object.keys(errors).length === 0) {
            return;
        }

        const field = ref.current
            ?.closest('form')
            ?.querySelector('[data-field-error]');

        field
            ?.querySelector<HTMLElement>('input, textarea, button')
            ?.focus({ preventScroll: true });
        field?.scrollIntoView({ block: 'center' });
    }, [errors]);

    return <span ref={ref} hidden />;
}
