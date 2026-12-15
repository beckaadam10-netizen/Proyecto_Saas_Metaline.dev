import {
    CalendarCheck,
    CalendarClock,
    Gauge,
    Pencil,
    Plus,
    Power,
    RefreshCw,
    Undo2,
} from 'lucide-react';
import type { HistoryEvents } from '@/components/records/history-tab';

/** Operaciones del historial (servicios App\Services\Subscriptions\*). */
export const SUBSCRIPTION_EVENTS: HistoryEvents = {
    created: { label: 'Contratación', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    activated: { label: 'Primer período registrado', icon: Power },
    renewed: { label: 'Período renovado', icon: CalendarCheck },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    terms_changed: { label: 'Condiciones modificadas', icon: RefreshCw },
    change_scheduled: { label: 'Cambio programado', icon: CalendarClock },
    change_discarded: { label: 'Cambio programado anulado', icon: Undo2 },
    limit_reduced: { label: 'Reducción de límite aplicada', icon: Gauge },
};
