/**
 * Tipos compartidos por los módulos del panel.
 */

export type Option<T extends string = string> = { value: T; label: string };

/** Entrada del historial (App\Support\AuditLogPresenter). */
export type HistoryEntry = {
    id: number;
    event: string;
    description: string | null;
    user: string;
    changes: { field: string; old: string | null; new: string | null }[];
    createdAt: string;
    createdAgo: string;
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
