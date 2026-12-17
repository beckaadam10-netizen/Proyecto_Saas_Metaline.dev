import { FormField } from '@/components/records/form-field';
import { Textarea } from '@/components/ui/textarea';
import { formatCurrency } from '@/lib/format';
import type { SubscriptionCharge } from '@/types';

/** El próximo período ya está pagado y confirmado. */
export const isPaid = (charge: SubscriptionCharge | null) =>
    charge?.status === 'pagada';

/**
 * Respaldo para activar o renovar: el cobro pagado o, si falta, la
 * autorización de un administrador. Laravel comprueba el pago.
 */
export function BackingFields({
    charge,
    errors,
}: {
    charge: SubscriptionCharge | null;
    errors: Record<string, string>;
}) {
    const paid = isPaid(charge);
    const owes = charge !== null && charge.status !== 'cancelada';

    return (
        <div className="space-y-4">
            <input
                type="hidden"
                name="backing"
                value={paid ? 'pagado' : 'autorizado'}
            />
            <p className="rounded-lg border border-border bg-muted/50 p-3 text-sm">
                {paid
                    ? `Respaldado por ${charge?.code}, pagada por completo.`
                    : owes
                      ? `${charge.code} tiene un saldo de ${formatCurrency(charge.balance, charge.currency)}. Si lo autorizas, el cliente tendrá acceso y seguirá debiendo ese importe.`
                      : 'Este período no tiene un cobro abierto: se registrará sin pago.'}
            </p>
            {!paid && (
                <FormField
                    id="authorization_reason"
                    label="Motivo para autorizarlo sin pago"
                    required
                    error={errors.authorization_reason}
                >
                    <Textarea
                        id="authorization_reason"
                        name="authorization_reason"
                        rows={2}
                        maxLength={500}
                        required
                    />
                </FormField>
            )}
            {errors.backing && (
                <p role="alert" className="text-sm text-destructive-foreground">
                    {errors.backing}
                </p>
            )}
        </div>
    );
}
