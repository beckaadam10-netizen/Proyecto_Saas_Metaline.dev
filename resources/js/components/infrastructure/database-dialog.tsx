import type { ReactNode } from 'react';
import { useState } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { todayIsoDate } from '@/lib/format';
import { store, update } from '@/routes/infrastructure/databases';
import type {
    DatabaseDetail,
    DatabaseFormOptions,
    InstallationDetail,
} from '@/types';
import { OptionalSelect } from './optional-select';

/**
 * Alta o edición de una base de datos. Desde una instalación propone su
 * cliente, su servidor y el nombre que ya tenía anotado.
 */
export function DatabaseDialog({
    options,
    database,
    installation,
    trigger,
}: {
    options: DatabaseFormOptions;
    database?: DatabaseDetail;
    installation?: InstallationDetail;
    trigger: ReactNode;
}) {
    const initialClient = database?.clientId ?? installation?.clientId ?? null;
    const initialInstallation =
        database?.installationId ?? installation?.id ?? null;
    const [clientId, setClientId] = useState<string | null>(
        initialClient === null ? null : String(initialClient),
    );
    // Sin cliente elegido se ven todas: la instalación dice de quién es.
    const installations = options.installations.filter(
        (item) => clientId === null || item.clientId === Number(clientId),
    );

    return (
        <EntityDialog
            trigger={trigger}
            title={
                database ? `Editar ${database.name}` : 'Registrar base de datos'
            }
            description="Solo se anota en el inventario: no crea ni cambia nada en el servidor."
            submitLabel={database ? 'Guardar cambios' : 'Registrar'}
            form={database ? update.form(database.id) : store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Nombre"
                        required
                        error={errors.name}
                        hint="Tal como está en el motor."
                        className="sm:col-span-2"
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={
                                database?.name ??
                                installation?.databaseName ??
                                ''
                            }
                            maxLength={64}
                            required
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="engine"
                        label="Motor"
                        required
                        error={errors.engine}
                    >
                        <OptionSelect
                            name="engine"
                            items={options.engines}
                            defaultValue={database?.engine}
                            placeholder="Selecciona un motor"
                        />
                    </FormField>
                    <FormField
                        id="version"
                        label="Versión"
                        error={errors.version}
                    >
                        <Input
                            id="version"
                            name="version"
                            placeholder="10.11"
                            defaultValue={database?.version ?? ''}
                            maxLength={30}
                        />
                    </FormField>
                    <FormField
                        id="client_id"
                        label="Cliente"
                        error={errors.client_id}
                    >
                        <OptionalSelect
                            name="client_id"
                            items={options.clients}
                            emptyLabel="Propia de Metaline"
                            defaultValue={initialClient}
                            onChange={setClientId}
                        />
                    </FormField>
                    <FormField
                        id="installation_id"
                        label="Instalación"
                        error={errors.installation_id}
                    >
                        <OptionalSelect
                            key={clientId}
                            name="installation_id"
                            items={installations}
                            emptyLabel="Sin instalación"
                            defaultValue={
                                installations.some(
                                    (item) =>
                                        Number(item.value) ===
                                        initialInstallation,
                                )
                                    ? initialInstallation
                                    : null
                            }
                        />
                    </FormField>
                    <FormField
                        id="server_id"
                        label="Servidor"
                        error={errors.server_id}
                        hint="Vacío: el de su instalación."
                    >
                        <OptionalSelect
                            name="server_id"
                            items={options.servers}
                            emptyLabel="Sin indicar"
                            defaultValue={
                                database?.serverId ?? installation?.serverId
                            }
                        />
                    </FormField>
                    <FormField
                        id="created_on"
                        label="Fecha de creación"
                        error={errors.created_on}
                    >
                        <Input
                            id="created_on"
                            name="created_on"
                            type="date"
                            max={todayIsoDate()}
                            defaultValue={database?.createdOn ?? ''}
                        />
                    </FormField>
                    <FormField
                        id="secret_reference"
                        label="Dónde está el acceso"
                        error={errors.secret_reference}
                        hint="Nombre del registro en el gestor de secretos. Nunca la contraseña ni la cadena de conexión."
                        className="sm:col-span-2"
                    >
                        <Input
                            id="secret_reference"
                            name="secret_reference"
                            defaultValue={database?.secretReference ?? ''}
                            maxLength={150}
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
                            defaultValue={database?.notes ?? ''}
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
