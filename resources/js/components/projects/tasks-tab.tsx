import {
    ArrowDown,
    ArrowUp,
    Check,
    KanbanSquare,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { ActionButton } from '@/components/records/action-button';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import {
    defaults,
    destroy as destroyStage,
    move,
    store as storeStage,
    update as updateStage,
} from '@/routes/projects/stages';
import { destroy, finish, store, update } from '@/routes/projects/tasks';
import type { ProjectStage, ProjectTask, WorkOptions } from '@/types';
import { PriorityLabel } from './project-badges';
import { ResponsibleSelect } from './responsible-select';
import { ProgressBar, WorkBadge } from './work-badges';

/** Etapas con sus tareas. El avance es el promedio de las tareas. */
export function TasksTab({
    projectId,
    stages,
    progress,
    options,
    canManage,
}: {
    projectId: number;
    stages: ProjectStage[];
    progress: number | null;
    options: WorkOptions;
    canManage: boolean;
}) {
    const addStage = canManage && (
        <StageDialog
            projectId={projectId}
            trigger={
                <Button variant="outline" size="sm">
                    <Plus />
                    Agregar etapa
                </Button>
            }
        />
    );

    if (stages.length === 0) {
        return (
            <TabEmptyState
                icon={KanbanSquare}
                title="Sin etapas ni tareas"
                text="Organiza el trabajo en etapas. Las habituales son análisis, diseño, desarrollo, pruebas, implementación y entrega."
                action={
                    canManage && (
                        <div className="flex flex-wrap justify-center gap-2">
                            {addStage}
                            <ActionButton
                                variant="default"
                                action={defaults(projectId)}
                            >
                                Crear las etapas habituales
                            </ActionButton>
                        </div>
                    )
                }
            />
        );
    }

    return (
        <div className="space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div className="min-w-56 flex-1 sm:max-w-md">
                    <p className="mb-1.5 text-sm font-medium">
                        Avance del proyecto
                    </p>
                    {progress === null ? (
                        <p className="text-xs text-muted-foreground">
                            Se calculará con las tareas que agregues.
                        </p>
                    ) : (
                        <ProgressBar
                            value={progress}
                            label="Avance del proyecto"
                        />
                    )}
                </div>
                {addStage}
            </div>

            {stages.map((stage, index) => (
                <section
                    key={stage.id}
                    aria-label={`Etapa ${stage.name}`}
                    className="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <header className="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-muted/40 px-5 py-3">
                        <div className="flex min-w-0 flex-wrap items-center gap-x-4 gap-y-1">
                            <h2 className="text-sm font-semibold">
                                {stage.name}
                            </h2>
                            {stage.progress !== null && (
                                <ProgressBar
                                    value={stage.progress}
                                    label={`Avance de ${stage.name}`}
                                    className="w-36"
                                />
                            )}
                        </div>
                        {canManage && (
                            <div className="flex items-center gap-0.5">
                                <ActionButton
                                    action={move({
                                        project: projectId,
                                        stage: stage.id,
                                    })}
                                    data={{ direction: 'arriba' }}
                                    disabled={index === 0}
                                    aria-label={`Subir ${stage.name}`}
                                >
                                    <ArrowUp />
                                </ActionButton>
                                <ActionButton
                                    action={move({
                                        project: projectId,
                                        stage: stage.id,
                                    })}
                                    data={{ direction: 'abajo' }}
                                    disabled={index === stages.length - 1}
                                    aria-label={`Bajar ${stage.name}`}
                                >
                                    <ArrowDown />
                                </ActionButton>
                                <StageDialog
                                    projectId={projectId}
                                    stage={stage}
                                    trigger={
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            aria-label={`Cambiar el nombre de ${stage.name}`}
                                        >
                                            <Pencil />
                                        </Button>
                                    }
                                />
                                {stage.tasks.length === 0 && (
                                    <ConfirmAction
                                        trigger={
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                aria-label={`Quitar ${stage.name}`}
                                            >
                                                <Trash2 />
                                            </Button>
                                        }
                                        title={`Quitar la etapa ${stage.name}`}
                                        description="Solo se puede quitar una etapa que nunca tuvo tareas."
                                        confirmLabel="Quitar etapa"
                                        form={destroyStage.form({
                                            project: projectId,
                                            stage: stage.id,
                                        })}
                                        destructive
                                    />
                                )}
                                <TaskDialog
                                    projectId={projectId}
                                    stages={stages}
                                    stageId={stage.id}
                                    options={options}
                                    trigger={
                                        <Button variant="outline" size="sm">
                                            <Plus />
                                            Tarea
                                        </Button>
                                    }
                                />
                            </div>
                        )}
                    </header>

                    {stage.tasks.length === 0 ? (
                        <p className="px-5 py-4 text-sm text-muted-foreground">
                            Sin tareas.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border">
                            {stage.tasks.map((task) => (
                                <TaskRow
                                    key={task.id}
                                    projectId={projectId}
                                    stages={stages}
                                    options={options}
                                    task={task}
                                    canManage={canManage}
                                />
                            ))}
                        </ul>
                    )}
                </section>
            ))}
        </div>
    );
}

function TaskRow({
    projectId,
    stages,
    options,
    task,
    canManage,
}: {
    projectId: number;
    stages: ProjectStage[];
    options: WorkOptions;
    task: ProjectTask;
    canManage: boolean;
}) {
    const ids = { project: projectId, task: task.id };
    const open = task.status !== 'terminada' && task.status !== 'cancelada';

    return (
        <li className="flex flex-col gap-3 px-5 py-4 text-sm lg:flex-row lg:items-center lg:justify-between">
            <div className="min-w-0">
                <p
                    className={cn(
                        'font-medium',
                        task.status === 'cancelada' &&
                            'text-muted-foreground line-through',
                    )}
                >
                    {task.name}
                </p>
                {task.description && (
                    <p className="mt-0.5 whitespace-pre-line text-muted-foreground">
                        {task.description}
                    </p>
                )}
                <p className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                    <span>{task.responsible ?? 'Sin asignar'}</span>
                    <PriorityLabel
                        priority={task.priority}
                        label={task.priorityLabel}
                    />
                    {task.dueOn && (
                        <span
                            className={
                                task.isLate
                                    ? 'text-destructive-foreground'
                                    : undefined
                            }
                        >
                            {task.isLate ? 'Atrasada, vencía' : 'Vence'} el{' '}
                            {formatDate(task.dueOn)}
                        </span>
                    )}
                </p>
                {task.notes && (
                    <p className="mt-1 text-xs whitespace-pre-line text-muted-foreground">
                        {task.notes}
                    </p>
                )}
            </div>
            <div className="flex shrink-0 flex-wrap items-center gap-x-3 gap-y-2">
                {(task.status === 'en_curso' ||
                    task.status === 'bloqueada') && (
                    <ProgressBar
                        value={task.progress}
                        label={`Avance de ${task.name}`}
                        className="w-32"
                    />
                )}
                <WorkBadge status={task.status} label={task.statusLabel} />
                {canManage && (
                    <div className="flex items-center gap-0.5">
                        {open && (
                            <ActionButton
                                variant="outline"
                                action={finish(ids)}
                                aria-label={`Terminar ${task.name}`}
                            >
                                <Check />
                                Terminar
                            </ActionButton>
                        )}
                        <TaskDialog
                            projectId={projectId}
                            stages={stages}
                            stageId={task.stageId}
                            options={options}
                            task={task}
                            trigger={
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    aria-label={`Editar ${task.name}`}
                                >
                                    <Pencil />
                                </Button>
                            }
                        />
                        <ConfirmAction
                            trigger={
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    aria-label={`Quitar ${task.name}`}
                                >
                                    <Trash2 />
                                </Button>
                            }
                            title="Quitar tarea"
                            description="Si ya no se va a hacer, márcala como Cancelada para conservarla. Quítala solo si se anotó por error."
                            confirmLabel="Quitar"
                            form={destroy.form(ids)}
                            destructive
                        />
                    </div>
                )}
            </div>
        </li>
    );
}

function StageDialog({
    projectId,
    stage,
    trigger,
}: {
    projectId: number;
    stage?: ProjectStage;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title={stage ? 'Cambiar nombre de la etapa' : 'Agregar etapa'}
            submitLabel={stage ? 'Guardar' : 'Agregar etapa'}
            form={
                stage
                    ? updateStage.form({ project: projectId, stage: stage.id })
                    : storeStage.form(projectId)
            }
        >
            {(errors) => (
                <div className="space-y-4">
                    <FormField
                        id="name"
                        label="Nombre"
                        required
                        error={errors.name}
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={stage?.name}
                            maxLength={80}
                            required
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

function TaskDialog({
    projectId,
    stages,
    stageId,
    options,
    task,
    trigger,
}: {
    projectId: number;
    stages: ProjectStage[];
    stageId: number;
    options: WorkOptions;
    task?: ProjectTask;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title={task ? 'Editar tarea' : 'Agregar tarea'}
            submitLabel={task ? 'Guardar cambios' : 'Agregar tarea'}
            form={
                task
                    ? update.form({ project: projectId, task: task.id })
                    : store.form(projectId)
            }
        >
            {(errors) => (
                <TaskFields
                    stages={stages}
                    stageId={stageId}
                    options={options}
                    task={task}
                    errors={errors}
                />
            )}
        </EntityDialog>
    );
}

function TaskFields({
    stages,
    stageId,
    options,
    task,
    errors,
}: {
    stages: ProjectStage[];
    stageId: number;
    options: WorkOptions;
    task?: ProjectTask;
    errors: Record<string, string>;
}) {
    const [status, setStatus] = useState<string>(task?.status ?? 'pendiente');
    // El avance solo se escribe mientras se trabaja en ella.
    const working = status === 'en_curso' || status === 'bloqueada';

    return (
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
                    defaultValue={task?.name}
                    maxLength={150}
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
                    defaultValue={task?.description ?? ''}
                    rows={2}
                    maxLength={5000}
                />
            </FormField>
            <FormField
                id="stage_id"
                label="Etapa"
                required
                error={errors.stage_id}
            >
                <OptionSelect
                    name="stage_id"
                    items={stages.map((stage) => ({
                        value: String(stage.id),
                        label: stage.name,
                    }))}
                    defaultValue={String(stageId)}
                />
            </FormField>
            <FormField
                id="responsible"
                label="Responsable"
                error={errors.responsible_id}
            >
                <ResponsibleSelect
                    items={options.responsibles}
                    defaultValue={task?.responsibleId}
                />
            </FormField>
            <FormField
                id="status"
                label="Estado"
                required
                error={errors.status}
            >
                <OptionSelect
                    name="status"
                    items={options.taskStatuses}
                    value={status}
                    onValueChange={setStatus}
                />
            </FormField>
            <FormField
                id="progress"
                label="Avance (%)"
                required={working}
                error={errors.progress}
                hint={
                    working
                        ? 'De 0 a 99. El 100 lo da terminarla.'
                        : status === 'terminada'
                          ? 'Terminada: 100 %.'
                          : status === 'cancelada'
                            ? 'Cancelada: no cuenta para el avance.'
                            : 'Pendiente: 0 %.'
                }
            >
                {working ? (
                    <Input
                        id="progress"
                        name="progress"
                        type="number"
                        min={0}
                        max={99}
                        defaultValue={Math.min(99, task?.progress ?? 0)}
                        required
                    />
                ) : (
                    <>
                        <Input
                            id="progress"
                            value={status === 'terminada' ? 100 : 0}
                            disabled
                            readOnly
                        />
                        <input
                            type="hidden"
                            name="progress"
                            value={status === 'terminada' ? 100 : 0}
                        />
                    </>
                )}
            </FormField>
            <FormField
                id="priority"
                label="Prioridad"
                required
                error={errors.priority}
                className="sm:col-span-2"
            >
                <OptionSelect
                    name="priority"
                    items={options.priorities}
                    defaultValue={task?.priority ?? 'media'}
                />
            </FormField>
            <FormField id="starts_on" label="Inicio" error={errors.starts_on}>
                <Input
                    id="starts_on"
                    name="starts_on"
                    type="date"
                    defaultValue={task?.startsOn ?? ''}
                />
            </FormField>
            <FormField id="due_on" label="Fecha límite" error={errors.due_on}>
                <Input
                    id="due_on"
                    name="due_on"
                    type="date"
                    defaultValue={task?.dueOn ?? ''}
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
                    defaultValue={task?.notes ?? ''}
                    rows={2}
                    maxLength={2000}
                />
            </FormField>
            <RecordError errors={errors} />
        </div>
    );
}
