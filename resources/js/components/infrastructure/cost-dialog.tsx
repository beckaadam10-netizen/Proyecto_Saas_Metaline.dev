import type { ReactNode } from 'react';
import { useState } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { store, update } from '@/routes/infrastructure/costs';
import type { CostFormOptions, InfrastructureCostDetail } from '@/types';
import { OptionalSelect } from './optional-select';

/** Alta o edición de un costo: lo que se espera pagar cada periodo. */
export function CostDialog({
    options,
    cost,
    trigger,
}: {
    options: CostFormOptions;
    cost?: InfrastructureCostDetail;
    trigger: ReactNode;
}) {
    const [installation, setInstallation] = useState<string | null>(
        cost?.installationId ? String(cost.installationId) : null,
    );

    return (
        <EntityDialog
            trigger={trigger}
            title={cost ? `Editar ${cost.name}` : 'Registrar costo'}
            description="Anota lo que esperas pagar. Cada pago real se registra después, en su ficha."
            submitLabel={cost ? 'Guardar cambios' : 'Registrar'}
            form={cost ? update.form(cost.id) : store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Nombre"
                        required
                        error={errors.name}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={cost?.name ?? ''}
                            placeholder="VPS de producción"
                            maxLength={120}
                            required
                        />
                    </FormField>
                    <FormField
                        id="category"
                        label="Servicio"
                        required
                        error={errors.category}
                    >
                        <OptionSelect
                            name="category"
                            items={options.categories}
                            defaultValue={cost?.category ?? 'servidor'}
                        />
                    </FormField>
                    <FormField
                        id="provider_id"
                        label="Proveedor"
                        error={errors.provider_id}
                        hint="Vacío: el del servidor elegido."
                    >
                        <OptionalSelect
                            name="provider_id"
                            items={options.providers}
                            emptyLabel="Sin indicar"
                            defaultValue={cost?.providerId}
                        />
                    </FormField>
                    <FormField
                        id="amount"
                        label="Importe de cada pago"
                        required
                        error={errors.amount}
                    >
                        <Input
                            id="amount"
                            name="amount"
                            type="number"
                            min="0.01"
                            step="0.01"
                            inputMode="decimal"
                            defaultValue={cost?.amount ?? ''}
                            required
                        />
                    </FormField>
                    <FormField
                        id="currency"
                        label="Moneda"
                        required
                        error={errors.currency}
                    >
                        <OptionSelect
                            name="currency"
                            items={options.currencies}
                            defaultValue={cost?.currency ?? 'USD'}
                        />
                    </FormField>
                    <FormField
                        id="cycle"
                        label="Frecuencia"
                        required
                        error={errors.cycle}
                    >
                        <OptionSelect
                            name="cycle"
                            items={options.cycles}
                            defaultValue={cost?.cycle ?? 'mensual'}
                        />
                    </FormField>
                    <FormField
                        id="next_due_on"
                        label="Próximo vencimiento"
                        error={errors.next_due_on}
                        hint="Avanza solo al registrar cada pago."
                    >
                        <Input
                            id="next_due_on"
                            name="next_due_on"
                            type="date"
                            defaultValue={cost?.nextDueOn ?? ''}
                        />
                    </FormField>
                    <FormField
                        id="server_id"
                        label="Servidor"
                        error={errors.server_id}
                    >
                        <OptionalSelect
                            name="server_id"
                            items={options.servers}
                            emptyLabel="Ninguno"
                            defaultValue={cost?.serverId}
                        />
                    </FormField>
                    <FormField
                        id="installation_id"
                        label="Instalación"
                        error={errors.installation_id}
                        hint="Solo si el gasto es todo de ella."
                    >
                        <OptionalSelect
                            name="installation_id"
                            items={options.installations}
                            emptyLabel="Compartido o ninguna"
                            defaultValue={cost?.installationId}
                            onChange={setInstallation}
                        />
                    </FormField>
                    {installation === null && (
                        <FormField
                            id="product_id"
                            label="Producto SaaS"
                            error={errors.product_id}
                            hint="Solo si el gasto es todo de ese producto."
                            className="sm:col-span-2"
                        >
                            <OptionalSelect
                                name="product_id"
                                items={options.products}
                                emptyLabel="Compartido o ninguno"
                                defaultValue={cost?.productId}
                            />
                        </FormField>
                    )}
                    <FormField
                        id="notes"
                        label="Observaciones"
                        error={errors.notes}
                        hint="Sin números de tarjeta ni contraseñas."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="notes"
                            name="notes"
                            defaultValue={cost?.notes ?? ''}
                            rows={2}
                            maxLength={3000}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}
