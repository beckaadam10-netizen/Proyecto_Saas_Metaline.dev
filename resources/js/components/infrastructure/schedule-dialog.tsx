import type { ReactNode } from 'react';
import { useState } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { store, update } from '@/routes/infrastructure/schedules';
import type { BackupFormOptions, BackupSchedule } from '@/types';
import { BackupTargetFields } from './backup-target-fields';

/** Alta o edición de una política de respaldo. */
export function ScheduleDialog({
    options,
    schedule,
    trigger,
}: {
    options: BackupFormOptions;
    schedule?: BackupSchedule;
    trigger: ReactNode;
}) {
    const [frequency, setFrequency] = useState(schedule?.frequency ?? 'diaria');

    return (
        <EntityDialog
            trigger={trigger}
            title={schedule ? `Editar ${schedule.name}` : 'Nueva política'}
            description="Define cada cuánto debe haber un respaldo. El panel avisa si falta; no hace la copia ni borra las antiguas."
            submitLabel={schedule ? 'Guardar cambios' : 'Registrar'}
            form={schedule ? update.form(schedule.id) : store.form()}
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
                            defaultValue={schedule?.name ?? ''}
                            placeholder="Respaldo diario de la base"
                            maxLength={120}
                            required
                        />
                    </FormField>
                    <BackupTargetFields
                        options={options}
                        target={
                            schedule && {
                                kind: schedule.targetKind,
                                id: schedule.targetId,
                                name: schedule.targetName,
                            }
                        }
                        type={schedule?.type}
                        errors={errors}
                    />
                    <FormField
                        id="frequency"
                        label="Frecuencia"
                        required
                        error={errors.frequency}
                    >
                        <OptionSelect
                            name="frequency"
                            items={options.frequencies}
                            value={frequency}
                            onValueChange={setFrequency}
                        />
                    </FormField>
                    {frequency !== 'manual' && (
                        <FormField
                            id="next_run_on"
                            label="Próxima ejecución"
                            required
                            error={errors.next_run_on}
                            hint="Avanza sola al completar cada respaldo."
                        >
                            <Input
                                id="next_run_on"
                                name="next_run_on"
                                type="date"
                                defaultValue={schedule?.nextRunOn ?? ''}
                                required
                            />
                        </FormField>
                    )}
                    <FormField
                        id="retention_days"
                        label="Conservar (días)"
                        error={errors.retention_days}
                        hint="Vacío: sin límite."
                    >
                        <Input
                            id="retention_days"
                            name="retention_days"
                            type="number"
                            min={1}
                            max={3650}
                            defaultValue={schedule?.retentionDays ?? ''}
                        />
                    </FormField>
                    <FormField
                        id="storage"
                        label="Dónde se guarda"
                        required
                        error={errors.storage}
                    >
                        <OptionSelect
                            name="storage"
                            items={options.storages}
                            defaultValue={schedule?.storage}
                            placeholder="Selecciona"
                        />
                    </FormField>
                    <FormField
                        id="location"
                        label="Ubicación"
                        error={errors.location}
                        hint="Carpeta o bucket, sin claves."
                        className="sm:col-span-2"
                    >
                        <Input
                            id="location"
                            name="location"
                            defaultValue={schedule?.location ?? ''}
                            maxLength={255}
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="notes"
                        label="Observaciones"
                        error={errors.notes}
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="notes"
                            name="notes"
                            defaultValue={schedule?.notes ?? ''}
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
