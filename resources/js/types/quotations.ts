/**
 * Tipos de las cotizaciones (App\Support\QuotationPresenter).
 */

export type QuotationStatus =
    | 'borrador'
    | 'enviada'
    | 'aprobada'
    | 'rechazada'
    | 'vencida'
    | 'reemplazada';

export type QuotationItem = {
    id: number;
    /** "COT-000001", o "COT-000001 rev. 2". */
    reference: string;
    revision: number;
    client: { id: number; name: string };
    projectName: string;
    currency: string;
    total: number;
    issuedOn: string | null;
    validUntil: string;
    daysLeft: number;
    status: QuotationStatus;
    statusLabel: string;
};

export type QuotationDetail = QuotationItem & {
    systemTypeLabel: string;
    description: string | null;
    subtotal: number;
    discount: number;
    taxRate: number;
    tax: number;
    terms: string | null;
    notes: string | null;
    project: {
        id: number;
        code: string;
        name: string;
        budget: number | null;
        currency: string;
    } | null;
    decidedOn: string | null;
    decisionNote: string | null;
    decidedBy: string | null;
    createdBy: string | null;
    createdAt: string | null;
    items: {
        id: number;
        module: string | null;
        description: string;
        quantity: number;
        unitPrice: number;
        amount: number;
    }[];
};

/** Renglón en edición: los números se guardan como se escriben. */
export type QuotationLine = {
    module: string;
    description: string;
    quantity: string;
    unit_price: string;
};

export type QuotationFormValues = {
    id: number;
    reference: string;
    client: string;
    project_name: string;
    system_type: string;
    description: string;
    currency: string;
    valid_until: string;
    discount: string;
    tax_rate: string;
    terms: string;
    notes: string;
    items: QuotationLine[];
};

export type QuotationFilters = {
    q: string | null;
    cliente: number | null;
    estado: QuotationStatus | null;
};
