import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    HardDrive,
    HardDriveDownload,
    History,
    LayoutList,
    Pencil,
    Plus,
    RefreshCw,
    Settings2,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { BackupDialog } from '@/components/infrastructure/backup-dialog';
import { BackupList } from '@/components/infrastructure/backup-list';
import { DatabaseBadge } from '@/components/infrastructure/database-badge';
import { DatabaseDialog } from '@/components/infrastructure/database-dialog';
import { DATABASE_EVENTS } from '@/components/infrastructure/history-events';
import { DetailTabs } from '@/components/records/detail-tabs';
import { EntityDialog } from '@/components/records/entity-dialog';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { HistoryTab } from '@/components/records/history-tab';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
    formatDate,
    formatDateTime,
    formatMegabytes,
    todayIsoDate,
} from '@/lib/format';
import { show as showClient } from '@/routes/clients';
import {
    configuration,
    destroy,
    index,
    show,
    status,
} from '@/routes/infrastructure/databases';
import {
    destroy as destroySize,
    store as storeSize,
} from '@/routes/infrastructure/databases/sizes';
import { show as showInstallation } from '@/routes/infrastructure/installations';
import { show as showServer } from '@/routes/infrastructure/servers';
import type {
    Backup,
    BackupFormOptions,
    DatabaseDetail,
    DatabaseFormOptions,
    DatabaseStatus,
    HistoryEntry,
    Option,
} from '@/types';

type Props = {
    database: DatabaseDetail;
    history: HistoryEntry[];
    backups: Backup[];
    /** null si el usuario no puede registrar respaldos. */
    backupForm: BackupFormOptions | null;
    statuses: Option<DatabaseStatus>[];
    /** null si el usuario no puede modificarla. */
    form: DatabaseFormOptions | null;
    can: { update: boolean; measure: boolean; delete: boolean };
};

const LINK = 'underline underline-offset-2 hover:text-foreground';

export default function DatabasesShow({
    database,
    history,
    backups,
    backupForm,
    statuses,
    form,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Bases de datos', href: index() },
            { title: database.name, href: show(database.id) },
        ],
    });

    return (
        <>
            <Head title={database.name} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            Base de datos
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-all">
                            {database.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {database.client ? (
                                <Link
                                    href={showClient(database.client.id)}
                                    className={LINK}
                                >
                                    {database.client.name}
                                </Link>
                            ) : (
                                'Propia de Metaline'
                            )}
                        </p>
                        <div className="mt-2">
                            <DatabaseBadge
                                status={database.status}
                                label={database.statusLabel}
                            />
                        </div>
                    </div>
                    {form && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            {can.measure && <SizeAction database={database} />}
                            <ConfigurationAction database={database} />
                            <StatusAction
                                key={database.status}
                                database={database}
                                statuses={statuses}
                            />
                            <DatabaseDialog
                                options={form}
                                database={database}
                                trigger={
                                    <Button variant="outline">
                                        <Pencil />
                                        Editar
                                    </Button>
                                }
                            />
                            {can.delete && (
                                <ConfirmAction
                                    trigger={
                                        <Button
                                            variant="ghost"
                                            className="text-destructive-foreground hover:bg-destructive/10"
                                        >
                                            <Trash2 />
                                            Eliminar
                                        </Button>
                                    }
                                    title="Eliminar del inventario"
                                    description="Solo para corregir un registro hecho por error: la base de datos real no se toca. Si ya no se usa, cámbiala a Retirada y conserva su historial."
                                    confirmLabel="Eliminar"
                                    form={destroy.form(database.id)}
                                    destructive
                                />
                            )}
                        </div>
                    )}
                </header>

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Motor"
                        value={[database.engineLabel, database.version]
                            .filter(Boolean)
                            .join(' ')}
                    />
                    <KeyFact
                        label="Tamaño"
                        value={
                            database.sizeMb === null
                                ? null
                                : formatMegabytes(database.sizeMb)
                        }
                        hint={
                            database.sizeMeasuredOn
                                ? `Medido el ${formatDate(database.sizeMeasuredOn)}`
                                : undefined
                        }
                    />
                    <KeyFact label="Servidor" value={database.server?.name} />
                    <KeyFact
                        label="Último respaldo"
                        value={
                            database.lastBackupAt &&
                            formatDateTime(database.lastBackupAt)
                        }
                    />
                </section>

                <DetailTabs
                    label="Secciones de la base de datos"
                    tabs={[
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: <DataTab database={database} />,
                        },
                        {
                            key: 'tamano',
                            label: 'Tamaño',
                            icon: HardDrive,
                            count: database.sizes.length,
                            content: (
                                <SizesTab
                                    database={database}
                                    canUpdate={can.update}
                                />
                            ),
                        },
                        {
                            key: 'respaldos',
                            label: 'Respaldos',
                            icon: HardDriveDownload,
                            count: backups.length,
                            content: (
                                <BackupList
                                    items={backups}
                                    action={
                                        backupForm && (
                                            <BackupDialog
                                                options={backupForm}
                                                target={{
                                                    kind: 'base',
                                                    id: database.id,
                                                    name: database.name,
                                                }}
                                                trigger={
                                                    <Button size="sm">
                                                        <Plus />
                                                        Registrar respaldo
                                                    </Button>
                                                }
                                            />
                                        )
                                    }
                                />
                            ),
                        },
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={DATABASE_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio de la base de datos."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function DataTab({ database }: { database: DatabaseDetail }) {
    return (
        <DefinitionList
            rows={[
                [
                    'Instalación',
                    database.installation && (
                        <Link
                            href={showInstallation(database.installation.id)}
                            className={LINK}
                        >
                            {database.installation.code}
                        </Link>
                    ),
                ],
                [
                    'Servidor',
                    database.server && (
                        <Link
                            href={showServer(database.server.id)}
                            className={LINK}
                        >
                            {database.server.name}
                        </Link>
                    ),
                ],
                [
                    'Fecha de creación',
                    database.createdOn && formatDate(database.createdOn),
                ],
                ['Dónde está el acceso', database.secretReference],
                [
                    'Observaciones',
                    database.notes && (
                        <span className="whitespace-pre-line">
                            {database.notes}
                        </span>
                    ),
                ],
                [
                    'Registrado por',
                    database.createdBy &&
                        `${database.createdBy}${database.createdAt ? `, ${formatDateTime(database.createdAt)}` : ''}`,
                ],
            ]}
        />
    );
}

/** Mediciones, de la más reciente a la más antigua, con su variación. */
function SizesTab({
    database,
    canUpdate,
}: {
    database: DatabaseDetail;
    canUpdate: boolean;
}) {
    if (database.sizes.length === 0) {
        return (
            <TabEmptyState
                icon={HardDrive}
                title="Sin mediciones"
                text="Anota el tamaño de vez en cuando para ver cuánto crece. El panel no lo mide por su cuenta."
            />
        );
    }

    return (
        <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {database.sizes.map((item, position) => {
                const previous = database.sizes[position + 1];
                const change = previous ? item.sizeMb - previous.sizeMb : 0;

                return (
                    <li
                        key={item.id}
                        className="flex items-center justify-between gap-3 px-5 py-4 text-sm"
                    >
                        <div>
                            <p className="font-medium">
                                {formatMegabytes(item.sizeMb)}
                            </p>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {[
                                    formatDate(item.measuredOn),
                                    change !== 0 &&
                                        `${change > 0 ? '+' : '−'}${formatMegabytes(Math.abs(change))} desde la anterior`,
                                    item.createdBy,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                        </div>
                        {canUpdate && (
                            <ConfirmAction
                                trigger={
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Quitar la medición del ${formatDate(item.measuredOn)}`}
                                    >
                                        <Trash2 />
                                    </Button>
                                }
                                title="Quitar medición"
                                description="Solo para corregir una medición anotada por error. Quedará en el historial."
                                confirmLabel="Quitar"
                                form={destroySize.form({
                                    database: database.id,
                                    size: item.id,
                                })}
                                destructive
                            />
                        )}
                    </li>
                );
            })}
        </ol>
    );
}

function SizeAction({ database }: { database: DatabaseDetail }) {
    return (
        <EntityDialog
            trigger={
                <Button>
                    <HardDrive />
                    Registrar tamaño
                </Button>
            }
            title="Registrar tamaño"
            description="Anota el tamaño que muestra el motor o el proveedor."
            submitLabel="Registrar"
            form={storeSize.form(database.id)}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="size"
                        label="Tamaño"
                        required
                        error={errors.size}
                    >
                        <Input
                            id="size"
                            name="size"
                            type="number"
                            min="0.01"
                            step="0.01"
                            inputMode="decimal"
                            required
                        />
                    </FormField>
                    <FormField
                        id="unit"
                        label="Unidad"
                        required
                        error={errors.unit}
                    >
                        <OptionSelect
                            name="unit"
                            items={[
                                { value: 'MB', label: 'MB' },
                                { value: 'GB', label: 'GB' },
                            ]}
                            defaultValue="MB"
                        />
                    </FormField>
                    <FormField
                        id="measured_on"
                        label="Medido el"
                        required
                        error={errors.measured_on}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="measured_on"
                            name="measured_on"
                            type="date"
                            max={todayIsoDate()}
                            defaultValue={todayIsoDate()}
                            required
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

function ConfigurationAction({ database }: { database: DatabaseDetail }) {
    return (
        <EntityDialog
            trigger={
                <Button variant="outline">
                    <Settings2 />
                    Anotar configuración
                </Button>
            }
            title="Anotar cambio de configuración"
            description="Deja constancia en el historial de un cambio ya hecho en el motor."
            submitLabel="Anotar"
            form={configuration.form(database.id)}
        >
            {(errors) => (
                <div className="grid gap-5">
                    <FormField
                        id="changed_on"
                        label="Hecho el"
                        required
                        error={errors.changed_on}
                    >
                        <Input
                            id="changed_on"
                            name="changed_on"
                            type="date"
                            max={todayIsoDate()}
                            defaultValue={todayIsoDate()}
                            required
                        />
                    </FormField>
                    <FormField
                        id="description"
                        label="Qué se cambió"
                        required
                        error={errors.description}
                        hint="Sin contraseñas ni cadenas de conexión."
                    >
                        <Textarea
                            id="description"
                            name="description"
                            rows={3}
                            maxLength={230}
                            required
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

function StatusAction({
    database,
    statuses,
}: {
    database: DatabaseDetail;
    statuses: Option<DatabaseStatus>[];
}) {
    const [target, setTarget] = useState('');

    return (
        <ConfirmAction
            trigger={
                <Button variant="outline">
                    <RefreshCw />
                    Cambiar estado
                </Button>
            }
            title="Cambiar estado de la base de datos"
            description={`Estado actual: ${database.statusLabel}. Solo cambia el registro, no la base de datos real.`}
            confirmLabel="Cambiar estado"
            form={status.form(database.id)}
        >
            {(errors) => (
                <div className="space-y-4">
                    <FormField
                        id="status"
                        label="Nuevo estado"
                        required
                        error={errors.status}
                    >
                        <OptionSelect
                            name="status"
                            items={statuses.filter(
                                (item) => item.value !== database.status,
                            )}
                            value={target}
                            onValueChange={setTarget}
                            placeholder="Selecciona un estado"
                        />
                    </FormField>
                    <FormField id="note" label="Motivo" error={errors.note}>
                        <Textarea
                            id="note"
                            name="note"
                            rows={2}
                            maxLength={230}
                        />
                    </FormField>
                </div>
            )}
        </ConfirmAction>
    );
}
