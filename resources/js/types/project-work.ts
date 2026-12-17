/**
 * Trabajo de un proyecto (App\Support\WorkPresenter).
 */
import type { Option } from './common';
import type { Priority } from './projects';

export type RequirementStatus =
    | 'pendiente'
    | 'en_proceso'
    | 'cumplido'
    | 'descartado';

export type TaskStatus =
    | 'pendiente'
    | 'en_curso'
    | 'bloqueada'
    | 'terminada'
    | 'cancelada';

export type VersionStatus = 'en_revision' | 'aprobada' | 'rechazada';

export type ProjectRequirement = {
    id: number;
    category: string;
    categoryLabel: string;
    name: string;
    description: string | null;
    module: string | null;
    priority: Priority;
    priorityLabel: string;
    status: RequirementStatus;
    statusLabel: string;
    notes: string | null;
    /** El cliente lo aprobó tal como está escrito. */
    approvedOn: string | null;
    createdOn: string | null;
};

export type ProjectTask = {
    id: number;
    stageId: number;
    name: string;
    description: string | null;
    responsibleId: string | null;
    responsible: string | null;
    priority: Priority;
    priorityLabel: string;
    status: TaskStatus;
    statusLabel: string;
    progress: number;
    startsOn: string | null;
    dueOn: string | null;
    isLate: boolean;
    notes: string | null;
};

export type ProjectStage = {
    id: number;
    name: string;
    /** Promedio de sus tareas; null si no tiene. */
    progress: number | null;
    tasks: ProjectTask[];
};

export type ProjectVersion = {
    id: number;
    number: string;
    deliveredOn: string;
    documentation: string | null;
    notes: string | null;
    status: VersionStatus;
    statusLabel: string;
    decidedOn: string | null;
    decisionNote: string | null;
    createdBy: string | null;
    files: { id: number; name: string; size: number }[];
};

export type ProjectDeliverable = {
    id: number;
    name: string;
    description: string | null;
    versions: ProjectVersion[];
};

export type WorkOptions = {
    categories: Option[];
    requirementStatuses: Option[];
    priorities: Option[];
    taskStatuses: Option[];
    responsibles: Option[];
};

export type ProjectWork = {
    requirements: ProjectRequirement[];
    /** Renglones de la cotización aprobada que se pueden traer. */
    importable: number;
    progress: number | null;
    stages: ProjectStage[];
    deliverables: ProjectDeliverable[];
    options: WorkOptions;
};
