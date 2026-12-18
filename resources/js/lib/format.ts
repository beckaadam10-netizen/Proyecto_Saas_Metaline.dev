/**
 * Formatos en español (Bolivia) para cifras y fechas del panel.
 */
export const LOCALE = 'es-BO';

/** La misma zona horaria que usa Laravel (APP_TIMEZONE). */
export const TIME_ZONE = 'America/La_Paz';

export function formatNumber(value: number): string {
    return new Intl.NumberFormat(LOCALE).format(value);
}

export function formatCurrency(value: number, currency: string): string {
    return new Intl.NumberFormat(LOCALE, {
        style: 'currency',
        currency,
        maximumFractionDigits: value % 1 === 0 ? 0 : 2,
    })
        .format(value)
        .replace(/[  ]/g, ' ');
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

/**
 * Node y el navegador usan espacios distintos (U+202F, U+00A0) al escribir la
 * hora; se unifican para que el HTML del servidor coincida con el de React.
 */
function formatWith(
    options: Intl.DateTimeFormatOptions,
    date: Date,
    timeZone: string = TIME_ZONE,
): string {
    return new Intl.DateTimeFormat(LOCALE, { ...options, timeZone })
        .format(date)
        .replace(/[\u202f\u00a0]/g, ' ');
}

/** Tamaño de un archivo: 340 KB, 1,2 MB. */
export function formatBytes(bytes: number): string {
    const [value, unit] =
        bytes < 1024 * 1024
            ? [Math.max(1, Math.round(bytes / 1024)), 'KB']
            : [bytes / 1024 / 1024, 'MB'];

    return `${new Intl.NumberFormat(LOCALE, { maximumFractionDigits: 1 }).format(value)} ${unit}`;
}

export function formatDateTime(iso: string): string {
    return formatWith(
        { dateStyle: 'medium', timeStyle: 'short' },
        new Date(iso),
    );
}

/**
 * Una fecha sin hora ("2026-12-15") es un día del calendario: `new Date()` la
 * lee en UTC, así que se escribe en UTC para no mostrar el día anterior.
 */
export function formatDate(iso: string): string {
    const isDateOnly = /^\d{4}-\d{2}-\d{2}$/.test(iso);

    return formatWith(
        { dateStyle: 'medium' },
        new Date(iso),
        isDateOnly ? 'UTC' : TIME_ZONE,
    );
}

/** Fecha de hoy en Bolivia como YYYY-MM-DD, para campos de tipo fecha. */
export function todayIsoDate(): string {
    return new Intl.DateTimeFormat('en-CA', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        timeZone: TIME_ZONE,
    }).format(new Date());
}

/** Tamaño guardado en MB: "850 MB", "1,5 GB". */
export function formatMegabytes(megabytes: number): string {
    const inGb = Math.abs(megabytes) >= 1024;
    const value = new Intl.NumberFormat(LOCALE, {
        maximumFractionDigits: 2,
    }).format(inGb ? megabytes / 1024 : megabytes);

    return `${value} ${inGb ? 'GB' : 'MB'}`;
}

/** Ahora, en el formato de un input datetime-local. */
export function nowLocal(): string {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());

    return now.toISOString().slice(0, 16);
}
