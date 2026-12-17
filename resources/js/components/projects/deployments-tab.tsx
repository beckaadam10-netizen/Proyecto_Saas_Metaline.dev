import { ExternalLink, Pencil, Plus, Server } from 'lucide-react';
import type { ReactNode } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, todayIsoDate } from '@/lib/format';
import { store, update } from '@/routes/projects/deployments';
import type { Option, ProjectDeployment } from '@/types';
import { OperationBadge } from './operation-badge';

type Options = { environments: Option[]; statuses: Option[] };

/** Dónde está instalado el sistema, y con qué versión. */
export function DeploymentsTab({
    projectId,
    items,
    options,
    canManage,
}: {
    projectId: number;
    items: ProjectDeployment[];
    options: Options;
    canManage: boolean;
}) {
    const addButton = canManage && (
        <DeploymentDialog
            projectId={projectId}
            options={options}
            trigger={
                <Button size="sm">
                    <Plus />
                    Registrar instalación
                </Button>
            }
        />
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Server}
                title="Sin instalaciones"
                text="Anota dónde está publicado el sistema: dominio, servidor y versión. Nunca contraseñas ni claves."
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            {addButton && <div className="flex justify-end">{addButton}</div>}
            <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                {items.map((item) => (
                    <li
                        key={item.id}
                        className="flex flex-col gap-3 px-5 py-4 text-sm lg:flex-row lg:items-start lg:justify-between"
                    >
                        <div className="min-w-0">
                            <p className="font-medium">
                                {item.environmentLabel}
                                {item.version && ` · versión ${item.version}`}
                            </p>
                            {item.domain && (
                                <a
                                    href={`https://${item.domain}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="mt-0.5 inline-flex items-center gap-1 break-all hover:underline"
                                >
                                    {item.domain}
                                    <ExternalLink className="size-3.5 shrink-0" />
                                </a>
                            )}
                            <p className="mt-1 text-xs text-muted-foreground">
                                {[
                                    `Instalada el ${formatDate(item.deployedOn)}`,
                                    item.server && `servidor ${item.server}`,
                                    item.provider,
                                    item.databaseName &&
                                        `base de datos ${item.databaseName}`,
                                    item.createdBy,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                            {item.notes && (
                                <p className="mt-1.5 whitespace-pre-line text-muted-foreground">
                                    {item.notes}
                                </p>
                            )}
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <OperationBadge
                                status={item.status}
                                label={item.statusLabel}
                            />
                            {canManage && (
                                <DeploymentDialog
                                    projectId={projectId}
                                    options={options}
                                    item={item}
                                    trigger={
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            aria-label={`Editar la instalación de ${item.environmentLabel}`}
                                        >
                                            <Pencil />
                                        </Button>
                                    }
                                />
                            )}
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function DeploymentDialog({
    projectId,
    options,
    item,
    trigger,
}: {
    projectId: number;
    options: Options;
    item?: ProjectDeployment;
    trigger: ReactNode;
}) {
    const statuses =
        item?.status === 'reemplazado'
            ? [
                  { value: 'reemplazado', label: item.statusLabel },
                  ...options.statuses,
              ]
            : options.statuses;

    return (
        <EntityDialog
            trigger={trigger}
            title={item ? 'Editar instalación' : 'Registrar instalación'}
            description={
                item
                    ? undefined
                    : 'Si ya había una activa en el mismo ambiente y dominio, quedará como Reemplazada.'
            }
            submitLabel={item ? 'Guardar cambios' : 'Registrar'}
            form={
                item
                    ? update.form({ project: projectId, deployment: item.id })
                    : store.form(projectId)
            }
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="environment"
                        label="Ambiente"
                        required
                        error={errors.environment}
                    >
                        <OptionSelect
                            name="environment"
                            items={options.environments}
                            defaultValue={item?.environment ?? 'produccion'}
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
                            items={statuses}
                            defaultValue={item?.status ?? 'activo'}
                        />
                    </FormField>
                    <FormField
                        id="domain"
                        label="Dominio"
                        error={errors.domain}
                        hint="Sin https://, por ejemplo ventas.cliente.com"
                    >
                        <Input
                            id="domain"
                            name="domain"
                            defaultValue={item?.domain ?? ''}
                            maxLength={190}
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="version"
                        label="Versión instalada"
                        error={errors.version}
                    >
                        <Input
                            id="version"
                            name="version"
                            defaultValue={item?.version ?? ''}
                            maxLength={30}
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="server"
                        label="Servidor"
                        error={errors.server}
                    >
                        <Input
                            id="server"
                            name="server"
                            defaultValue={item?.server ?? ''}
                            maxLength={120}
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="provider"
                        label="Proveedor"
                        error={errors.provider}
                    >
                        <Input
                            id="provider"
                            name="provider"
                            defaultValue={item?.provider ?? ''}
                            maxLength={80}
                        />
                    </FormField>
                    <FormField
                        id="database_name"
                        label="Base de datos"
                        error={errors.database_name}
                        hint="Solo el motor o el nombre."
                    >
                        <Input
                            id="database_name"
                            name="database_name"
                            defaultValue={item?.databaseName ?? ''}
                            maxLength={80}
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="deployed_on"
                        label="Fecha"
                        required
                        error={errors.deployed_on}
                    >
                        <Input
                            id="deployed_on"
                            name="deployed_on"
                            type="date"
                            max={todayIsoDate()}
                            defaultValue={item?.deployedOn ?? todayIsoDate()}
                            required
                        />
                    </FormField>
                    <FormField
                        id="notes"
                        label="Observaciones técnicas"
                        error={errors.notes}
                        hint="No escribas contraseñas, claves ni accesos."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="notes"
                            name="notes"
                            defaultValue={item?.notes ?? ''}
                            rows={3}
                            maxLength={3000}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}
