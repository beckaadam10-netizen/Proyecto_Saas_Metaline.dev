import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { FormField } from '@/components/records/form-field';
import { FormSection } from '@/components/records/form-section';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { todayIsoDate } from '@/lib/format';
import { index, show, store, update } from '@/routes/projects';
import type { Option, ProjectFormOptions, ProjectFormValues } from '@/types';

/** Radix no admite una opción vacía: se traduce al enviar. */
const NOBODY = 'nadie';

/** Alta y edición de un sistema a la medida. */
export function ProjectForm({
    project,
    clients,
    selectedClient,
    options,
    canViewBudget,
}: {
    project?: ProjectFormValues;
    clients?: Option[];
    selectedClient?: string | null;
    options: ProjectFormOptions;
    canViewBudget: boolean;
}) {
    const [responsible, setResponsible] = useState(
        project?.responsible_id || NOBODY,
    );
    const [requestedOn, setRequestedOn] = useState(
        project?.requested_on ?? todayIsoDate(),
    );
    const [startsOn, setStartsOn] = useState(project?.starts_on ?? '');

    return (
        <Form
            {...(project ? update.form(project.id) : store.form())}
            className="rounded-xl border border-border bg-card p-5 md:p-8"
            options={{ preserveScroll: true }}
        >
            {({ processing, errors }) => (
                <>
                    <FormSection
                        title="Proyecto"
                        description="Para quién es y qué se va a desarrollar."
                    >
                        <div className="grid gap-5 sm:grid-cols-2">
                            {project ? (
                                <div className="text-sm sm:col-span-2">
                                    <p className="text-xs text-muted-foreground">
                                        Cliente
                                    </p>
                                    <p className="mt-1 font-medium">
                                        {project.client}
                                    </p>
                                </div>
                            ) : (
                                <FormField
                                    id="client_id"
                                    label="Cliente"
                                    required
                                    error={errors.client_id}
                                    className="sm:col-span-2"
                                >
                                    <OptionSelect
                                        name="client_id"
                                        items={clients ?? []}
                                        defaultValue={
                                            selectedClient ?? undefined
                                        }
                                        placeholder="Selecciona un cliente"
                                    />
                                </FormField>
                            )}
                            <FormField
                                id="name"
                                label="Nombre del proyecto"
                                required
                                error={errors.name}
                                className="sm:col-span-2"
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={project?.name}
                                    maxLength={150}
                                    required
                                />
                            </FormField>
                            <FormField
                                id="system_type"
                                label="Tipo de sistema"
                                required
                                error={errors.system_type}
                            >
                                <OptionSelect
                                    name="system_type"
                                    items={options.systemTypes}
                                    defaultValue={project?.system_type}
                                    placeholder="Selecciona un tipo"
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
                                    defaultValue={project?.priority ?? 'media'}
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
                                    defaultValue={project?.description}
                                    rows={4}
                                    maxLength={5000}
                                />
                            </FormField>
                        </div>
                    </FormSection>

                    <FormSection
                        title="Plazos y responsable"
                        description="Las fechas se pueden completar más adelante."
                    >
                        <div className="grid gap-5 sm:grid-cols-2">
                            <FormField
                                id="responsible"
                                label="Responsable"
                                error={errors.responsible_id}
                            >
                                <OptionSelect
                                    id="responsible"
                                    items={[
                                        { value: NOBODY, label: 'Sin asignar' },
                                        ...options.responsibles,
                                    ]}
                                    value={responsible}
                                    onValueChange={setResponsible}
                                />
                                <input
                                    type="hidden"
                                    name="responsible_id"
                                    value={
                                        responsible === NOBODY
                                            ? ''
                                            : responsible
                                    }
                                />
                            </FormField>
                            <FormField
                                id="requested_on"
                                label="Fecha de solicitud"
                                required
                                error={errors.requested_on}
                            >
                                <Input
                                    id="requested_on"
                                    name="requested_on"
                                    type="date"
                                    value={requestedOn}
                                    onChange={(event) =>
                                        setRequestedOn(event.target.value)
                                    }
                                    max={todayIsoDate()}
                                    required
                                />
                            </FormField>
                            <FormField
                                id="starts_on"
                                label="Fecha de inicio"
                                error={errors.starts_on}
                            >
                                <Input
                                    id="starts_on"
                                    name="starts_on"
                                    type="date"
                                    min={requestedOn}
                                    value={startsOn}
                                    onChange={(event) =>
                                        setStartsOn(event.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                id="due_on"
                                label="Entrega estimada"
                                error={errors.due_on}
                            >
                                <Input
                                    id="due_on"
                                    name="due_on"
                                    type="date"
                                    min={startsOn || requestedOn}
                                    defaultValue={project?.due_on}
                                />
                            </FormField>
                        </div>
                    </FormSection>

                    {canViewBudget && (
                        <FormSection
                            title="Presupuesto"
                            description="El aprobado por el cliente. Hace falta para pasar el proyecto a Aprobado. Registrarlo no genera cobros."
                        >
                            <div className="grid gap-5 sm:grid-cols-2">
                                <FormField
                                    id="budget"
                                    label="Presupuesto aprobado"
                                    error={errors.budget}
                                >
                                    <Input
                                        id="budget"
                                        name="budget"
                                        type="number"
                                        inputMode="decimal"
                                        min="0.01"
                                        step="0.01"
                                        defaultValue={project?.budget}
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
                                        defaultValue={
                                            project?.currency ?? 'BOB'
                                        }
                                    />
                                </FormField>
                            </div>
                        </FormSection>
                    )}

                    <FormSection title="Notas internas">
                        <FormField
                            id="notes"
                            label="Observaciones"
                            error={errors.notes}
                            hint="No escribas contraseñas, claves ni accesos."
                        >
                            <Textarea
                                id="notes"
                                name="notes"
                                defaultValue={project?.notes}
                                rows={3}
                                maxLength={5000}
                            />
                        </FormField>
                    </FormSection>

                    <RecordError errors={errors as Record<string, string>} />
                    <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                        <Button variant="outline" asChild>
                            <Link href={project ? show(project.id) : index()}>
                                Volver
                            </Link>
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            {project ? 'Guardar cambios' : 'Registrar proyecto'}
                        </Button>
                    </div>

                    <FocusFirstError errors={errors} />
                </>
            )}
        </Form>
    );
}
