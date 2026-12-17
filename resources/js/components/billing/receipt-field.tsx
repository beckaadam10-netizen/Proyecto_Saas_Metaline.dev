import { FormField } from '@/components/records/form-field';
import { Input } from '@/components/ui/input';

/** Igual que PaymentAttachmentService::MAX_KB. */
const MAX_BYTES = 20 * 1024 * 1024;

/** Comprobante de un pago. El tipo y el contenido los comprueba Laravel. */
export function ReceiptField({
    error,
    required = false,
}: {
    error?: string;
    required?: boolean;
}) {
    return (
        <FormField
            id="file"
            label="Comprobante"
            required={required}
            error={error}
            hint="PDF, JPG, PNG o WebP, hasta 20 MB. Solo lo ven quienes tienen acceso a los pagos."
        >
            <Input
                id="file"
                name="file"
                type="file"
                accept=".pdf,.jpg,.jpeg,.png,.webp"
                required={required}
                onChange={({ target }) =>
                    // Evita enviar un archivo que el servidor rechazará.
                    target.setCustomValidity(
                        (target.files?.[0]?.size ?? 0) > MAX_BYTES
                            ? 'El comprobante no puede superar los 20 MB.'
                            : '',
                    )
                }
            />
        </FormField>
    );
}
