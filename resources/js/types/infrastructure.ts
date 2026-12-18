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
