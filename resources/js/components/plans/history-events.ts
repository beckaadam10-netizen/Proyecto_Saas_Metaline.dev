import {
    ArrowLeftRight,
    Banknote,
    Eye,
    EyeOff,
    Gauge,
    ListChecks,
    Pencil,
    Plus,
    RefreshCw,
    Trash2,
} from 'lucide-react';
import type { HistoryEvents } from '@/components/records/history-tab';

/** Operaciones del historial de un plan (servicios App\Services\Plan*). */
export const PLAN_EVENTS: HistoryEvents = {
    created: { label: 'Plan registrado', icon: Plus },
    updated: { label: 'Datos generales modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    published: { label: 'Plan publicado', icon: Eye },
    hidden: { label: 'Plan oculto', icon: EyeOff },
    moved: { label: 'Orden modificado', icon: ArrowLeftRight },
    price_changed: { label: 'Precio registrado', icon: Banknote },
    price_retired: { label: 'Precio retirado', icon: Banknote },
    features_updated: {
        label: 'Funcionalidades modificadas',
        icon: ListChecks,
    },
    limits_updated: { label: 'Límites modificados', icon: Gauge },
    deleted: { label: 'Plan eliminado', icon: Trash2 },
};
