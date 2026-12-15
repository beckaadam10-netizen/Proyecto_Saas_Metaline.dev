import type { Option } from './common';

/**
 * Tipos del catálogo de productos SaaS (App\Support\ProductPresenter).
 */

export type ProductStatus =
    | 'borrador'
    | 'activo'
    | 'mantenimiento'
    | 'retirado';
export type ProductAvailability =
    | 'no_disponible'
    | 'proximamente'
    | 'disponible';

export type ProductOptions = {
    categories: Option[];
    statuses: Option<ProductStatus>[];
    availabilities: Option<ProductAvailability>[];
    architectures: Option[];
    environments: Option[];
    limitValueTypes: Option[];
};

export type ProductListItem = {
    id: number;
    code: string;
    name: string;
    slug: string;
    shortDescription: string | null;
    category: string | null;
    logoUrl: string | null;
    version: string | null;
    status: ProductStatus;
    statusLabel: string;
    availability: ProductAvailability;
    availabilityLabel: string;
    modulesCount: number;
};

export type ProductDetail = ProductListItem & {
    description: string | null;
    architecture: string;
    architectureLabel: string;
    accessUrl: string | null;
    technicalNotes: string | null;
    versionReleasedAt: string | null;
    createdBy: string | null;
    createdAt: string | null;
    updatedAt: string | null;
    /** Estados a los que puede pasar. */
    transitions: {
        value: ProductStatus;
        label: string;
        requiresReason: boolean;
    }[];
    /** Requisitos para pasar a Activo. */
    requirements: { key: string; label: string; met: boolean }[];
};

/** Valores del formulario de la ficha. */
export type ProductFormValues = {
    id: number;
    code: string;
    name: string;
    slug: string;
    short_description: string;
    description: string;
    category_id: number | null;
    availability: ProductAvailability;
    architecture: string;
    access_url: string;
    technical_notes: string;
    logoUrl: string | null;
    status: ProductStatus;
};

export type ProductFeature = {
    id: number;
    key: string;
    name: string;
    description: string | null;
    isActive: boolean;
};

export type ProductModule = ProductFeature & { features: ProductFeature[] };

export type ProductVersion = {
    id: number;
    number: string;
    releasedAt: string | null;
    isReleased: boolean;
    notes: string | null;
    isCurrent: boolean;
};

export type ProductDomain = {
    id: number;
    domain: string;
    environment: string;
    environmentLabel: string;
    notes: string | null;
    isPrimary: boolean;
};

export type ProductCategory = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    isActive: boolean;
    productsCount: number;
};

export type ProductFilters = {
    q: string | null;
    categoria: number | null;
    estado: ProductStatus | null;
    disponibilidad: ProductAvailability | null;
    orden: 'recientes' | 'nombre' | 'codigo';
};
