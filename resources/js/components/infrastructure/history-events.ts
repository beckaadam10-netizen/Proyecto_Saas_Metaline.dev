import { Pencil, Plus, RefreshCw, Trash2 } from 'lucide-react';
import type { HistoryEvents } from '@/components/records/history-tab';

/** Historial de un proveedor (ProviderService). */
export const PROVIDER_EVENTS: HistoryEvents = {
    created: { label: 'Proveedor registrado', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    deleted: { label: 'Eliminado', icon: Trash2 },
};
