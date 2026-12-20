/**
 * Módulo de seguridad (App\Support\SecurityPresenter).
 */
import type { Option } from './common';

export type AccountStatus = 'activa' | 'pendiente' | 'desactivada';

export type AdminAccount = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    roleLabel: string;
    /** "pendiente": todavía no configuró su verificación en dos pasos. */
    status: AccountStatus;
    statusLabel: string;
    lastLoginAt: string | null;
    createdAt: string | null;
};

export type AdminSession = {
    /** Huella: no es el identificador real de la sesión. */
    key: string;
    user: {
        id: number;
        name: string;
        email: string;
        roleLabel: string | null;
    } | null;
    device: string;
    mobile: boolean;
    ip: string | null;
    isCurrent: boolean;
    /** Con actividad en los últimos 5 minutos. */
    inUse: boolean;
    /** null en las abiertas antes de que se registrara este dato. */
    startedAt: string | null;
    lastActiveAt: string;
    lastActiveAgo: string;
    canRevoke: boolean;
};

export type ActivityEntry = {
    key: string;
    user: string;
    userId: number | null;
    action: string;
    module: string;
    /** Un acceso que no se concretó. Lo demás se registra al completarse. */
    rejected: boolean;
    description: string | null;
    subject: {
        type: string;
        id: number;
        name: string | null;
        href: string | null;
        deleted: boolean;
    } | null;
    changes: { field: string; old: string | null; new: string | null }[];
    ip: string | null;
    device: string | null;
    at: string;
};

export type SecurityLevel =
    | 'informativo'
    | 'bajo'
    | 'medio'
    | 'alto'
    | 'critico';

export type SecurityEventDetail = {
    id: number;
    label: string;
    level: SecurityLevel;
    levelLabel: string;
    /** Qué elevó la gravedad por encima de la habitual. */
    reason: string | null;
    userId: number | null;
    user: string | null;
    email: string | null;
    ip: string | null;
    device: string | null;
    at: string;
    details: { label: string; value: string | null }[];
    /** null: no hace falta revisarlo. */
    review: 'pendiente' | 'revisado' | null;
    reviewNote: string | null;
    reviewedAt: string | null;
    reviewedBy: string | null;
    /** Incidente en el que se sigue. */
    incident: { id: number; code: string } | null;
};

export type IncidentStatus =
    | 'abierto'
    | 'investigacion'
    | 'tratamiento'
    | 'resuelto'
    | 'cerrado';

export type Incident = {
    id: number;
    code: string;
    title: string;
    type: string;
    typeLabel: string;
    level: SecurityLevel;
    levelLabel: string;
    status: IncidentStatus;
    statusLabel: string;
    detectedAt: string;
    assignee: string | null;
};

export type IncidentUpdate = {
    id: number;
    kind: 'observacion' | 'accion' | 'estado' | 'responsable' | 'datos';
    summary: string | null;
    body: string | null;
    user: string;
    at: string;
};

export type IncidentDetail = Incident & {
    description: string;
    assignedTo: number | null;
    resolvedAt: string | null;
    closedAt: string | null;
    createdBy: string | null;
    createdAt: string | null;
    updates: IncidentUpdate[];
    events: SecurityEventDetail[];
};

export type IncidentFormOptions = {
    types: Option[];
    levels: Option[];
    assignees: Option[];
};

export type CredentialStatus = 'activa' | 'por_vencer' | 'vencida' | 'revocada';

/** El secreto nunca viaja aquí: solo se muestra al crearla. */
export type Credential = {
    id: number;
    name: string;
    keyId: string;
    installation: string;
    client: string | null;
    status: CredentialStatus;
    statusLabel: string;
    lastUsedAt: string | null;
    reportedVersion: string | null;
    expiresAt: string;
    createdAt: string | null;
};

export type CredentialDetail = Credential & {
    installationId: number;
    abilities: string[];
    allowedIps: string[];
    lastUsedIp: string | null;
    requestsCount: number;
    replacement: { id: number; keyId: string } | null;
    revokedAt: string | null;
    revokedBy: string | null;
    revokeReason: string | null;
    createdBy: string | null;
};

export type CredentialFormOptions = {
    installations: Option[];
    abilities: Option[];
    defaultExpiry: string;
    maxExpiry: string;
};

export type IncidentFromEvent = {
    eventId: number;
    title: string;
    description: string;
    level: string;
    detectedAt: string;
};
