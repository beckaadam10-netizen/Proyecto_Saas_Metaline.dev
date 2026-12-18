import type { ReactNode } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { nowLocal } from '@/lib/format';
import { store } from '@/routes/infrastructure/backups';
import type { BackupFormOptions, BackupSchedule } from '@/types';
import type { BackupTarget } from './backup-target-fields';
import { BackupTargetFields } from './backup-target-fields';

/**
 * Registro de un respaldo. Nace programado; después se anota cómo salió.
 * Desde una política, ella fija qué se copia.
 */
export function BackupDialog({
    options,
    schedule,
    target,
    trigger,
}: {
    options: BackupFormOptions;
    schedule?: BackupSchedule;
    target?: BackupTarget;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title="Registrar respaldo"
            description={
                schedule
                    ? `${schedule.typeLabel} de ${schedule.targetName}. El panel no hace la copia: anota la que hace el equipo.`
                    : 'El panel no hace la copia: anota la que hace el equipo. Después registras si se completó.'
            }
            submitLabel="Registrar"
            form={store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    {schedule && (
                        <input
                            type="hidden"
                            name="backup_schedule_id"
                            value={schedule.id}
                        />
                    )}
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
                    {!schedule && (
                        <BackupTargetFields
                            options={options}
                            target={target}
                            errors={errors}
                        />
                    )}
                    <FormField
                        id="scheduled_for"
                        label="Fecha y hora"
                        required
                        error={errors.scheduled_for}
                    >
                        <Input
                            id="scheduled_for"
                            name="scheduled_for"
                            type="datetime-local"
                            defaultValue={nowLocal()}
                            required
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
                        hint="Carpeta, bucket o nombre de la copia. Sin claves ni enlaces con contraseña."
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
