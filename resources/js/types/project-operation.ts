/**
 * Instalaciones, mantenimiento y soporte (App\Support\OperationPresenter).
 */
import type { Option } from './common';
import type { Priority } from './projects';
import type { SubscriptionCharge } from './subscriptions';

export type DeploymentStatus =
    | 'activo'
    | 'fallido'
    | 'retirado'
    | 'reemplazado';

export type MaintenanceStatus =
    | 'vigente'
    | 'por_iniciar'
    | 'vencido'
    | 'cancelado';

export type TicketStatus =
    | 'abierto'
    | 'en_revision'
    | 'en_proceso'
    | 'pendiente_cliente'
    | 'resuelto'
    | 'cerrado';

type ProjectRef = { id: number; code: string; name: string };

export type ProjectDeployment = {
    id: number;
    environment: string;
    environmentLabel: string;
    version: string | null;
    domain: string | null;
    server: string | null;
    provider: string | null;
    databaseName: string | null;
    deployedOn: string;
    status: DeploymentStatus;
    statusLabel: string;
    notes: string | null;
    createdBy: string | null;
};

export type MaintenanceContract = {
    id: number;
    code: string;
    name: string;
    project: ProjectRef;
    client: { id: number; name: string };
    startsOn: string;
    endsOn: string;
    daysLeft: number;
    endsSoon: boolean;
    periodLabel: string;
    /** null si el usuario no puede ver importes. */
    price: number | null;
    currency: string | null;
    status: MaintenanceStatus;
    statusLabel: string;
};

export type MaintenanceInstallment = {
    startsOn: string;
    endsOn: string;
    amount: number;
    charge: SubscriptionCharge | null;
};

export type MaintenanceContractDetail = MaintenanceContract & {
    scope: string | null;
    conditions: string | null;
    billingPeriod: string;
    nextStartsOn: string;
    terms: {
        id: number;
        number: number;
        startsOn: string;
        endsOn: string;
        periodLabel: string;
        price: number | null;
        notes: string | null;
        createdBy: string | null;
        createdAt: string;
    }[];
    /** null si el usuario no puede ver los cobros. */
    installments: MaintenanceInstallment[] | null;
};

export type MaintenanceFormOptions = {
    projects: Option[];
    periods: Option[];
    currencies: Option[];
};

export type SupportTicket = {
    id: number;
    code: string;
    title: string;
    project: ProjectRef;
    client: { id: number; name: string };
    categoryLabel: string;
    priority: Priority;
    priorityLabel: string;
    status: TicketStatus;
    statusLabel: string;
    isOpen: boolean;
    responsible: string | null;
    reportedOn: string;
    resolvedOn: string | null;
};

export type SupportTicketDetail = SupportTicket & {
    description: string | null;
    category: string;
    responsibleId: string | null;
    solution: string | null;
    createdBy: string | null;
    createdAt: string | null;
};

export type TicketFormOptions = {
    projects: Option[];
    categories: Option[];
    priorities: Option[];
    responsibles: Option[];
};
