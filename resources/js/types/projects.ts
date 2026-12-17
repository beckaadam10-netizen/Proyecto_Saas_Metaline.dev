/**
 * Tipos de los sistemas a la medida (App\Support\ProjectPresenter).
 */
import type { Option } from './common';
import type { SubscriptionCharge } from './subscriptions';

export type ProjectStatus =
    | 'solicitado'
    | 'analisis'
    | 'cotizacion'
    | 'por_aprobar'
    | 'aprobado'
    | 'desarrollo'
    | 'pruebas'
    | 'entrega'
    | 'finalizado'
    | 'cancelado';

export type Priority = 'baja' | 'media' | 'alta' | 'urgente';

export type ProjectItem = {
    id: number;
    code: string;
    name: string;
    client: { id: number; name: string };
    systemTypeLabel: string;
    responsible: string | null;
    status: ProjectStatus;
    statusLabel: string;
    priority: Priority;
    priorityLabel: string;
    dueOn: string | null;
    daysLeft: number | null;
    isLate: boolean;
    archived: boolean;
    /** Avance real de sus tareas; null si no tiene. */
    progress: number | null;
    /** Importes: null si no hay, o si el usuario no puede verlos. */
    budget: number | null;
    currency: string | null;
};

export type ProjectDetail = ProjectItem & {
    description: string | null;
    notes: string | null;
    requestedOn: string;
    startsOn: string | null;
    finishedOn: string | null;
    createdBy: string | null;
    createdAt: string | null;
};

export type ProjectFormValues = {
    id: number;
    code: string;
    client: string;
    name: string;
    system_type: string;
    description: string;
    responsible_id: string;
    priority: string;
    requested_on: string;
    starts_on: string;
    due_on: string;
    budget: string;
    currency: string;
    notes: string;
};

export type ProjectFormOptions = {
    systemTypes: Option[];
    priorities: Option[];
    currencies: Option[];
    responsibles: Option[];
};

export type ProjectFilters = {
    q: string | null;
    cliente: number | null;
    responsable: number | null;
    estado: ProjectStatus | null;
    prioridad: Priority | null;
    ver: 'activos' | 'atrasados' | 'archivados' | null;
};

/** Cobro previsto. `obligation` es su cuenta por cobrar, si ya se generó. */
export type ProjectMilestone = {
    id: number;
    kind: string;
    kindLabel: string;
    name: string;
    amount: number;
    dueOn: string | null;
    /** La cuenta existía antes y se vinculó. */
    linked: boolean;
    obligation: SubscriptionCharge | null;
};

export type ProjectPlan = {
    currency: string;
    budget: number;
    planned: number;
    unplanned: number;
    billed: number;
    collected: number;
    pending: number;
    items: ProjectMilestone[];
};
