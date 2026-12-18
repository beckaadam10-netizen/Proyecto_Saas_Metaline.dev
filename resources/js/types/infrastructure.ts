/**
 * Módulo de infraestructura (App\Support\InfrastructurePresenter).
 */
import type { Option } from './common';

export type ProviderStatus = 'activo' | 'inactivo';

export type InfrastructureProvider = {
    id: number;
    code: string;
    name: string;
    type: string;
    typeLabel: string;
    website: string | null;
    currency: string;
    status: ProviderStatus;
    statusLabel: string;
    integrationLabel: string;
};

export type InfrastructureProviderDetail = InfrastructureProvider & {
    contactName: string | null;
    contactEmail: string | null;
    contactPhone: string | null;
    accountReference: string | null;
    services: string | null;
    notes: string | null;
    createdBy: string | null;
    createdAt: string | null;
};

export type ProviderOptions = {
    types: Option[];
    statuses: Option<ProviderStatus>[];
    currencies: Option[];
};

export type ServerStatus =
    | 'activo'
    | 'mantenimiento'
    | 'suspendido'
    | 'inactivo'
    | 'retirado';

export type Server = {
    id: number;
    code: string;
    name: string;
    provider: { id: number; name: string } | null;
    type: string;
    typeLabel: string;
    mode: 'compartido' | 'exclusivo';
    modeLabel: string;
    client: { id: number; name: string } | null;
    publicIp: string | null;
    region: string | null;
    cpuCores: number | null;
    ramGb: number | null;
    storageGb: number | null;
    storageTypeLabel: string | null;
    renewsOn: string | null;
    renewsSoon: boolean;
    status: ServerStatus;
    statusLabel: string;
    openIncidents: number;
    /** null si el usuario no ve costos o no se registró. */
    monthlyCost: number | null;
    currency: string | null;
};

export type ServerIncident = {
    id: number;
    title: string;
    description: string | null;
    severity: 'baja' | 'media' | 'alta' | 'critica';
    severityLabel: string;
    occurredAt: string;
    isOpen: boolean;
    resolvedAt: string | null;
    resolution: string | null;
    createdBy: string | null;
    resolvedBy: string | null;
};

export type ServerDetail = Server & {
    providerId: number | null;
    clientId: number | null;
    operatingSystem: string | null;
    location: string | null;
    storageType: string | null;
    contractedOn: string | null;
    secretReference: string | null;
    notes: string | null;
    createdBy: string | null;
    createdAt: string | null;
    incidents: ServerIncident[];
};

export type ServerOptions = {
    statuses: Option<ServerStatus>[];
    modes: Option[];
    types: Option[];
    storageTypes: Option[];
    severities: Option[];
};

export type ServerFormOptions = ServerOptions & {
    providers: Option[];
    clients: Option[];
    currencies: Option[];
};
