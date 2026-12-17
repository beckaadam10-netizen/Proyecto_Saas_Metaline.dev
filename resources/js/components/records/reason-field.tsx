import { Textarea } from '@/components/ui/textarea';
import { FormField } from './form-field';

/** Motivo obligatorio de una operación sensible; queda en el historial. */
export function ReasonField({ errors }: { errors: Record<string, string> }) {
    return (
        <FormField id="reason" label="Motivo" required error={errors.reason}>
            <Textarea
                id="reason"
                name="reason"
                rows={3}
                maxLength={230}
                required
            />
        </FormField>
    );
}
