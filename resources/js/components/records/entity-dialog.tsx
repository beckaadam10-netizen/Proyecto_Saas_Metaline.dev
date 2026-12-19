import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

type FormDefinition = {
    action: string;
    method: 'get' | 'post' | 'put' | 'patch' | 'delete';
};

/**
 * Diálogo con formulario para agregar o editar un registro relacionado
 * (contacto, dirección). Se cierra solo cuando Laravel acepta los datos.
 */
export function EntityDialog({
    trigger,
    title,
    description,
    submitLabel,
    form,
    showPrimaryToggle = false,
    defaultOpen = false,
    children,
}: {
    trigger: ReactNode;
    title: string;
    description?: string;
    submitLabel: string;
    form: FormDefinition;
    /** Casilla "marcar como principal". */
    showPrimaryToggle?: boolean;
    /** Abierto al llegar a la página. */
    defaultOpen?: boolean;
    children: (errors: Record<string, string>) => ReactNode;
}) {
    const [open, setOpen] = useState(defaultOpen);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-2xl">
                <DialogTitle>{title}</DialogTitle>
                {description && (
                    <DialogDescription>{description}</DialogDescription>
                )}

                <Form
                    {...form}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            {children(errors)}

                            {showPrimaryToggle && (
                                <label className="flex items-center gap-2.5 text-sm">
                                    <input
                                        type="checkbox"
                                        name="is_primary"
                                        value="1"
                                        className="size-4 rounded border-input accent-primary"
                                    />
                                    Marcar como principal
                                </label>
                            )}

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {submitLabel}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
