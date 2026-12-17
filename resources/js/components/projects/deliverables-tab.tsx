import {
    CircleCheck,
    CircleX,
    FileText,
    Package,
    Paperclip,
    Pencil,
    Plus,
    Trash2,
    Upload,
    X,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { FileField } from '@/components/billing/file-field';
import { ConfirmAction } from '@/components/confirm-action';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { RecordError } from '@/components/records/record-error';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatBytes, formatDate, todayIsoDate } from '@/lib/format';
import { destroy, store, update } from '@/routes/projects/deliverables';
import {
    destroy as destroyFile,
    show as showFile,
    store as storeFile,
} from '@/routes/projects/files';
import {
    decide,
    destroy as destroyVersion,
    store as storeVersion,
} from '@/routes/projects/versions';
import type { ProjectDeliverable, ProjectVersion } from '@/types';
import { WorkBadge } from './work-badges';

/** Lo que se entrega al cliente, con cada versión y sus archivos. */
export function DeliverablesTab({
    projectId,
    items,
    canManage,
}: {
    projectId: number;
    items: ProjectDeliverable[];
    canManage: boolean;
}) {
    const addButton = canManage && (
        <DeliverableDialog
            projectId={projectId}
            trigger={
                <Button size="sm">
                    <Plus />
                    Agregar entregable
                </Button>
            }
        />
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Package}
                title="Sin entregables"
                text="Por ejemplo, el sistema, el manual de usuario o el diseño. Cada uno guarda sus versiones y archivos."
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-5">
            {addButton && <div className="flex justify-end">{addButton}</div>}
            {items.map((item) => (
                <section
                    key={item.id}
                    aria-label={item.name}
                    className="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <header className="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-muted/40 px-5 py-3">
                        <div className="min-w-0">
                            <h2 className="text-sm font-semibold">
                                {item.name}
                            </h2>
                            {item.description && (
                                <p className="mt-0.5 text-xs whitespace-pre-line text-muted-foreground">
                                    {item.description}
                                </p>
                            )}
                        </div>
                        {canManage && (
                            <div className="flex items-center gap-0.5">
                                <DeliverableDialog
                                    projectId={projectId}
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
                                {item.versions.length === 0 && (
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
                                        title="Quitar entregable"
                                        description="Solo se puede quitar mientras no tenga versiones entregadas."
                                        confirmLabel="Quitar"
                                        form={destroy.form({
                                            project: projectId,
                                            deliverable: item.id,
                                        })}
                                        destructive
                                    />
                                )}
                                <VersionDialog
                                    projectId={projectId}
                                    item={item}
                                />
                            </div>
                        )}
                    </header>
                    {item.versions.length === 0 ? (
                        <p className="px-5 py-4 text-sm text-muted-foreground">
                            Todavía no se entregó ninguna versión.
                        </p>
                    ) : (
                        <ol className="divide-y divide-border">
                            {item.versions.map((version) => (
                                <VersionRow
                                    key={version.id}
                                    projectId={projectId}
                                    version={version}
                                    canManage={canManage}
                                />
                            ))}
                        </ol>
                    )}
                </section>
            ))}
        </div>
    );
}

function VersionRow({
    projectId,
    version,
    canManage,
}: {
    projectId: number;
    version: ProjectVersion;
    canManage: boolean;
}) {
    const ids = { project: projectId, version: version.id };
    // Tras la respuesta del cliente se conserva tal cual.
    const editable = canManage && version.status === 'en_revision';

    return (
        <li className="space-y-3 px-5 py-4 text-sm">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="font-medium">Versión {version.number}</p>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        Entregada el {formatDate(version.deliveredOn)}
                        {version.createdBy && ` · ${version.createdBy}`}
                    </p>
                </div>
                <WorkBadge
                    status={version.status}
                    label={version.statusLabel}
                />
            </div>

            {version.decidedOn && (
                <p className="text-muted-foreground">
                    {version.statusLabel} el {formatDate(version.decidedOn)}
                    {version.decisionNote && `: ${version.decisionNote}`}
                </p>
            )}
            {version.documentation && (
                <div>
                    <p className="text-xs text-muted-foreground">
                        Documentación técnica
                    </p>
                    <p className="mt-0.5 whitespace-pre-line">
                        {version.documentation}
                    </p>
                </div>
            )}
            {version.notes && (
                <p className="whitespace-pre-line text-muted-foreground">
                    {version.notes}
                </p>
            )}

            {version.files.length > 0 && (
                <ul className="flex flex-wrap gap-2">
                    {version.files.map((file) => (
                        <li
                            key={file.id}
                            className="flex max-w-full items-center gap-2 rounded-lg border border-border py-1.5 pr-1.5 pl-3"
                        >
                            <FileText className="size-4 shrink-0 text-muted-foreground" />
                            <a
                                href={showFile.url({
                                    ...ids,
                                    attachment: file.id,
                                })}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="min-w-0 truncate hover:underline"
                            >
                                {file.name}
                            </a>
                            <span className="shrink-0 pr-1.5 text-xs text-muted-foreground">
                                {formatBytes(file.size)}
                            </span>
                            {editable && (
                                <ConfirmAction
                                    trigger={
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            className="size-6"
                                            aria-label={`Quitar ${file.name}`}
                                        >
                                            <X />
                                        </Button>
                                    }
                                    title="Quitar archivo"
                                    description={`Se borrará ${file.name}. En el historial quedará que se quitó.`}
                                    confirmLabel="Quitar"
                                    form={destroyFile.form({
                                        ...ids,
                                        attachment: file.id,
                                    })}
                                    destructive
                                />
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {editable && (
                <div className="flex flex-wrap gap-2">
                    <DecisionDialog
                        ids={ids}
                        version={version}
                        status="aprobada"
                    />
                    <DecisionDialog
                        ids={ids}
                        version={version}
                        status="rechazada"
                    />
                    <EntityDialog
                        trigger={
                            <Button variant="ghost" size="sm">
                                <Paperclip />
                                Agregar archivo
                            </Button>
                        }
                        title={`Agregar archivo a la versión ${version.number}`}
                        submitLabel="Agregar archivo"
                        form={storeFile.form(ids)}
                    >
                        {(errors) => (
                            <>
                                <DeliverableFile error={errors.file} required />
                                <RecordError errors={errors} />
                            </>
                        )}
                    </EntityDialog>
                    <ConfirmAction
                        trigger={
                            <Button variant="ghost" size="sm">
                                <Trash2 />
                                Quitar versión
                            </Button>
                        }
                        title={`Quitar la versión ${version.number}`}
                        description="Solo si se registró por error: se borran también sus archivos."
                        confirmLabel="Quitar versión"
                        form={destroyVersion.form(ids)}
                        destructive
                    />
                </div>
            )}
        </li>
    );
}

function DeliverableDialog({
    projectId,
    item,
    trigger,
}: {
    projectId: number;
    item?: ProjectDeliverable;
    trigger: ReactNode;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title={item ? 'Editar entregable' : 'Agregar entregable'}
            submitLabel={item ? 'Guardar cambios' : 'Agregar'}
            form={
                item
                    ? update.form({ project: projectId, deliverable: item.id })
                    : store.form(projectId)
            }
        >
            {(errors) => (
                <div className="space-y-5">
                    <FormField
                        id="name"
                        label="Nombre"
                        required
                        error={errors.name}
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
                    >
                        <Textarea
                            id="description"
                            name="description"
                            defaultValue={item?.description ?? ''}
                            rows={3}
                            maxLength={2000}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

function VersionDialog({
    projectId,
    item,
}: {
    projectId: number;
    item: ProjectDeliverable;
}) {
    return (
        <EntityDialog
            trigger={
                <Button variant="outline" size="sm">
                    <Upload />
                    Entregar versión
                </Button>
            }
            title={`Entregar versión de ${item.name}`}
            description="Queda en revisión hasta que registres la respuesta del cliente."
            submitLabel="Registrar versión"
            form={storeVersion.form({
                project: projectId,
                deliverable: item.id,
            })}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="number"
                        label="Versión"
                        required
                        error={errors.number}
                        hint={
                            item.versions[0]
                                ? `La última es la ${item.versions[0].number}.`
                                : 'Por ejemplo, 1.0.'
                        }
                    >
                        <Input
                            id="number"
                            name="number"
                            maxLength={30}
                            required
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="delivered_on"
                        label="Fecha de entrega"
                        required
                        error={errors.delivered_on}
                    >
                        <Input
                            id="delivered_on"
                            name="delivered_on"
                            type="date"
                            max={todayIsoDate()}
                            defaultValue={todayIsoDate()}
                            required
                        />
                    </FormField>
                    <div className="sm:col-span-2">
                        <DeliverableFile error={errors.file} />
                    </div>
                    <FormField
                        id="documentation"
                        label="Documentación técnica"
                        error={errors.documentation}
                        hint="No escribas contraseñas, claves ni accesos."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="documentation"
                            name="documentation"
                            rows={3}
                            maxLength={5000}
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
                            maxLength={2000}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

function DecisionDialog({
    ids,
    version,
    status,
}: {
    ids: { project: number; version: number };
    version: ProjectVersion;
    status: 'aprobada' | 'rechazada';
}) {
    const approved = status === 'aprobada';

    return (
        <ConfirmAction
            trigger={
                <Button variant="outline" size="sm">
                    {approved ? <CircleCheck /> : <CircleX />}
                    {approved ? 'La aprobó' : 'La rechazó'}
                </Button>
            }
            title={`El cliente ${approved ? 'aprobó' : 'rechazó'} la versión ${version.number}`}
            description="Después de registrar la respuesta, la versión y sus archivos ya no se pueden cambiar."
            confirmLabel="Registrar respuesta"
            form={decide.form(ids)}
        >
            {(errors) => (
                <div className="space-y-4">
                    <input type="hidden" name="status" value={status} />
                    <FormField
                        id="decided_on"
                        label="Fecha de la respuesta"
                        required
                        error={errors.decided_on}
                    >
                        <Input
                            id="decided_on"
                            name="decided_on"
                            type="date"
                            min={version.deliveredOn}
                            max={todayIsoDate()}
                            defaultValue={todayIsoDate()}
                            required
                        />
                    </FormField>
                    <FormField
                        id="note"
                        label={approved ? 'Observación' : 'Motivo'}
                        required={!approved}
                        error={errors.note}
                    >
                        <Textarea
                            id="note"
                            name="note"
                            rows={2}
                            maxLength={200}
                            required={!approved}
                        />
                    </FormField>
                </div>
            )}
        </ConfirmAction>
    );
}

/** Igual que DeliverableService::FORMATS. */
function DeliverableFile(props: { error?: string; required?: boolean }) {
    return (
        <FileField
            label="Archivo"
            accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip"
            hint="PDF, imagen, Office, texto o ZIP, hasta 20 MB."
            {...props}
        />
    );
}
