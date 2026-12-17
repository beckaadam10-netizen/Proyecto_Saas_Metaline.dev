/**
 * Panel financiero y reportes (App\Services\Reports).
 */
import type { Option } from './common';

export type ReportGrouping = 'dia' | 'mes' | 'anio';

/** Mismos nombres que la query string. */
export type ReportFilterValues = {
    desde: string;
    hasta: string;
    moneda: string;
    cliente: number | null;
    tipo: string | null;
    producto: number | null;
    agrupar: ReportGrouping;
};

export type ReportFilterOptions = {
    clients: Option[];
    products: Option[];
    currencies: Option[];
    serviceTypes: Option[];
    groupings: Option[];
};

export type ReportFilterKey =
    | 'periodo'
    | 'agrupar'
    | 'cliente'
    | 'tipo'
    | 'producto';

export type ShareRow = {
    key: string;
    label: string;
    value: number;
    href?: string | null;
};

export type FinancialSummary = {
    kpis: {
        monthIncome: number;
        yearIncome: number;
        collected: number;
        pending: number;
        overdue: number;
        payments: number;
        toConfirm: number;
        invoices: number;
        unpaidInvoices: number;
    };
    grouping: ReportGrouping;
    trend: {
        key: string;
        label: string;
        collected: number;
        pending: number;
    }[];
    byService: ShareRow[];
    byProduct: ShareRow[];
    byProject: ShareRow[];
    /** Ingresos que todavía no se aplicaron a ninguna cuenta. */
    unassigned: number;
    upcoming: {
        id: number;
        code: string;
        concept: string;
        client: string;
        dueOn: string;
        balance: number;
        href: string;
    }[];
};

export type ReportColumn = {
    key: string;
    label: string;
    type: 'text' | 'money' | 'date' | 'number';
};

export type ReportTable = {
    key: string;
    title: string;
    columns: ReportColumn[];
    rows: (Record<string, string | number | null> & { href?: string })[];
    totals: Record<string, number> | null;
    notes: string[];
    truncated: boolean;
};

export type ReportDefinition = {
    key: string;
    title: string;
    description: string;
    filters: ReportFilterKey[];
};
