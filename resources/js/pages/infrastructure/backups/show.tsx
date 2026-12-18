import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    ArchiveRestore,
    CircleCheck,
    CircleSlash,
    ClipboardCheck,
    FlaskConical,
    History,
    LayoutList,
    OctagonAlert,
    Play,
    Trash2,
} from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { BackupBadge } from '@/components/infrastructure/backup-badge';
import { BACKUP_EVENTS } from '@/components/infrastructure/history-events';
import PasswordInput from '@/components/password-input';
import { DetailTabs } from '@/components/records/detail-tabs';
import { EntityDialog } from '@/components/records/entity-dialog';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { HistoryTab } from '@/components/records/history-tab';
import { Notice } from '@/components/records/notice';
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
    nowLocal,
    todayIsoDate,
} from '@/lib/format';
import { show as showClient } from '@/routes/clients';
import {
    cancel,
    complete,
    destroy,
    fail,
    index,
    restore,
    show,
    start,
} from '@/routes/infrastructure/backups';
import { result } from '@/routes/infrastructure/backups/restores';
import { show as showDatabase } from '@/routes/infrastructure/databases';
import { show as showInstallation } from '@/routes/infrastructure/installations';
import { show as showServer } from '@/routes/infrastructure/servers';
import type {
    BackupDetail,
    BackupRestore,
    HistoryEntry,
    Option,
} from '@/types';

type Props = {
    backup: BackupDetail;
    history: HistoryEntry[];
    storages: Option[];
    can: {
        update: boolean;
        test: boolean;
        restore: boolean;
        recordTest: boolean;
        recordReal: boolean;
        delete: boolean;
    };
};

const LINK = 'underline underline-offset-2 hover:text-foreground';

/** "45 min", "2 h 10 min". */
function formatDuration(minutes: number): string {
    if (minutes < 1) {
        return 'Menos de 1 min';
    }

    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    return [hours > 0 && `${hours} h`, rest > 0 && `${rest} min`]
        .filter(Boolean)
        .join(' ');
}

export default function BackupsShow({ backup, history, storages, can }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Respaldos', href: index() },
            { title: backup.code, href: show(backup.id) },
        ],
    });

    return (
        <>
            <Head title={`${backup.code} · ${backup.name}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {backup.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                            {backup.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {backup.client ? (
                                <Link
                                    href={showClient(backup.client.id)}
                                    className={LINK}
                                >
                                    {backup.client.name}
                                </Link>
                            ) : (
                                'Propio de Metaline'
                            )}
                        </p>
                        <div className="mt-2">
                            <BackupBadge
                                status={backup.status}
                                label={backup.statusLabel}
                            />
                        </div>
                    </div>
                    <div className="flex shrink-0 flex-wrap gap-2">
                        {can.update && (
                            <>
                                <CompleteAction
                                    backup={backup}
                                    storages={storages}
                                />
                                {backup.status === 'programado' && (
                                    <Form
                                        {...start.form(backup.id)}
                                        options={{ preserveScroll: true }}
                                    >
                                        <Button type="submit" variant="outline">
                                            <Play />
                                            Marcar en ejecución
                                        </Button>
                                    </Form>
                                )}
                                <FailAction backup={backup} />
                                <CancelAction backup={backup} />
                            </>
                        )}
                        {can.test && (
                            <RestoreAction backup={backup} kind="prueba" />
                        )}
                        {can.restore && (
                            <RestoreAction backup={backup} kind="real" />
                        )}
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
                                title="Eliminar respaldo"
                                description="Solo para corregir uno programado por error."
                                confirmLabel="Eliminar"
                                form={destroy.form(backup.id)}
                                destructive
                            />
                        )}
                    </div>
                </header>

                {backup.late && (
                    <Notice icon={OctagonAlert}>
                        Pasó su hora y no tiene resultado. Anota si se completó,
                        falló o se canceló.
                    </Notice>
                )}
                {backup.failureReason && (
                    <Notice icon={OctagonAlert}>
                        Falló: {backup.failureReason}
                    </Notice>
                )}

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label={backup.finishedAt ? 'Terminó' : 'Programado'}
                        value={formatDateTime(
                            backup.finishedAt ?? backup.scheduledFor,
                        )}
                        hint={
                            backup.durationMinutes !== null
                                ? `Duró ${formatDuration(backup.durationMinutes).toLowerCase()}`
                                : undefined
                        }
                    />
                    <KeyFact
                        label="Tamaño"
                        value={
                            backup.sizeMb === null
                                ? null
                                : formatMegabytes(backup.sizeMb)
                        }
                    />
                    <KeyFact
                        label="Comprobado por"
                        value={backup.verifiedBy}
                        hint={
                            backup.verifiedAt
                                ? formatDateTime(backup.verifiedAt)
                                : undefined
                        }
                    />
                    <KeyFact
                        label="Se conserva hasta"
                        value={
                            backup.keepUntil
                                ? formatDate(backup.keepUntil)
                                : backup.status === 'completado'
                                  ? 'Sin límite'
                                  : null
                        }
                        hint={
                            backup.keepUntil &&
                            backup.keepUntil < todayIsoDate()
                                ? 'Plazo cumplido: comprueba si la copia aún existe'
                                : undefined
                        }
                    />
                </section>

                <DetailTabs
                    label="Secciones del respaldo"
                    tabs={[
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: <DataTab backup={backup} />,
                        },
                        {
                            key: 'restauraciones',
                            label: 'Restauraciones',
                            icon: ArchiveRestore,
                            count: backup.restores.length,
                            content: <RestoresTab backup={backup} can={can} />,
                        },
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={BACKUP_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio del respaldo."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function DataTab({ backup }: { backup: BackupDetail }) {
    return (
        <DefinitionList
            rows={[
                ['Tipo de copia', backup.typeLabel],
                [
                    'Base de datos',
                    backup.database && (
                        <Link
                            href={showDatabase(backup.database.id)}
                            className={LINK}
                        >
                            {backup.database.name}
                        </Link>
                    ),
                ],
                [
                    'Instalación',
                    backup.installation && (
                        <Link
                            href={showInstallation(backup.installation.id)}
                            className={LINK}
                        >
                            {backup.installation.code}
                        </Link>
                    ),
                ],
                [
                    'Servidor',
                    backup.server && (
                        <Link
                            href={showServer(backup.server.id)}
                            className={LINK}
                        >
                            {backup.server.name}
                        </Link>
                    ),
                ],
                ['Política', backup.schedule?.name],
                ['Dónde se guarda', backup.storageLabel],
                ['Ubicación', backup.location],
                ['Cómo se comprobó', backup.verification],
                [
                    'Observaciones',
                    backup.notes && (
                        <span className="whitespace-pre-line">
                            {backup.notes}
                        </span>
                    ),
                ],
                [
                    'Registrado por',
                    backup.createdBy &&
                        `${backup.createdBy}${backup.createdAt ? `, ${formatDateTime(backup.createdAt)}` : ''}`,
                ],
            ]}
        />
    );
}

function RestoresTab({
    backup,
    can,
}: {
    backup: BackupDetail;
    can: Props['can'];
}) {
    if (backup.restores.length === 0) {
        return (
            <TabEmptyState
                icon={ArchiveRestore}
                title="Sin restauraciones"
                text={
                    backup.status === 'completado'
                        ? 'Haz una prueba de vez en cuando: es la única forma de saber que la copia sirve.'
                        : 'Solo se puede restaurar un respaldo completado y verificado.'
                }
            />
        );
    }

    return (
        <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {backup.restores.map((item) => {
                const canRecord =
                    item.kind === 'real' ? can.recordReal : can.recordTest;

                return (
                    <li
                        key={item.id}
                        className="flex flex-wrap items-start justify-between gap-3 px-5 py-4 text-sm"
                    >
                        <div className="min-w-0">
                            <p className="font-medium">
                                {item.kindLabel} en {item.destination}
                            </p>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                Autorizada por {item.authorizedBy ?? '—'},{' '}
                                {formatDateTime(item.authorizedAt)}. Motivo:{' '}
                                {item.reason}
                            </p>
                            <p className="mt-1.5">
                                {item.succeeded === null
                                    ? 'Pendiente de hacer'
                                    : `${item.succeeded ? 'Salió bien' : 'Falló'}${item.performedOn ? `, ${formatDate(item.performedOn)}` : ''}: ${item.outcome}`}
                            </p>
                        </div>
                        {item.succeeded === null && canRecord && (
                            <ResultAction backup={backup} item={item} />
                        )}
                    </li>
                );
            })}
        </ol>
    );
}

function CompleteAction({
    backup,
    storages,
}: {
    backup: BackupDetail;
    storages: Option[];
}) {
    // Las fechas guardadas llegan con zona; el campo las quiere sin ella.
    const started = (backup.startedAt ?? backup.scheduledFor).slice(0, 16);

    return (
        <EntityDialog
            trigger={
                <Button>
                    <ClipboardCheck />
                    Registrar como completado
                </Button>
            }
            title="Registrar respaldo completado"
            description="Hazlo solo después de comprobar la copia. Quedarán tu nombre y la fecha, y ya no se podrá cambiar."
            submitLabel="Confirmar respaldo"
            form={complete.form(backup.id)}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="started_at"
                        label="Empezó"
                        required
                        error={errors.started_at}
                    >
                        <Input
                            id="started_at"
                            name="started_at"
                            type="datetime-local"
                            defaultValue={started}
                            required
                        />
                    </FormField>
                    <FormField
                        id="finished_at"
                        label="Terminó"
                        required
                        error={errors.finished_at}
                    >
                        <Input
                            id="finished_at"
                            name="finished_at"
                            type="datetime-local"
                            defaultValue={nowLocal()}
                            required
                        />
                    </FormField>
                    <FormField
                        id="size"
                        label="Tamaño de la copia"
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
                        id="storage"
                        label="Dónde se guardó"
                        required
                        error={errors.storage}
                    >
                        <OptionSelect
                            name="storage"
                            items={storages}
                            defaultValue={backup.storage}
                        />
                    </FormField>
                    <FormField
                        id="location"
                        label="Ubicación"
                        required
                        error={errors.location}
                    >
                        <Input
                            id="location"
                            name="location"
                            defaultValue={backup.location ?? ''}
                            maxLength={255}
                            required
                        />
                    </FormField>
                    <FormField
                        id="verification"
                        label="Cómo lo comprobaste"
                        required
                        error={errors.verification}
                        hint="Por ejemplo: abrí el archivo y revisé que estén todas las tablas."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="verification"
                            name="verification"
                            rows={2}
                            minLength={10}
                            maxLength={230}
                            required
                        />
                    </FormField>
                    <div className="sm:col-span-2">
                        <label className="flex items-start gap-2.5 text-sm">
                            <input
                                type="checkbox"
                                name="verified"
                                value="1"
                                required
                                className="mt-0.5 size-4 rounded border-input accent-primary"
                            />
                            Comprobé que la copia existe y se puede leer.
                        </label>
                        {errors.verified && (
                            <p className="mt-1.5 text-sm text-destructive-foreground">
                                {errors.verified}
                            </p>
                        )}
                    </div>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

function FailAction({ backup }: { backup: BackupDetail }) {
    return (
        <ConfirmAction
            trigger={
                <Button variant="outline">
                    <OctagonAlert />
                    Falló
                </Button>
            }
            title="Registrar como fallido"
            description="Quedará como aviso hasta que haya un respaldo posterior completado."
            confirmLabel="Registrar fallo"
            form={fail.form(backup.id)}
        >
            {(errors) => (
                <div className="space-y-4">
                    <FormField
                        id="finished_at"
                        label="Cuándo falló"
                        required
                        error={errors.finished_at}
                    >
                        <Input
                            id="finished_at"
                            name="finished_at"
                            type="datetime-local"
                            defaultValue={nowLocal()}
                            required
                        />
                    </FormField>
                    <ReasonField errors={errors} label="Qué pasó" max={230} />
                </div>
            )}
        </ConfirmAction>
    );
}

function CancelAction({ backup }: { backup: BackupDetail }) {
    return (
        <ConfirmAction
            trigger={
                <Button variant="ghost">
                    <CircleSlash />
                    Cancelar respaldo
                </Button>
            }
            title="Cancelar respaldo"
            description="Para uno que ya no se hará. Conserva su historial."
            confirmLabel="Cancelar respaldo"
            form={cancel.form(backup.id)}
        >
            {(errors) => (
                <ReasonField errors={errors} label="Motivo" max={230} />
            )}
        </ConfirmAction>
    );
}

/** Autoriza una restauración. La hace el equipo, no el panel. */
function RestoreAction({
    backup,
    kind,
}: {
    backup: BackupDetail;
    kind: BackupRestore['kind'];
}) {
    const real = kind === 'real';

    return (
        <ConfirmAction
            trigger={
                <Button variant={real ? 'ghost' : 'outline'}>
                    {real ? <ArchiveRestore /> : <FlaskConical />}
                    {real ? 'Autorizar restauración' : 'Probar restauración'}
                </Button>
            }
            title={
                real
                    ? 'Autorizar restauración real'
                    : 'Autorizar prueba de restauración'
            }
            description={
                real
                    ? 'Reemplaza datos en uso. El panel no la ejecuta: deja tu autorización en el historial y el equipo la hace en el servidor.'
                    : 'Hazla en un lugar aparte, nunca sobre los datos en uso. El panel no la ejecuta: después anotas cómo salió.'
            }
            confirmLabel="Autorizar"
            form={restore.form(backup.id)}
            destructive={real}
        >
            {(errors) => (
                <div className="space-y-4">
                    <input type="hidden" name="kind" value={kind} />
                    <FormField
                        id="destination"
                        label="Destino"
                        required
                        error={errors.destination}
                        hint="Servidor y base o carpeta donde se restaurará."
                    >
                        <Input
                            id="destination"
                            name="destination"
                            maxLength={150}
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <FormField
                        id="destination_confirmation"
                        label="Repite el destino"
                        required
                        error={errors.destination_confirmation}
                    >
                        <Input
                            id="destination_confirmation"
                            name="destination_confirmation"
                            maxLength={150}
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <ReasonField errors={errors} label="Motivo" max={200} />
                    <FormField
                        id="password"
                        label="Tu contraseña"
                        required
                        error={errors.password}
                    >
                        <PasswordInput
                            id="password"
                            name="password"
                            autoComplete="current-password"
                            required
                        />
                    </FormField>
                </div>
            )}
        </ConfirmAction>
    );
}

function ResultAction({
    backup,
    item,
}: {
    backup: BackupDetail;
    item: BackupRestore;
}) {
    return (
        <ConfirmAction
            trigger={
                <Button size="sm" variant="outline">
                    <CircleCheck />
                    Anotar resultado
                </Button>
            }
            title="Resultado de la restauración"
            description={`${item.kindLabel} en ${item.destination}. No se podrá cambiar.`}
            confirmLabel="Guardar resultado"
            form={result.form({ backup: backup.id, restore: item.id })}
        >
            {(errors) => (
                <div className="space-y-4">
                    <FormField
                        id="succeeded"
                        label="Resultado"
                        required
                        error={errors.succeeded}
                    >
                        <OptionSelect
                            name="succeeded"
                            items={[
                                { value: '1', label: 'Salió bien' },
                                { value: '0', label: 'Falló' },
                            ]}
                            placeholder="Selecciona"
                        />
                    </FormField>
                    <FormField
                        id="performed_on"
                        label="Hecha el"
                        required
                        error={errors.performed_on}
                    >
                        <Input
                            id="performed_on"
                            name="performed_on"
                            type="date"
                            max={todayIsoDate()}
                            defaultValue={todayIsoDate()}
                            required
                        />
                    </FormField>
                    <FormField
                        id="outcome"
                        label="Qué se comprobó"
                        required
                        error={errors.outcome}
                    >
                        <Textarea
                            id="outcome"
                            name="outcome"
                            rows={2}
                            maxLength={200}
                            required
                        />
                    </FormField>
                </div>
            )}
        </ConfirmAction>
    );
}

function ReasonField({
    errors,
    label,
    max,
}: {
    errors: Record<string, string>;
    label: string;
    max: number;
}) {
    return (
        <FormField id="reason" label={label} required error={errors.reason}>
            <Textarea
                id="reason"
                name="reason"
                rows={2}
                maxLength={max}
                required
            />
        </FormField>
    );
}
