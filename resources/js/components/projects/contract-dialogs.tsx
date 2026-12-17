import type { ReactNode } from 'react';
import { useState } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { todayIsoDate } from '@/lib/format';
import { renew, store, update } from '@/routes/projects/maintenance';
import type {
    MaintenanceContractDetail,
    MaintenanceFormOptions,
} from '@/types';

/** Último día de un período de un año que empieza en esa fecha. */
function yearFrom(start: string): string {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(start)) {
        return '';
    }

    const [year, month, day] = start.split('-').map(Number);

    return new Date(Date.UTC(year + 1, month - 1, day - 1))
        .toISOString()
        .slice(0, 10);
}

/** Contrato nuevo. Con projectId, el proyecto ya está elegido. */
export function NewContractDialog({
    options,
    projectId,
    trigger,
}: {
    options: MaintenanceFormOptions;
    projectId?: number;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title="Nuevo contrato de mantenimiento"
            description="Las cuotas se cobran por adelantado: su cuenta se genera sola 10 días antes de que empiecen."
            submitLabel="Registrar contrato"
            form={store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    {projectId ? (
                        <input
                            type="hidden"
                            name="project_id"
                            value={projectId}
                        />
                    ) : (
                        <FormField
                            id="project_id"
                            label="Proyecto"
                            required
                            error={errors.project_id}
                            className="sm:col-span-2"
                        >
                            <OptionSelect
                                name="project_id"
                                items={options.projects}
                                placeholder="Selecciona un proyecto"
                            />
                        </FormField>
                    )}
                    <TextFields errors={errors} />
                    <TermFields
                        errors={errors}
                        options={options}
                        startsOn={todayIsoDate()}
                    />
                    <FormField
                        id="currency"
                        label="Moneda"
                        required
                        error={errors.currency}
                    >
                        <OptionSelect
                            name="currency"
                            items={options.currencies}
                            defaultValue="BOB"
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

export function EditContractDialog({
    contract,
    trigger,
}: {
    contract: MaintenanceContractDetail;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title="Editar contrato"
            description="Las fechas y el precio solo cambian con una renovación."
            submitLabel="Guardar cambios"
            form={update.form(contract.id)}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <TextFields errors={errors} contract={contract} />
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

export function RenewContractDialog({
    contract,
    options,
    trigger,
}: {
    contract: MaintenanceContractDetail;
    options: MaintenanceFormOptions;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title={`Renovar ${contract.code}`}
            description="Registra un período nuevo. El anterior y su precio se conservan."
            submitLabel="Renovar contrato"
            form={renew.form(contract.id)}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <TermFields
                        errors={errors}
                        options={options}
                        startsOn={contract.nextStartsOn}
                        billingPeriod={contract.billingPeriod}
                        price={contract.price ?? undefined}
                        startHint={
                            contract.status === 'vencido'
                                ? 'Si hubo una pausa, elige desde cuándo se retoma.'
                                : 'El día siguiente al final actual.'
                        }
                    />
                    <FormField
                        id="notes"
                        label="Observaciones"
                        error={errors.notes}
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="notes"
                            name="notes"
                            rows={2}
                            maxLength={230}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

function TextFields({
    errors,
    contract,
}: {
    errors: Record<string, string>;
    contract?: MaintenanceContractDetail;
}) {
    return (
        <>
            <FormField
                id="name"
                label="Servicio"
                required
                error={errors.name}
                className="sm:col-span-2"
            >
                <Input
                    id="name"
                    name="name"
                    defaultValue={contract?.name}
                    maxLength={150}
                    required
                />
            </FormField>
            <FormField
                id="scope"
                label="Alcance"
                error={errors.scope}
                hint="Qué incluye y qué no."
                className="sm:col-span-2"
            >
                <Textarea
                    id="scope"
                    name="scope"
                    defaultValue={contract?.scope ?? ''}
                    rows={3}
                    maxLength={5000}
                />
            </FormField>
            <FormField
                id="conditions"
                label="Condiciones"
                error={errors.conditions}
                className="sm:col-span-2"
            >
                <Textarea
                    id="conditions"
                    name="conditions"
                    defaultValue={contract?.conditions ?? ''}
                    rows={2}
                    maxLength={5000}
                />
            </FormField>
        </>
    );
}

function TermFields({
    errors,
    options,
    startsOn,
    billingPeriod = 'mensual',
    price,
    startHint,
}: {
    errors: Record<string, string>;
    options: MaintenanceFormOptions;
    startsOn: string;
    billingPeriod?: string;
    price?: number;
    startHint?: string;
}) {
    const [start, setStart] = useState(startsOn);
    const [end, setEnd] = useState(yearFrom(startsOn));

    return (
        <>
            <FormField
                id="starts_on"
                label="Inicio"
                required
                error={errors.starts_on}
                hint={startHint}
            >
                <Input
                    id="starts_on"
                    name="starts_on"
                    type="date"
                    value={start}
                    onChange={(event) => {
                        // Mantiene el año propuesto mientras no se cambie el final.
                        if (end === yearFrom(start)) {
                            setEnd(yearFrom(event.target.value));
                        }

                        setStart(event.target.value);
                    }}
                    required
                />
            </FormField>
            <FormField
                id="ends_on"
                label="Final"
                required
                error={errors.ends_on}
                hint="Último día cubierto."
            >
                <Input
                    id="ends_on"
                    name="ends_on"
                    type="date"
                    min={start}
                    value={end}
                    onChange={(event) => setEnd(event.target.value)}
                    required
                />
            </FormField>
            <FormField
                id="billing_period"
                label="Forma de cobro"
                required
                error={errors.billing_period}
            >
                <OptionSelect
                    name="billing_period"
                    items={options.periods}
                    defaultValue={billingPeriod}
                />
            </FormField>
            <FormField
                id="price"
                label="Precio por cuota"
                required
                error={errors.price}
                hint="0 si es una garantía sin costo."
            >
                <Input
                    id="price"
                    name="price"
                    type="number"
                    inputMode="decimal"
                    min="0"
                    step="0.01"
                    defaultValue={price}
                    required
                />
            </FormField>
        </>
    );
}
