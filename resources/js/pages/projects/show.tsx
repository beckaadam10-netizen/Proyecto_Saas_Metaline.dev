import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Archive,
    FileText,
    History,
    KanbanSquare,
    LayoutList,
    LifeBuoy,
    ListChecks,
    Package,
    Pencil,
    Plus,
    ReceiptText,
    RefreshCw,
    Server,
    Trash2,
    Wrench,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import PasswordInput from '@/components/password-input';
import { ChargesTab } from '@/components/projects/charges-tab';
import { DeliverablesTab } from '@/components/projects/deliverables-tab';
import { InstallationList } from '@/components/infrastructure/installation-list';
import { PROJECT_EVENTS } from '@/components/projects/history-events';
import {
    dueNote,
    PriorityLabel,
    ProjectBadge,
} from '@/components/projects/project-badges';
import { RequirementsTab } from '@/components/projects/requirements-tab';
import { TasksTab } from '@/components/projects/tasks-tab';
import {
    ContractsTab,
    TicketsTab,
} from '@/components/projects/operation-lists';
import { QuotationList } from '@/components/projects/quotation-list';
import { ActionButton } from '@/components/records/action-button';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { HistoryTab } from '@/components/records/history-tab';
import { Notice } from '@/components/records/notice';
import { OptionSelect } from '@/components/records/option-select';
import { ReasonField } from '@/components/records/reason-field';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/format';
import { show as showClient } from '@/routes/clients';
import {
    archive,
    destroy,
    edit,
    index,
    restore,
    show,
    status,
} from '@/routes/projects';
import { create as createQuotation } from '@/routes/projects/quotations';
import type {
    HistoryEntry,
    MaintenanceContract,
    MaintenanceFormOptions,
    Option,
    Installation,
    InstallationFormOptions,
    ProjectDetail,
    ProjectPlan,
    ProjectStatus,
    ProjectWork,
    QuotationItem,
    SupportTicket,
    TicketFormOptions,
} from '@/types';

type StatusOption = Option<ProjectStatus> & { needsReason: boolean };

type Props = {
    project: ProjectDetail;
    history: HistoryEntry[];
    /** Solo para quien puede ver importes. */
    quotations: QuotationItem[] | null;
    work: ProjectWork;
    /** null si el usuario no ve la infraestructura. */
    installations: Installation[] | null;
    /** null si el usuario no puede registrar instalaciones. */
    installationForm: InstallationFormOptions | null;
    contracts: MaintenanceContract[];
    contractForm: MaintenanceFormOptions | null;
    tickets: SupportTicket[];
    ticketForm: TicketFormOptions | null;
    /** null si falta el presupuesto o si no puede verlo. */
    plan: ProjectPlan | null;
    linkable: Option[];
    milestoneKinds: Option[];
    statuses: StatusOption[];
    can: {
        requirements: boolean;
        tasks: boolean;
        deliverables: boolean;
        viewCharges: boolean;
        charge: boolean;
        registerPayment: boolean;
        quote: boolean;
        update: boolean;
        viewBudget: boolean;
        archive: boolean;
        restore: boolean;
        delete: boolean;
    };
};

export default function ProjectsShow({
    project,
    history,
    quotations,
    work,
    installations,
    installationForm,
    contracts,
    contractForm,
    tickets,
    ticketForm,
    plan,
    linkable,
    milestoneKinds,
    statuses,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Sistemas a la medida', href: index() },
            { title: project.code, href: show(project.id) },
        ],
    });

    const tasks = work.stages.flatMap((stage) => stage.tasks);
    const longText = (text: string | null) =>
        text && <span className="whitespace-pre-line">{text}</span>;

    return (
        <>
            <Head title={`${project.code} · ${project.name}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {project.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {project.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            <Link
                                href={showClient(project.client.id)}
                                className="underline underline-offset-2 hover:text-foreground"
                            >
                                {project.client.name}
                            </Link>
                            {` · ${project.systemTypeLabel}`}
                        </p>
                        <div className="mt-2 flex flex-wrap items-center gap-3">
                            <ProjectBadge
                                status={project.status}
                                label={project.statusLabel}
                            />
                            <PriorityLabel
                                priority={project.priority}
                                label={`Prioridad ${project.priorityLabel.toLowerCase()}`}
                            />
                        </div>
                    </div>
                    <div className="flex shrink-0 flex-wrap gap-2">
                        {can.update && (
                            <>
                                <StatusAction
                                    key={project.status}
                                    project={project}
                                    statuses={statuses}
                                    openTasks={
                                        tasks.filter(
                                            (task) =>
                                                task.status !== 'terminada' &&
                                                task.status !== 'cancelada',
                                        ).length
                                    }
                                />
                                <Button variant="outline" asChild>
                                    <Link href={edit(project.id)}>
                                        <Pencil />
                                        Editar
                                    </Link>
                                </Button>
                            </>
                        )}
                        {can.archive && (
                            <ActionButton
                                variant="outline"
                                size="default"
                                action={archive(project.id)}
                            >
                                <Archive />
                                Archivar
                            </ActionButton>
                        )}
                        {can.delete && <DeleteAction project={project} />}
                    </div>
                </header>

                {project.archived && (
                    <Notice icon={Archive}>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            Archivado: no aparece en el listado y no se puede
                            modificar.
                            {can.restore && (
                                <ActionButton
                                    variant="outline"
                                    action={restore(project.id)}
                                >
                                    Desarchivar
                                </ActionButton>
                            )}
                        </span>
                    </Notice>
                )}

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Responsable"
                        value={project.responsible ?? 'Sin asignar'}
                    />
                    <KeyFact
                        label="Inicio"
                        value={
                            project.startsOn
                                ? formatDate(project.startsOn)
                                : null
                        }
                        hint={
                            work.progress !== null
                                ? `Avance: ${work.progress} %`
                                : undefined
                        }
                    />
                    <KeyFact
                        label="Entrega estimada"
                        value={project.dueOn ? formatDate(project.dueOn) : null}
                        hint={
                            project.finishedOn
                                ? `Finalizado el ${formatDate(project.finishedOn)}`
                                : (dueNote(project) ?? undefined)
                        }
                    />
                    {can.viewBudget && (
                        <KeyFact
                            hint={
                                plan
                                    ? `Cobrado: ${formatCurrency(plan.collected, plan.currency)}`
                                    : undefined
                            }
                            label="Presupuesto aprobado"
                            value={
                                project.budget !== null && project.currency
                                    ? formatCurrency(
                                          project.budget,
                                          project.currency,
                                      )
                                    : null
                            }
                        />
                    )}
                </section>

                <DetailTabs
                    label="Secciones del proyecto"
                    tabs={[
                        {
                            key: 'informacion',
                            label: 'Información',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        ['Cliente', project.client.name],
                                        [
                                            'Tipo de sistema',
                                            project.systemTypeLabel,
                                        ],
                                        [
                                            'Fecha de solicitud',
                                            formatDate(project.requestedOn),
                                        ],
                                        [
                                            'Registrado por',
                                            project.createdBy &&
                                                `${project.createdBy}${project.createdAt ? `, ${formatDateTime(project.createdAt)}` : ''}`,
                                        ],
                                        [
                                            'Descripción',
                                            longText(project.description),
                                        ],
                                        [
                                            'Observaciones',
                                            longText(project.notes),
                                        ],
                                    ]}
                                />
                            ),
                        },
                        {
                            key: 'requerimientos',
                            label: 'Requerimientos',
                            icon: ListChecks,
                            count: work.requirements.length,
                            content: (
                                <RequirementsTab
                                    projectId={project.id}
                                    items={work.requirements}
                                    importable={work.importable}
                                    options={work.options}
                                    canManage={can.requirements}
                                />
                            ),
                        },
                        {
                            key: 'tareas',
                            label: 'Tareas',
                            icon: KanbanSquare,
                            count: tasks.length,
                            content: (
                                <TasksTab
                                    projectId={project.id}
                                    stages={work.stages}
                                    progress={work.progress}
                                    options={work.options}
                                    canManage={can.tasks}
                                />
                            ),
                        },
                        {
                            key: 'entregables',
                            label: 'Entregables',
                            icon: Package,
                            count: work.deliverables.length,
                            content: (
                                <DeliverablesTab
                                    projectId={project.id}
                                    items={work.deliverables}
                                    canManage={can.deliverables}
                                />
                            ),
                        },
                        ...(can.viewCharges
                            ? [
                                  {
                                      key: 'cobros',
                                      label: 'Cobros',
                                      icon: ReceiptText,
                                      count: plan?.items.length,
                                      content: plan ? (
                                          <ChargesTab
                                              projectId={project.id}
                                              plan={plan}
                                              kinds={milestoneKinds}
                                              linkable={linkable}
                                              canManage={can.charge}
                                              canRegisterPayment={
                                                  can.registerPayment
                                              }
                                          />
                                      ) : (
                                          <TabEmptyState
                                              icon={ReceiptText}
                                              title="Falta el presupuesto"
                                              text="Para planificar los cobros, registra el presupuesto aprobado o aprueba una cotización."
                                              action={
                                                  can.update && (
                                                      <Button size="sm" asChild>
                                                          <Link
                                                              href={edit(
                                                                  project.id,
                                                              )}
                                                          >
                                                              Registrar
                                                              presupuesto
                                                          </Link>
                                                      </Button>
                                                  )
                                              }
                                          />
                                      ),
                                  },
                              ]
                            : []),
                        ...(quotations
                            ? [
                                  {
                                      key: 'cotizaciones',
                                      label: 'Cotizaciones',
                                      icon: FileText,
                                      count: quotations.length,
                                      content: (
                                          <QuotationList
                                              items={quotations}
                                              action={
                                                  can.quote && (
                                                      <Button size="sm" asChild>
                                                          <Link
                                                              href={createQuotation(
                                                                  {
                                                                      query: {
                                                                          proyecto:
                                                                              project.id,
                                                                      },
                                                                  },
                                                              )}
                                                          >
                                                              <Plus />
                                                              Nueva cotización
                                                          </Link>
                                                      </Button>
                                                  )
                                              }
                                          />
                                      ),
                                  },
                              ]
                            : []),
                        ...(installations
                            ? [
                                  {
                                      key: 'instalaciones',
                                      label: 'Instalaciones',
                                      icon: Server,
                                      count: installations.length,
                                      content: (
                                          <InstallationList
                                              items={installations}
                                              form={installationForm}
                                              fixed={{
                                                  kind: 'a_medida',
                                                  clientId: project.client.id,
                                                  projectId: project.id,
                                              }}
                                              emptyText="Registra dónde quedó instalado el sistema: servidor, dominio y base de datos."
                                          />
                                      ),
                                  },
                              ]
                            : []),
                        {
                            key: 'mantenimiento',
                            label: 'Mantenimiento',
                            icon: Wrench,
                            count: contracts.length,
                            content: (
                                <ContractsTab
                                    projectId={project.id}
                                    items={contracts}
                                    form={contractForm}
                                />
                            ),
                        },
                        {
                            key: 'soporte',
                            label: 'Soporte',
                            icon: LifeBuoy,
                            count: tickets.length,
                            content: (
                                <TicketsTab
                                    projectId={project.id}
                                    items={tickets}
                                    form={ticketForm}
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
                                    events={PROJECT_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio del proyecto."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

/** Cancelar, retroceder o reabrir exige motivo; avanzar, no. */
function StatusAction({
    project,
    statuses,
    openTasks,
}: {
    project: ProjectDetail;
    statuses: StatusOption[];
    openTasks: number;
}) {
    // Propone el siguiente paso; si ya terminó, no propone nada.
    const [target, setTarget] = useState<string>(
        statuses.find((item) => !item.needsReason)?.value ?? '',
    );
    const selected = statuses.find((item) => item.value === target);

    return (
        <ConfirmAction
            trigger={
                <Button>
                    <RefreshCw />
                    Cambiar estado
                </Button>
            }
            title="Cambiar estado del proyecto"
            description={`Estado actual: ${project.statusLabel}. El cambio queda en el historial.`}
            confirmLabel="Cambiar estado"
            form={status.form(project.id)}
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
                            items={statuses}
                            value={target}
                            onValueChange={setTarget}
                            placeholder="Selecciona un estado"
                        />
                    </FormField>
                    {target === 'finalizado' && openTasks > 0 && (
                        <p className="text-sm text-muted-foreground">
                            {openTasks === 1
                                ? 'Queda 1 tarea sin terminar.'
                                : `Quedan ${openTasks} tareas sin terminar.`}{' '}
                            Puedes finalizarlo igual.
                        </p>
                    )}
                    {selected?.needsReason && <ReasonField errors={errors} />}
                </div>
            )}
        </ConfirmAction>
    );
}

function DeleteAction({ project }: { project: ProjectDetail }) {
    return (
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
            title={`Eliminar ${project.code}`}
            description="Solo se puede eliminar un proyecto recién solicitado y sin cobros. Si ya se trabajó en él, cancélalo para conservar su historial."
            confirmLabel="Eliminar proyecto"
            form={destroy.form(project.id)}
            destructive
        >
            {(errors) => (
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
            )}
        </ConfirmAction>
    );
}
