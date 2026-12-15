/**
 * Tipos de los planes comerciales (App\Support\PlanPresenter).
 */

export type PlanStatus = 'borrador' | 'activo' | 'inactivo';
export type PlanFeatureMode = 'incluida' | 'opcional';

export type PlanListItem = {
    id: number;
    code: string;
    name: string;
    product: { id: number; name: string };
    currency: string;
    status: PlanStatus;
    statusLabel: string;
    isPublic: boolean;
    /** Activo, publicado y con su producto activo y disponible. */
    isOffered: boolean;
    monthlyPrice: number | null;
    annualPrice: number | null;
    /** Ahorro en % del pago anual frente a doce meses. */
    annualSaving: number | null;
};

export type PlanDetail = PlanListItem & {
    description: string | null;
    currencyLabel: string;
    offerNote: string | null;
    missingLimits: number;
    createdBy: string | null;
    createdAt: string | null;
    updatedAt: string | null;
    requirements: { key: string; label: string; met: boolean }[];
};

export type PlanFormValues = {
    id: number;
    code: string;
    name: string;
    description: string;
    currency: string;
    product: { id: number; name: string };
    canChangeCurrency: boolean;
    hasPrices: boolean;
};

export type PlanPrice = {
    id: number;
    period: string;
    periodLabel: string;
    amount: number;
    currency: string;
    validFrom: string;
    validUntil: string | null;
    reason: string | null;
    author: string | null;
};

/** Módulos y funcionalidades del producto al que pertenece el plan. */
export type PlanCatalogModule = {
    id: number;
    name: string;
    isActive: boolean;
    features: {
        id: number;
        name: string;
        description: string | null;
        isActive: boolean;
    }[];
};

export type PlanFeatureSetting = {
    mode: PlanFeatureMode;
    values: { name: string; value: string }[];
};

/** Por id de funcionalidad; si falta, el plan no la ofrece. */
export type PlanFeatureMap = Record<number, PlanFeatureSetting>;

export type ProductLimit = {
    id: number;
    key: string;
    name: string;
    description: string | null;
    valueType: 'entero' | 'decimal';
    valueTypeLabel: string;
    unit: string;
    allowsUnlimited: boolean;
};

/** Por id de límite; si falta, está sin definir. */
export type PlanLimitMap = Record<
    number,
    { isUnlimited: boolean; value: number | null }
>;

export type PlanFilters = {
    q: string | null;
    producto: number | null;
    estado: PlanStatus | null;
    publicacion: 'publicado' | 'oculto' | null;
};

export type PlanComparison = {
    product: { id: number; name: string };
    catalog: PlanCatalogModule[];
    limits: ProductLimit[];
    plans: (PlanListItem & {
        features: PlanFeatureMap;
        limits: PlanLimitMap;
    })[];
};
