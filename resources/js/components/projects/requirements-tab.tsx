import {
    CircleCheck,
    Import,
    ListChecks,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import type { ReactNode } from 'react';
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
import { formatDate, todayIsoDate } from '@/lib/format';
import {
    destroy,
    importMethod,
    store,
    update,
} from '@/routes/projects/requirements';
import type { ProjectRequirement, WorkOptions } from '@/types';
import { PriorityLabel } from './project-badges';
import { WorkBadge } from './work-badges';

/** Lo que pidió el cliente, agrupado por módulo. */
export function RequirementsTab({
    projectId,
    items,
    importable,
    options,
    canManage,
}: {
    projectId: number;
    items: ProjectRequirement[];
    importable: number;
    options: WorkOptions;
    canManage: boolean;
}) {
    const addButton = canManage && (
        <RequirementDialog
            projectId={projectId}
            options={options}
            trigger={
                <Button size="sm">
                    <Plus />
                    Agregar requerimiento
                </Button>
            }
        />
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={ListChecks}
                title="Sin requerimientos"
                text="Anota qué debe hacer el sistema y cuándo lo aprobó el cliente."
                action={
                    canManage && (
                        <div className="flex flex-wrap justify-center gap-2">
                            {importable > 0 && (
                                <ActionButton
                                    variant="outline"
                                    action={importMethod(projectId)}
                                >
                                    <Import />
                                    {`Traer ${importable} de la cotización`}
                                </ActionButton>
                            )}
                            {addButton}
                        </div>
                    )
                }
            />
        );
    }

    const modules = [...new Set(items.map((item) => item.module))];
    const approved = items.filter((item) => item.approvedOn).length;

    return (
        <div className="space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">
                    {approved} de {items.length}{' '}
                    {items.length === 1 ? 'aprobado' : 'aprobados'} por el
                    cliente
                </p>
                {addButton}
            </div>

            {modules.map((module) => (
                <section key={module ?? ''} className="space-y-2.5">
                    {(modules.length > 1 || module) && (
                        <h2 className="text-sm font-semibold">
                            {module ?? 'Sin módulo'}
                        </h2>
                    )}
                    <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                        {items
                            .filter((item) => item.module === module)
                            .map((item) => (
                                <li
                                    key={item.id}
                                    className="flex flex-col gap-3 px-5 py-4 text-sm lg:flex-row lg:items-start lg:justify-between"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {item.name}
                                        </p>
                                        {item.description && (
                                            <p className="mt-1 whitespace-pre-line text-muted-foreground">
                                                {item.description}
                                            </p>
                                        )}
                                        <p className="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                            {item.categoryLabel}
                                            <PriorityLabel
                                                priority={item.priority}
                                                label={item.priorityLabel}
                                            />
                                            {item.approvedOn ? (
                                                <span className="inline-flex items-center gap-1 text-success">
                                                    <CircleCheck className="size-3.5" />
                                                    Aprobado el{' '}
                                                    {formatDate(
                                                        item.approvedOn,
                                                    )}
                                                </span>
                                            ) : (
                                                <span>
                                                    Sin aprobar por el cliente
                                                </span>
                                            )}
                                        </p>
                                        {item.notes && (
                                            <p className="mt-1.5 text-xs whitespace-pre-line text-muted-foreground">
                                                {item.notes}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex shrink-0 items-center gap-1">
                                        <WorkBadge
                                            status={item.status}
                                            label={item.statusLabel}
                                        />
                                        {canManage && (
                                            <>
                                                <RequirementDialog
                                                    projectId={projectId}
                                                    options={options}
                                                    item={item}
                                                    trigger={
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            aria-label={`Editar ${item.name}`}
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
                                                            aria-label={`Quitar ${item.name}`}
                                                        >
                                                            <Trash2 />
                                                        </Button>
                                                    }
                                                    title="Quitar requerimiento"
                                                    description="Si el cliente ya no lo necesita, márcalo como Descartado para conservarlo. Quítalo solo si se anotó por error."
                                                    confirmLabel="Quitar"
                                                    form={destroy.form({
                                                        project: projectId,
                                                        requirement: item.id,
                                                    })}
                                                    destructive
                                                />
                                            </>
                                        )}
                                    </div>
                                </li>
                            ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}

function RequirementDialog({
    projectId,
    options,
    item,
    trigger,
}: {
    projectId: number;
    options: WorkOptions;
    item?: ProjectRequirement;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title={item ? 'Editar requerimiento' : 'Agregar requerimiento'}
            description={
                item?.approvedOn
                    ? 'Si cambias el nombre o la descripción, el cliente tendrá que aprobarlo de nuevo.'
                    : undefined
            }
            submitLabel={item ? 'Guardar cambios' : 'Agregar'}
            form={
                item
                    ? update.form({ project: projectId, requirement: item.id })
                    : store.form(projectId)
            }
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
                            defaultValue={item?.name}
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
                            defaultValue={item?.description ?? ''}
                            rows={3}
                            maxLength={5000}
                        />
                    </FormField>
                    <FormField
                        id="category"
                        label="Clase"
                        required
                        error={errors.category}
                    >
                        <OptionSelect
                            name="category"
                            items={options.categories}
                            defaultValue={item?.category ?? 'funcional'}
                        />
                    </FormField>
                    <FormField id="module" label="Módulo" error={errors.module}>
                        <Input
                            id="module"
                            name="module"
                            defaultValue={item?.module ?? ''}
                            maxLength={100}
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
                            defaultValue={item?.priority ?? 'media'}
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
                            items={options.requirementStatuses}
                            defaultValue={item?.status ?? 'pendiente'}
                        />
                    </FormField>
                    <FormField
                        id="approved_on"
                        label="Aprobado por el cliente el"
                        error={errors.approved_on}
                        hint="Déjalo vacío si todavía no lo aprobó."
                        className="sm:col-span-2"
                    >
                        <Input
                            id="approved_on"
                            name="approved_on"
                            type="date"
                            max={todayIsoDate()}
                            defaultValue={item?.approvedOn ?? ''}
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
                            defaultValue={item?.notes ?? ''}
                            rows={2}
                            maxLength={2000}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}
