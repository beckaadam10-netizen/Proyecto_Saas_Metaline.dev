import type { ReactNode } from 'react';
import { useState } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { todayIsoDate } from '@/lib/format';
import { store, update } from '@/routes/infrastructure/installations';
import type {
    InstallationDetail,
    InstallationFormOptions,
    InstallationKind,
} from '@/types';
import { OptionalSelect } from './optional-select';

/** Lo que ya viene decidido al abrir desde un proyecto. */
export type InstallationFixed = {
    kind: InstallationKind;
    clientId: number;
    projectId?: number;
};

/**
 * Alta o edición de una instalación. Al editar no cambian el cliente ni lo
 * instalado: eso sería otra instalación.
 */
export function InstallationDialog({
    options,
    installation,
    fixed,
    trigger,
}: {
    options: InstallationFormOptions;
    installation?: InstallationDetail;
    fixed?: InstallationFixed;
    trigger: ReactNode;
}) {
    const editing = installation !== undefined;
    const [kind, setKind] = useState<InstallationKind>(
        installation?.kind ?? fixed?.kind ?? 'saas',
    );
    const [clientId, setClientId] = useState<string | null>(
        String(installation?.clientId ?? fixed?.clientId ?? '') || null,
    );
    const [productId, setProductId] = useState<string | null>(
        installation?.productId ? String(installation.productId) : null,
    );
    const [version, setVersion] = useState('');

    const client = Number(clientId);
    const projects = options.projects.filter(
        (item) => item.clientId === client,
    );
    const subscriptions = options.subscriptions.filter(
        (item) =>
            item.clientId === client && String(item.productId) === productId,
    );
    // Un servidor exclusivo solo sirve a su cliente.
    const servers = options.servers.filter(
        (item) => item.clientId === null || item.clientId === client,
    );

    return (
        <EntityDialog
            trigger={trigger}
            title={
                editing ? `Editar ${installation.code}` : 'Nueva instalación'
            }
            description={
                editing
                    ? undefined
                    : 'Registra una instancia de un producto o sistema para un cliente. El panel no instala nada por sí mismo.'
            }
            submitLabel={editing ? 'Guardar cambios' : 'Registrar instalación'}
            form={editing ? update.form(installation.id) : store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    {fixed && !editing && (
                        <input type="hidden" name="desde_proyecto" value="1" />
                    )}

                    {editing ? (
                        <p className="text-sm text-muted-foreground sm:col-span-2">
                            {installation.kindLabel}{' '}
                            <span className="font-medium text-foreground">
                                {installation.target.name}
                            </span>{' '}
                            para{' '}
                            <span className="font-medium text-foreground">
                                {installation.client.name}
                            </span>
                            .
                        </p>
                    ) : fixed ? (
                        <>
                            <input
                                type="hidden"
                                name="kind"
                                value={fixed.kind}
                            />
                            <input
                                type="hidden"
                                name="client_id"
                                value={fixed.clientId}
                            />
                            {fixed.projectId && (
                                <input
                                    type="hidden"
                                    name="project_id"
                                    value={fixed.projectId}
                                />
                            )}
                        </>
                    ) : (
                        <>
                            <FormField
                                id="client_id"
                                label="Cliente"
                                required
                                error={errors.client_id}
                                className="sm:col-span-2"
                            >
                                <OptionalSelect
                                    name="client_id"
                                    items={options.clients}
                                    emptyLabel="Selecciona un cliente"
                                    onChange={setClientId}
                                />
                            </FormField>
                            <FormField
                                id="kind"
                                label="Qué se instala"
                                required
                                error={errors.kind}
                            >
                                <OptionSelect
                                    name="kind"
                                    items={options.kinds}
                                    value={kind}
                                    onValueChange={(next) =>
                                        setKind(next as InstallationKind)
                                    }
                                />
                            </FormField>
                            {kind === 'saas' ? (
                                <FormField
                                    id="product_id"
                                    label="Producto"
                                    required
                                    error={errors.product_id}
                                >
                                    <OptionalSelect
                                        name="product_id"
                                        items={options.products}
                                        emptyLabel="Selecciona un producto"
                                        onChange={setProductId}
                                    />
                                </FormField>
                            ) : (
                                <FormField
                                    id="project_id"
                                    label="Proyecto"
                                    required
                                    error={errors.project_id}
                                    hint={
                                        clientId && projects.length === 0
                                            ? 'Ese cliente no tiene proyectos.'
                                            : undefined
                                    }
                                >
                                    <OptionalSelect
                                        key={clientId}
                                        name="project_id"
                                        items={projects}
                                        emptyLabel="Selecciona un proyecto"
                                    />
                                </FormField>
                            )}
                        </>
                    )}

                    {kind === 'saas' && (
                        <FormField
                            id="subscription_id"
                            label="Suscripción"
                            error={errors.subscription_id}
                            hint="Opcional: el contrato comercial de esta instalación."
                            className="sm:col-span-2"
                        >
                            <OptionalSelect
                                key={`${clientId}-${productId}`}
                                name="subscription_id"
                                items={subscriptions}
                                emptyLabel={
                                    subscriptions.length === 0
                                        ? 'Sin suscripciones de ese cliente y producto'
                                        : 'Sin suscripción'
                                }
                                defaultValue={installation?.subscriptionId}
                            />
                        </FormField>
                    )}

                    <FormField
                        id="server_id"
                        label="Servidor"
                        error={errors.server_id}
                    >
                        <OptionalSelect
                            key={clientId}
                            name="server_id"
                            items={servers}
                            emptyLabel="Sin asignar todavía"
                            defaultValue={installation?.serverId}
                        />
                    </FormField>
                    <FormField
                        id="environment"
                        label="Ambiente"
                        required
                        error={errors.environment}
                    >
                        <OptionSelect
                            name="environment"
                            items={options.environments}
                            defaultValue={
                                installation?.environment ?? 'produccion'
                            }
                        />
                    </FormField>
                    <FormField
                        id="domain"
                        label="Dominio"
                        error={errors.domain}
                        hint="Sin https://, por ejemplo vidal.metaline.dev"
                    >
                        <Input
                            id="domain"
                            name="domain"
                            defaultValue={installation?.domain ?? ''}
                            maxLength={253}
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="database_name"
                        label="Base de datos"
                        error={errors.database_name}
                        hint="Solo el nombre: nunca la conexión ni la contraseña."
                    >
                        <Input
                            id="database_name"
                            name="database_name"
                            defaultValue={installation?.databaseName ?? ''}
                            maxLength={64}
                            autoComplete="off"
                        />
                    </FormField>

                    {!editing && (
                        <>
                            <FormField
                                id="status"
                                label="Estado"
                                required
                                error={errors.status}
                            >
                                <OptionSelect
                                    name="status"
                                    items={options.statuses}
                                    defaultValue="pendiente"
                                />
                            </FormField>
                            <FormField
                                id="version"
                                label="Versión ya instalada"
                                error={errors.version}
                                hint="Solo si ya está instalada."
                            >
                                <Input
                                    id="version"
                                    name="version"
                                    value={version}
                                    onChange={(event) =>
                                        setVersion(event.target.value)
                                    }
                                    maxLength={30}
                                    autoComplete="off"
                                />
                            </FormField>
                            {version !== '' && (
                                <FormField
                                    id="installed_on"
                                    label="Instalada el"
                                    required
                                    error={errors.installed_on}
                                >
                                    <Input
                                        id="installed_on"
                                        name="installed_on"
                                        type="date"
                                        max={todayIsoDate()}
                                        defaultValue={todayIsoDate()}
                                        required
                                    />
                                </FormField>
                            )}
                        </>
                    )}

                    <FormField
                        id="notes"
                        label="Observaciones técnicas"
                        error={errors.notes}
                        hint="Sin contraseñas, claves ni tokens."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="notes"
                            name="notes"
                            defaultValue={installation?.notes ?? ''}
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
