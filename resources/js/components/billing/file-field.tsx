import { FormField } from '@/components/records/form-field';
import { Input } from '@/components/ui/input';

/** Igual que AttachmentStorage::MAX_KB. */
const MAX_BYTES = 20 * 1024 * 1024;

/** Campo de archivo. El tipo y el contenido los comprueba Laravel. */
export function FileField({
    label,
    accept,
    hint,
    error,
    required = false,
}: {
    label: string;
    accept: string;
    hint: string;
    error?: string;
    required?: boolean;
}) {
    return (
        <FormField
            id="file"
            label={label}
            required={required}
            error={error}
            hint={hint}
        >
            <Input
                id="file"
                name="file"
                type="file"
                accept={accept}
                required={required}
                onChange={({ target }) =>
                    // Evita enviar un archivo que el servidor rechazará.
                    target.setCustomValidity(
                        (target.files?.[0]?.size ?? 0) > MAX_BYTES
                            ? 'El archivo no puede superar los 20 MB.'
                            : '',
                    )
                }
            />
        </FormField>
    );
}

/** Comprobante de un pago. */
export function ReceiptField(props: { error?: string; required?: boolean }) {
    return (
        <FileField
            label="Comprobante"
            accept=".pdf,.jpg,.jpeg,.png,.webp"
            hint="PDF, JPG, PNG o WebP, hasta 20 MB. Solo lo ven quienes tienen acceso a los pagos."
            {...props}
        />
    );
}

/** PDF de una factura emitida fuera del sistema. */
export function InvoiceFileField(props: {
    error?: string;
    required?: boolean;
}) {
    return (
        <FileField
            label="PDF de la factura"
            accept=".pdf"
            hint="Hasta 20 MB. Solo lo ven quienes tienen acceso a los pagos."
            {...props}
        />
    );
}
