/**
 * Tipos de pagos y facturación (App\Support\BillingPresenter).
 */

export type ObligationStatus =
    | 'pendiente'
    | 'parcial'
    | 'vencida'
    | 'pagada'
    | 'cancelada';

export type PaymentStatus =
    | 'pendiente'
    | 'confirmado'
    | 'rechazado'
    | 'anulado'
    | 'reembolsado_parcial'
    | 'reembolsado';

/** Cuenta por cobrar. Lo pagado solo cuenta pagos confirmados. */
export type ObligationItem = {
    id: number;
    code: string;
    client: { id: number; name: string };
    serviceType: string;
    serviceTypeLabel: string;
    concept: string;
    currency: string;
    amount: number;
    paid: number;
    balance: number;
    issuedOn: string;
    dueOn: string;
    daysLeft: number;
    status: ObligationStatus;
    statusLabel: string;
};

export type ObligationDetail = ObligationItem & {
    description: string | null;
    createdBy: string | null;
    createdAt: string | null;
    /** Suscripción, proyecto o contrato al que pertenece el cobro. */
    origin: {
        kind: 'suscripcion' | 'proyecto' | 'mantenimiento';
        id: number;
        code: string;
    } | null;
    /** Lo generó el sistema: su importe no se cambia desde aquí. */
    fixedAmount: boolean;
};

export type PaymentItem = {
    id: number;
    code: string;
    client: { id: number; name: string };
    method: string;
    reference: string | null;
    concept: string;
    currency: string;
    amount: number;
    paidOn: string;
    status: PaymentStatus;
    statusLabel: string;
};

export type ObligationPayment = PaymentItem & {
    applied: number;
    refunded: number;
    /** Baja el saldo de la cuenta. */
    counts: boolean;
};

export type PaymentAttachment = {
    id: number;
    name: string;
    size: number;
    uploadedBy: string | null;
    createdAt: string | null;
};

export type DocumentType = 'proforma' | 'recibo' | 'factura';

export type DocumentStatus =
    | 'emitida'
    | 'parcial'
    | 'pagada'
    | 'vencida'
    | 'anulada';

export type BillingDocumentItem = {
    id: number;
    code: string;
    type: DocumentType;
    typeLabel: string;
    client: { id: number; name: string };
    concept: string;
    /** Serie y número de una factura registrada. */
    fiscalNumber: string | null;
    currency: string;
    total: number;
    issuedOn: string;
    dueOn: string | null;
    status: DocumentStatus;
    statusLabel: string;
    hasFile: boolean;
};

export type BillingDocumentDetail = BillingDocumentItem & {
    subtotal: number;
    discount: number;
    tax: number;
    notes: string | null;
    /** Copia de los datos del cliente al emitirlo. */
    recipient: { legal_name: string | null; tax_id: string | null };
    obligation: { id: number; code: string } | null;
    payment: { id: number; code: string } | null;
    createdBy: string | null;
    createdAt: string | null;
};

export type BillingIssuer = {
    name: string;
    legal_name: string;
    tax_id: string;
    address: string;
    city: string;
    phone: string;
    email: string;
};

export type DocumentFilters = {
    q: string | null;
    cliente: number | null;
    tipo: DocumentType | null;
    estado: 'vigentes' | 'anulados' | null;
};

/** Situación financiera de un cliente. */
export type ClientAccount = {
    totals: {
        currency: string;
        pending: number;
        overdue: number;
        credit: number;
    }[];
    obligations: ObligationItem[];
    documents: BillingDocumentItem[];
    payments: (PaymentItem & { credit: number })[];
};

export type PaymentDetail = PaymentItem & {
    attachments: PaymentAttachment[];
    serviceTypeLabel: string;
    description: string | null;
    notes: string | null;
    registeredBy: string | null;
    registeredAt: string | null;
    confirmedBy: string | null;
    confirmedAt: string | null;
    /** Saldo a favor: lo no aplicado ni reembolsado. */
    credit: number;
    refunded: number;
    allocations: {
        id: number;
        obligationId: number;
        code: string;
        concept: string;
        amount: number;
        net: number;
    }[];
    refunds: {
        id: number;
        amount: number;
        refundedOn: string;
        method: string;
        reference: string | null;
        reason: string;
        source: string;
        createdBy: string | null;
    }[];
};

export type PaymentFormValues = {
    id: number;
    code: string;
    payment_method_id: string;
    service_type: string;
    concept: string;
    description: string;
    currency: string;
    amount: string;
    paid_on: string;
    reference: string;
    notes: string;
    /** Importe por id de cuenta. */
    allocations: Record<number, string>;
};

export type FinancialMovement = {
    id: number;
    typeLabel: string;
    amount: number;
    currency: string;
    occurredOn: string;
    createdAt: string | null;
};

export type PaymentMethod = {
    id: number;
    name: string;
    type: string;
    typeLabel: string;
    requiresReference: boolean;
    bankName: string | null;
    accountAlias: string | null;
    accountLast4: string | null;
    notes: string | null;
    isActive: boolean;
};

export type PaymentMethodOption = {
    value: string;
    label: string;
    requiresReference: boolean;
};

export type ObligationFilters = {
    q: string | null;
    cliente: number | null;
    estado: ObligationStatus | null;
    tipo: string | null;
};

export type PaymentFilters = {
    q: string | null;
    cliente: number | null;
    estado: PaymentStatus | null;
    metodo: number | null;
    desde: string | null;
    hasta: string | null;
};
