/**
 * Formatos en español (Bolivia) para cifras y fechas del panel.
 */
export const LOCALE = 'es-BO';

export function formatNumber(value: number): string {
    return new Intl.NumberFormat(LOCALE).format(value);
}

export function formatCurrency(value: number, currency: string): string {
    return new Intl.NumberFormat(LOCALE, {
        style: 'currency',
        currency,
        maximumFractionDigits: value % 1 === 0 ? 0 : 2,
    }).format(value);
}

/** Moneda compacta para ejes: $1.2 k, $3.4 M. */
export function formatCurrencyCompact(value: number, currency: string): string {
    return new Intl.NumberFormat(LOCALE, {
        style: 'currency',
        currency,
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(value);
}

export function formatDateTime(iso: string): string {
    return new Intl.DateTimeFormat(LOCALE, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(iso));
}

export function formatDate(iso: string): string {
    return new Intl.DateTimeFormat(LOCALE, { dateStyle: 'medium' }).format(
        new Date(iso),
    );
}
