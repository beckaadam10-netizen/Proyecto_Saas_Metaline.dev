import type { ReactNode } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { todayIsoDate } from '@/lib/format';
import { store, update } from '@/routes/projects/tickets';
import type { SupportTicketDetail, TicketFormOptions } from '@/types';
import { ResponsibleSelect } from './responsible-select';

/** Alta o edición de un ticket. Con projectId, el proyecto ya está elegido. */
export function TicketDialog({
    options,
    projectId,
    ticket,
    trigger,
}: {
    options: TicketFormOptions;
    projectId?: number;
    ticket?: SupportTicketDetail;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title={ticket ? `Editar ${ticket.code}` : 'Nuevo ticket'}
            submitLabel={ticket ? 'Guardar cambios' : 'Registrar ticket'}
            form={ticket ? update.form(ticket.id) : store.form()}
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
                        !ticket && (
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
                        )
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
                            defaultValue={ticket?.title}
                            maxLength={150}
                            required
                        />
                    </FormField>
                    <FormField
                        id="description"
                        label="Descripción"
                        error={errors.description}
                        hint="Qué pasa, dónde y desde cuándo. Sin contraseñas ni claves."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="description"
                            name="description"
                            defaultValue={ticket?.description ?? ''}
                            rows={4}
                            maxLength={5000}
                        />
                    </FormField>
                    <FormField
                        id="category"
                        label="Categoría"
                        required
                        error={errors.category}
                    >
                        <OptionSelect
                            name="category"
                            items={options.categories}
                            defaultValue={ticket?.category ?? 'error'}
                        />
                    </FormField>
                    <FormField
                        id="priority"
                        label="Prioridad"
                        required
                        error={errors.priority}
                    >
                        <OptionSelect
                            name="priority"
                            items={options.priorities}
                            defaultValue={ticket?.priority ?? 'media'}
                        />
                    </FormField>
                    <FormField
                        id="responsible"
                        label="Responsable"
                        error={errors.responsible_id}
                    >
                        <ResponsibleSelect
                            items={options.responsibles}
                            defaultValue={ticket?.responsibleId}
                        />
                    </FormField>
                    <FormField
                        id="reported_on"
                        label="Fecha del reporte"
                        required
                        error={errors.reported_on}
                    >
                        <Input
                            id="reported_on"
                            name="reported_on"
                            type="date"
                            max={todayIsoDate()}
                            defaultValue={ticket?.reportedOn ?? todayIsoDate()}
                            required
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}
