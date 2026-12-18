import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Database as DatabaseIcon,
    Globe,
    HardDriveDownload,
    History,
    LayoutList,
    Pencil,
    Plus,
    RefreshCw,
    Rocket,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { BackupDialog } from '@/components/infrastructure/backup-dialog';
import { BackupList } from '@/components/infrastructure/backup-list';
import { DatabaseDialog } from '@/components/infrastructure/database-dialog';
import { DatabaseList } from '@/components/infrastructure/database-list';
import { DomainList } from '@/components/infrastructure/domain-list';
import { INSTALLATION_EVENTS } from '@/components/infrastructure/history-events';
import { InstallationBadge } from '@/components/infrastructure/installation-badge';
import { InstallationDialog } from '@/components/infrastructure/installation-dialog';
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
import { formatDate, formatDateTime, todayIsoDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { show as showClient } from '@/routes/clients';
import { index as infrastructure } from '@/routes/infrastructure';
import {
    deploy,
    destroy,
    index,
    show,
    status,
} from '@/routes/infrastructure/installations';
import { show as showServer } from '@/routes/infrastructure/servers';
import { show as showSubscription } from '@/routes/subscriptions';
import type {
    Backup,
    BackupFormOptions,
    Database,
    DatabaseFormOptions,
    Domain,
    HistoryEntry,
    InstallationDetail,
    InstallationFormOptions,
    InstallationOptions,
} from '@/types';

type Props = {
    installation: InstallationDetail;
    history: HistoryEntry[];
    domains: Domain[];
    databases: Database[];
    backups: Backup[];
    /** null si el usuario no puede registrar respaldos. */
    backupForm: BackupFormOptions | null;
    /** null si el usuario no puede registrar bases de datos. */
    databaseForm: DatabaseFormOptions | null;
    options: InstallationOptions;
    /** null si el usuario no puede modificarla. */
    form: InstallationFormOptions | null;
    can: { update: boolean; delete: boolean };
};

const LINK = 'underline underline-offset-2 hover:text-foreground';

export default function InstallationsShow({
    installation,
    history,
    domains,
    databases,
    backups,
    backupForm,
    databaseForm,
    options,
    form,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Infraestructura Cloud', href: infrastructure() },
            { title: 'Instalaciones', href: index() },
            { title: installation.code, href: show(installation.id) },
        ],
    });

    const retired = installation.status === 'retirada';

    return (
        <>
            <Head
                title={`${installation.code} · ${installation.client.name}`}
            />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {installation.code} · {installation.kindLabel}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {installation.target.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Para{' '}
                            <Link
                                href={showClient(installation.client.id)}
                                className={LINK}
                            >
                                {installation.client.name}
                            </Link>
                            {' · '}
                            <Link
                                href={installation.target.href}
                                className={LINK}
                            >
                                {installation.target.code ?? 'Ver producto'}
                            </Link>
                            {installation.subscription && (
                                <>
                                    {' · Suscripción '}
                                    <Link
                                        href={showSubscription(
                                            installation.subscription.id,
                                        )}
                                        className={LINK}
                                    >
                                        {installation.subscription.code}
                                    </Link>
                                    {` (${installation.subscription.statusLabel.toLowerCase()})`}
                                </>
                            )}
                        </p>
                        <div className="mt-2">
                            <InstallationBadge
                                status={installation.status}
                                label={installation.statusLabel}
                            />
                        </div>
                    </div>
                    {form && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            {!retired && (
                                <DeployAction
                                    installation={installation}
                                    options={options}
                                />
                            )}
                            <StatusAction
                                key={installation.status}
                                installation={installation}
                                options={options}
                            />
                            <InstallationDialog
                                options={form}
                                installation={installation}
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
                                    title="Eliminar instalación"
                                    description="Solo para corregir un registro hecho por error. Su historial se conserva en la auditoría."
                                    confirmLabel="Eliminar"
                                    form={destroy.form(installation.id)}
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
                        label="Servidor"
                        value={
                            installation.server &&
                            `${installation.server.name} (${installation.server.modeLabel.toLowerCase()})`
                        }
                    />
                    <KeyFact label="Dominio" value={installation.domain} />
                    <KeyFact
                        label="Versión"
                        value={installation.version}
                        hint={
                            installation.lastDeployedOn
                                ? `Desplegada el ${formatDate(installation.lastDeployedOn)}`
                                : undefined
                        }
                        mono
                    />
                    <KeyFact
                        label="Ambiente"
                        value={installation.environmentLabel}
                    />
                </section>

                <DetailTabs
                    label="Secciones de la instalación"
                    tabs={[
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        [
                                            'Servidor',
                                            installation.server && (
                                                <Link
                                                    href={showServer(
                                                        installation.server.id,
                                                    )}
                                                    className={LINK}
                                                >
                                                    {installation.server.name}
                                                </Link>
                                            ),
                                        ],
                                        [
                                            'Base de datos',
                                            installation.databaseName && (
                                                <span className="font-mono">
                                                    {installation.databaseName}
                                                </span>
                                            ),
                                        ],
                                        [
                                            'Instalada el',
                                            installation.installedOn &&
                                                formatDate(
                                                    installation.installedOn,
                                                ),
                                        ],
                                        [
                                            'Observaciones técnicas',
                                            installation.notes && (
                                                <span className="whitespace-pre-line">
                                                    {installation.notes}
                                                </span>
                                            ),
                                        ],
                                        [
                                            'Registrada por',
                                            installation.createdBy &&
                                                `${installation.createdBy}${installation.createdAt ? `, ${formatDateTime(installation.createdAt)}` : ''}`,
                                        ],
                                    ]}
                                />
                            ),
                        },
                        {
                            key: 'despliegues',
                            label: 'Despliegues',
                            icon: Rocket,
                            count: installation.deployments.length,
                            content: (
                                <DeploymentsTab installation={installation} />
                            ),
                        },
                        {
                            key: 'dominios',
                            label: 'Dominios',
                            icon: Globe,
                            count: domains.length,
                            content: (
                                <DomainList
                                    items={domains}
                                    emptyTitle="Sin dominios registrados"
                                    emptyText="Al registrar un dominio en Dominios y elegir esta instalación, aparecerá aquí con su vencimiento y su certificado."
                                />
                            ),
                        },
                        {
                            key: 'bases',
                            label: 'Bases de datos',
                            icon: DatabaseIcon,
                            count: databases.length,
                            content: (
                                <DatabaseList
                                    items={databases}
                                    action={
                                        databaseForm &&
                                        installation.status !== 'retirada' && (
                                            <DatabaseDialog
                                                options={databaseForm}
                                                installation={installation}
                                                trigger={
                                                    <Button size="sm">
                                                        <Plus />
                                                        Registrar base de datos
                                                    </Button>
                                                }
                                            />
                                        )
                                    }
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
                                                    kind: 'instalacion',
                                                    id: installation.id,
                                                    name: installation.code,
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
                                    events={INSTALLATION_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio de la instalación."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function DeploymentsTab({
    installation,
}: {
    installation: InstallationDetail;
}) {
    if (installation.deployments.length === 0) {
        return (
            <TabEmptyState
                icon={Rocket}
                title="Sin despliegues"
                text="Cada instalación, actualización o reversión que registres quedará aquí, con su versión y resultado."
            />
        );
    }

    return (
        <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {installation.deployments.map((item) => (
                <li
                    key={item.id}
                    className="flex flex-wrap items-start justify-between gap-3 px-5 py-4 text-sm"
                >
                    <div className="min-w-0">
                        <p className="font-medium">
                            {item.kindLabel}
                            {item.version && (
                                <span className="font-mono">{` · ${item.version}`}</span>
                            )}
                        </p>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {formatDate(item.deployedOn)}
                            {item.createdBy && ` · ${item.createdBy}`}
                        </p>
                        {item.notes && (
                            <p className="mt-1.5 whitespace-pre-line text-muted-foreground">
                                {item.notes}
                            </p>
                        )}
                    </div>
                    <span
                        className={cn(
                            'text-xs font-medium',
                            item.result === 'exitoso'
                                ? 'text-success'
                                : 'text-destructive-foreground',
                        )}
                    >
                        {item.resultLabel}
                    </span>
                </li>
            ))}
        </ol>
    );
}

/** Registra una instalación, actualización o reversión ya hecha. */
function DeployAction({
    installation,
    options,
}: {
    installation: InstallationDetail;
    options: InstallationOptions;
}) {
    const [result, setResult] = useState('exitoso');
    const first = installation.deployments.length === 0;

    return (
        <EntityDialog
            trigger={
                <Button>
                    <Rocket />
                    Registrar despliegue
                </Button>
            }
            title="Registrar despliegue"
            description="Anota un despliegue que el equipo ya hizo. Si fue exitoso, la instalación queda con esa versión."
            submitLabel="Registrar"
            form={deploy.form(installation.id)}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="kind"
                        label="Tipo"
                        required
                        error={errors.kind}
                    >
                        <OptionSelect
                            name="kind"
                            items={options.deploymentKinds}
                            defaultValue={
                                first ? 'instalacion' : 'actualizacion'
                            }
                        />
                    </FormField>
                    <FormField
                        id="result"
                        label="Resultado"
                        required
                        error={errors.result}
                    >
                        <OptionSelect
                            name="result"
                            items={options.deploymentResults}
                            value={result}
                            onValueChange={setResult}
                        />
                    </FormField>
                    <FormField
                        id="version"
                        label="Versión"
                        required={result === 'exitoso'}
                        error={errors.version}
                    >
                        <Input
                            id="version"
                            name="version"
                            maxLength={30}
                            autoComplete="off"
                            required={result === 'exitoso'}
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
                            defaultValue={todayIsoDate()}
                            required
                        />
                    </FormField>
                    <FormField
                        id="notes"
                        label="Observaciones"
                        error={errors.notes}
                        hint="Qué cambió o qué falló. Sin contraseñas ni claves."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="notes"
                            name="notes"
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

function StatusAction({
    installation,
    options,
}: {
    installation: InstallationDetail;
    options: InstallationOptions;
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
            title="Cambiar estado de la instalación"
            description={`Estado actual: ${installation.statusLabel}. Solo cambia el registro: no se hace nada en el servidor.`}
            confirmLabel="Cambiar estado"
            form={status.form(installation.id)}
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
                            items={options.allStatuses.filter(
                                (item) => item.value !== installation.status,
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
