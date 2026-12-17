import { FormField } from '@/components/records/form-field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { ObligationDetail, Option } from '@/types';
import { OptionSelect } from '@/components/records/option-select';

/** Datos de una cuenta por cobrar que se pueden corregir. */
export function ObligationFields({
    errors,
    serviceTypes,
    minDue,
    obligation,
}: {
    errors: Record<string, string>;
    serviceTypes: Option[];
    minDue: string;
    obligation?: ObligationDetail;
}) {
    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <FormField
                id="concept"
                label="Concepto"
                required
                error={errors.concept}
                className="sm:col-span-2"
            >
                <Input
                    id="concept"
                    name="concept"
                    defaultValue={obligation?.concept}
                    maxLength={150}
                    required
                />
            </FormField>
            <FormField
                id="service_type"
                label="Tipo de servicio"
                required
                error={errors.service_type}
                className="sm:col-span-2"
            >
                <OptionSelect
                    name="service_type"
                    items={serviceTypes}
                    defaultValue={obligation?.serviceType}
                    placeholder="Selecciona el servicio"
                />
            </FormField>
            <FormField
                id="amount"
                label={
                    obligation ? `Importe (${obligation.currency})` : 'Importe'
                }
                required
                error={errors.amount}
                hint={
                    obligation?.fixedAmount
                        ? 'Viene de una suscripción, un proyecto o un mantenimiento: no se cambia desde aquí.'
                        : obligation &&
                          'No se puede cambiar si ya tiene pagos aplicados.'
                }
            >
                <Input
                    id="amount"
                    name="amount"
                    type="number"
                    inputMode="decimal"
                    min="0.01"
                    step="0.01"
                    defaultValue={obligation?.amount}
                    readOnly={obligation?.fixedAmount}
                    required
                />
            </FormField>
            <FormField
                id="due_on"
                label="Fecha de vencimiento"
                required
                error={errors.due_on}
            >
                <Input
                    id="due_on"
                    name="due_on"
                    type="date"
                    min={minDue}
                    defaultValue={obligation?.dueOn}
                    required
                />
            </FormField>
            <FormField
                id="description"
                label="Descripción"
                error={errors.description}
                className="sm:col-span-2"
            >
                <Textarea
                    id="description"
                    name="description"
                    defaultValue={obligation?.description ?? ''}
                    rows={3}
                    maxLength={500}
                />
            </FormField>
        </div>
    );
}
