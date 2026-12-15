import { router } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';

/**
 * Botón que ejecuta una operación simple (activar, ordenar, marcar como
 * principal). Si Laravel la rechaza, muestra el motivo en un aviso.
 */
export function ActionButton({
    action,
    data = {},
    disabled,
    ...props
}: {
    action: { url: string; method: 'post' | 'put' | 'patch' };
    data?: Record<string, string | number | boolean | null>;
} & Omit<ComponentProps<typeof Button>, 'onClick' | 'type' | 'asChild'>) {
    const [processing, setProcessing] = useState(false);

    return (
        <Button
            type="button"
            variant="ghost"
            size="sm"
            {...props}
            disabled={disabled || processing}
            onClick={() =>
                router.visit(action.url, {
                    method: action.method,
                    data,
                    preserveScroll: true,
                    preserveState: true,
                    onStart: () => setProcessing(true),
                    onFinish: () => setProcessing(false),
                    onError: (errors) => {
                        toast.error(
                            errors.record ??
                                Object.values(errors)[0] ??
                                'No se pudo completar la operación.',
                        );
                    },
                })
            }
        />
    );
}
