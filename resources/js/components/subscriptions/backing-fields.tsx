import { useState } from 'react';
import { FormField } from '@/components/records/form-field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { todayIsoDate } from '@/lib/format';

const OPTIONS = [
    {
        value: 'pagado',
        label: 'Pago verificado',
        text: 'Comprobaste que el dinero llegó.',
    },
    {
        value: 'autorizado',
        label: 'Autorizar sin pago',
        text: 'Queda registrado quién lo autorizó y por qué.',
    },
];

/**
 * Respaldo obligatorio para activar o renovar. Un aviso de pago sin
 * comprobar no es suficiente.
 */
export function BackingFields({ errors }: { errors: Record<string, string> }) {
    const [backing, setBacking] = useState('pagado');

    return (
        <fieldset className="space-y-4">
            <legend className="mb-2 text-sm font-medium">
                Respaldo del período
            </legend>
            <div className="grid gap-3 sm:grid-cols-2">
                {OPTIONS.map((option) => (
                    <label
                        key={option.value}
                        className="flex cursor-pointer items-start gap-2.5 rounded-lg border border-border p-3 text-sm has-[:checked]:border-primary has-[:checked]:bg-accent/50"
                    >
                        <input
                            type="radio"
                            name="backing"
                            value={option.value}
                            checked={backing === option.value}
                            onChange={() => setBacking(option.value)}
                            className="mt-0.5 size-4 accent-primary"
                        />
                        <span>
                            <span className="font-medium">{option.label}</span>
                            <span className="mt-0.5 block text-xs text-muted-foreground">
                                {option.text}
                            </span>
                        </span>
                    </label>
                ))}
            </div>

            {backing === 'pagado' ? (
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField
                        id="paid_on"
                        label="Fecha del pago"
                        required
                        error={errors.paid_on}
                    >
                        <Input
                            id="paid_on"
                            name="paid_on"
                            type="date"
                            defaultValue={todayIsoDate()}
                            max={todayIsoDate()}
                            required
                        />
                    </FormField>
                    <FormField
                        id="payment_reference"
                        label="Referencia"
                        required
                        error={errors.payment_reference}
                        hint="Recibo, transferencia o factura."
                    >
                        <Input
                            id="payment_reference"
                            name="payment_reference"
                            maxLength={100}
                            required
                            autoComplete="off"
                        />
                    </FormField>
                </div>
            ) : (
                <FormField
                    id="authorization_reason"
                    label="Motivo de la autorización"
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
        </fieldset>
    );
}
