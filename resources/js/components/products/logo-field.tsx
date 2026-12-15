import type { ChangeEvent } from 'react';
import { useEffect, useState } from 'react';
import { FormField } from '@/components/records/form-field';
import { Input } from '@/components/ui/input';
import { ProductLogo } from './product-logo';

const MAX_BYTES = 2 * 1024 * 1024;

/**
 * Selección del logo con vista previa. Laravel vuelve a validar el tipo, el
 * tamaño y las dimensiones.
 */
export function LogoField({
    current,
    error,
}: {
    current: string | null;
    error?: string;
}) {
    const [preview, setPreview] = useState<string | null>(null);
    const [remove, setRemove] = useState(false);
    const [localError, setLocalError] = useState<string>();

    useEffect(() => {
        return () => {
            if (preview) {
                URL.revokeObjectURL(preview);
            }
        };
    }, [preview]);

    const onChange = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];

        if (file && file.size > MAX_BYTES) {
            event.target.value = '';
            setPreview(null);
            setLocalError('El logo no puede superar los 2 MB.');

            return;
        }

        setLocalError(undefined);
        setPreview(file ? URL.createObjectURL(file) : null);

        if (file) {
            setRemove(false);
        }
    };

    return (
        <div className="flex flex-col gap-4 sm:flex-row sm:items-start">
            <ProductLogo
                url={preview ?? (remove ? null : current)}
                className="size-20 rounded-xl"
            />
            <div className="min-w-0 flex-1 space-y-3">
                <FormField
                    id="logo"
                    label="Logo o imagen"
                    hint="PNG, JPG o WebP. Hasta 2 MB y al menos 64 × 64 píxeles."
                    error={localError ?? error}
                >
                    <Input
                        id="logo"
                        name="logo"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        onChange={onChange}
                    />
                </FormField>
                {current && !preview && (
                    <label className="flex items-center gap-2.5 text-sm">
                        <input
                            type="checkbox"
                            name="remove_logo"
                            value="1"
                            checked={remove}
                            onChange={(event) =>
                                setRemove(event.target.checked)
                            }
                            className="size-4 rounded border-input accent-primary"
                        />
                        Quitar el logo actual
                    </label>
                )}
            </div>
        </div>
    );
}
