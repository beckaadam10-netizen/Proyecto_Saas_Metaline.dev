import type { ReactNode } from 'react';
import { OptionalSelect } from '@/components/infrastructure/optional-select';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { nowLocal } from '@/lib/format';
import { store, update } from '@/routes/security/incidents';
import type {
    IncidentDetail,
    IncidentFormOptions,
    IncidentFromEvent,
} from '@/types';

/** Registro o edición de un incidente; puede nacer de un evento. */
export function IncidentDialog({
    options,
    incident,
    fromEvent,
    trigger,
}: {
    options: IncidentFormOptions;
    incident?: IncidentDetail;
    fromEvent?: IncidentFromEvent | null;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            defaultOpen={Boolean(fromEvent)}
            title={incident ? `Editar ${incident.code}` : 'Registrar incidente'}
            description={
                fromEvent
                    ? 'Se vinculará con el evento elegido.'
                    : 'Algo que afectó o pudo afectar la seguridad y necesita seguimiento.'
            }
            submitLabel={incident ? 'Guardar cambios' : 'Registrar'}
            form={incident ? update.form(incident.id) : store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    {fromEvent && (
                        <input
                            type="hidden"
                            name="event_id"
                            value={fromEvent.eventId}
                        />
                    )}
                    <FormField
                        id="title"
                        label="Título"
                        required
                        error={errors.title}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="title"
                            name="title"
                            defaultValue={incident?.title ?? fromEvent?.title}
                            maxLength={150}
                            required
                        />
                    </FormField>
                    <FormField
                        id="type"
                        label="Tipo"
                        required
                        error={errors.type}
                    >
                        <OptionSelect
                            name="type"
                            items={options.types}
                            defaultValue={incident?.type}
                            placeholder="Selecciona un tipo"
                        />
                    </FormField>
                    <FormField
                        id="level"
                        label="Gravedad"
                        required
                        error={errors.level}
                    >
                        <OptionSelect
                            name="level"
                            items={options.levels}
                            defaultValue={incident?.level ?? fromEvent?.level}
                            placeholder="Selecciona"
                        />
                    </FormField>
                    <FormField
                        id="detected_at"
                        label="Detectado el"
                        required
                        error={errors.detected_at}
                    >
                        <Input
                            id="detected_at"
                            name="detected_at"
                            type="datetime-local"
                            defaultValue={
                                incident?.detectedAt.slice(0, 16) ??
                                fromEvent?.detectedAt ??
                                nowLocal()
                            }
                            required
                        />
                    </FormField>
                    <FormField
                        id="assigned_to"
                        label="Responsable"
                        error={errors.assigned_to}
                    >
                        <OptionalSelect
                            name="assigned_to"
                            items={options.assignees}
                            emptyLabel="Sin asignar"
                            defaultValue={incident?.assignedTo}
                        />
                    </FormField>
                    <FormField
                        id="description"
                        label="Qué pasó"
                        required
                        error={errors.description}
                        hint="Sin contraseñas ni claves."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="description"
                            name="description"
                            defaultValue={
                                incident?.description ?? fromEvent?.description
                            }
                            rows={5}
                            maxLength={5000}
                            required
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}
