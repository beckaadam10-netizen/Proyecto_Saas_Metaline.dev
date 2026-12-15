/**
 * Tipos del módulo de clientes (App\Support\ClientPresenter).
 */

export type ClientType = 'empresa' | 'persona';
export type ClientStatus = 'prospecto' | 'activo' | 'suspendido' | 'inactivo';

export type Option<T extends string = string> = { value: T; label: string };

export type ClientOptions = {
    types: Option<ClientType>[];
    statuses: Option<ClientStatus>[];
    sources: Option[];
    addressTypes: Option[];
    countries: Option[];
    /** Departamentos de Bolivia. */
    departments: string[];
};

export type ClientListItem = {
    id: number;
    code: string;
    type: ClientType;
    typeLabel: string;
    tradeName: string;
    legalName: string | null;
    taxId: string | null;
    status: ClientStatus;
    statusLabel: string;
    contact: {
        name: string;
        email: string | null;
        phone: string | null;
    } | null;
    location: string | null;
    registeredAt: string;
};

export type ClientDetail = ClientListItem & {
    taxCountry: string;
    taxCountryName: string | null;
    website: string | null;
    source: string | null;
    sourceLabel: string | null;
    createdBy: string | null;
    createdAt: string | null;
    updatedAt: string | null;
};

/** Valores del formulario de datos generales. */
export type ClientFormValues = {
    id?: number;
    code?: string;
    type: ClientType;
    trade_name: string;
    legal_name: string;
    tax_country: string;
    tax_id: string;
    website: string;
    source: string;
    registered_at: string;
};

export type ClientContact = {
    id: number;
    fullName: string;
    position: string | null;
    email: string | null;
    phone: string | null;
    whatsapp: string | null;
    isPrimary: boolean;
};

export type ClientAddress = {
    id: number;
    type: string;
    typeLabel: string;
    countryCode: string;
    countryName: string | null;
    department: string | null;
    city: string | null;
    line: string;
    reference: string | null;
    isPrimary: boolean;
};

export type ClientNote = {
    id: number;
    body: string;
    author: string;
    createdAt: string;
    createdAgo: string;
    canDelete: boolean;
};

export type ClientHistoryEntry = {
    id: number;
    event: string;
    description: string | null;
    user: string;
    changes: { field: string; old: string | null; new: string | null }[];
    createdAt: string;
    createdAgo: string;
};

export type ClientFilters = {
    q: string | null;
    tipo: ClientType | null;
    estado: ClientStatus | null;
    orden: 'recientes' | 'nombre' | 'codigo';
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
};
