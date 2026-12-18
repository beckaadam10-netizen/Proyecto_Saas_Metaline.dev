import { Form, Head, Link } from '@inertiajs/react';
import { CalendarClock, Pause, Pencil, Play, Plus, Trash2 } from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { BackupDialog } from '@/components/infrastructure/backup-dialog';
import { BackupNav } from '@/components/infrastructure/backup-nav';
import { ScheduleDialog } from '@/components/infrastructure/schedule-dialog';
import { Pagination } from '@/components/pagination';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as backupsIndex } from '@/routes/infrastructure/backups';
import { destroy, index, toggle } from '@/routes/infrastructure/schedules';
import type { BackupFormOptions, BackupSchedule, Paginated } from '@/types';

type Props = {
    schedules: Paginated<BackupSchedule>;
    /** null si el usuario no puede gestionar políticas. */
    form: BackupFormOptions | null;
};

export default function BackupSchedules({ schedules, form }: Props) {
    const createButton = form && (
        <ScheduleDialog
            options={form}
            trigger={
                <Button>
                    <Plus />
                    Nueva política
                </Button>
            }
        />
    );

    return (
        <>
            <Head title="Políticas de respaldo" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura"
                    title="Políticas de respaldo"
                    description="Cada cuánto debe haber un respaldo, dónde se guarda y cuánto se conserva. Sirven para avisar cuando falta uno."
                    actions={schedules.data.length > 0 && createButton}
                />
                <BackupNav />

                {schedules.data.length === 0 ? (
                    <TabEmptyState
                        icon={CalendarClock}
                        title="Aún no hay políticas"
                        text="Crea una por cada base de datos o instalación que deba respaldarse con regularidad."
                        action={createButton}
                    />
                ) : (
                    <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                        {schedules.data.map((item) => (
                            <li
                                key={item.id}
                                className="flex flex-col gap-3 px-5 py-4 text-sm lg:flex-row lg:items-center lg:justify-between"
                            >
                                <div className="min-w-0">
                                    <p className="font-medium">
                                        {item.name}
                                        {!item.isActive && (
                                            <span className="ml-2 text-xs font-normal text-muted-foreground">
                                                Pausada
                                            </span>
                                        )}
                                    </p>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        {[
                                            `${item.typeLabel} de ${item.targetName}`,
                                            item.client?.name ?? 'Metaline',
                                            item.frequencyLabel,
                                            item.storageLabel,
                                            item.retentionDays
                                                ? `se conserva ${item.retentionDays} ${item.retentionDays === 1 ? 'día' : 'días'}`
                                                : 'se conserva sin límite',
                                        ].join(' · ')}
                                    </p>
                                    {item.nextRunOn && item.isActive && (
                                        <p
                                            className={cn(
                                                'mt-1 text-xs',
                                                item.overdue
                                                    ? 'font-medium text-destructive-foreground'
                                                    : 'text-muted-foreground',
                                            )}
                                        >
                                            {item.overdue
                                                ? `Falta el respaldo del ${formatDate(item.nextRunOn)}`
                                                : `Próximo: ${formatDate(item.nextRunOn)}`}
                                        </p>
                                    )}
                                </div>
                                <div className="flex shrink-0 flex-wrap items-center gap-1">
                                    {item.backupsCount > 0 && (
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            asChild
                                        >
                                            <Link
                                                href={backupsIndex({
                                                    query: { q: item.name },
                                                })}
                                            >
                                                Ver {item.backupsCount}
                                            </Link>
                                        </Button>
                                    )}
                                    {form && (
                                        <>
                                            {item.isActive && (
                                                <BackupDialog
                                                    options={form}
                                                    schedule={item}
                                                    trigger={
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                        >
                                                            <Plus />
                                                            Registrar respaldo
                                                        </Button>
                                                    }
                                                />
                                            )}
                                            <ScheduleDialog
                                                key={`${item.nextRunOn}-${item.frequency}`}
                                                options={form}
                                                schedule={item}
                                                trigger={
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={`Editar ${item.name}`}
                                                    >
                                                        <Pencil />
                                                    </Button>
                                                }
                                            />
                                            <Form
                                                {...toggle.form(item.id)}
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                            >
                                                <Button
                                                    type="submit"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`${item.isActive ? 'Pausar' : 'Activar'} ${item.name}`}
                                                >
                                                    {item.isActive ? (
                                                        <Pause />
                                                    ) : (
                                                        <Play />
                                                    )}
                                                </Button>
                                            </Form>
                                            {item.backupsCount === 0 && (
                                                <ConfirmAction
                                                    trigger={
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Eliminar ${item.name}`}
                                                        >
                                                            <Trash2 />
                                                        </Button>
                                                    }
                                                    title="Eliminar política"
                                                    description="Todavía no tiene respaldos. Las copias reales no se tocan."
                                                    confirmLabel="Eliminar"
                                                    form={destroy.form(item.id)}
                                                    destructive
                                                />
                                            )}
                                        </>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                {schedules.last_page > 1 && (
                    <Pagination paginator={schedules} />
                )}
            </div>
        </>
    );
}

BackupSchedules.layout = {
    breadcrumbs: [
        { title: 'Respaldos', href: backupsIndex() },
        { title: 'Políticas', href: index() },
    ],
};
