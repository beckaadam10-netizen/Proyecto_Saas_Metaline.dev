import {
    MapPin,
    MessageSquareText,
    Pencil,
    Plus,
    RefreshCw,
    Trash2,
    UserRound,
} from 'lucide-react';
import type { HistoryEvents } from '@/components/records/history-tab';

/** Operaciones del historial de un cliente (App\Services\ClientService). */
export const CLIENT_EVENTS: HistoryEvents = {
    created: { label: 'Cliente registrado', icon: Plus },
    updated: { label: 'Datos generales modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    deleted: { label: 'Cliente eliminado', icon: Trash2 },
    contact_added: { label: 'Contacto agregado', icon: UserRound },
    contact_updated: { label: 'Contacto modificado', icon: UserRound },
    contact_primary: { label: 'Contacto principal cambiado', icon: UserRound },
    contact_removed: { label: 'Contacto eliminado', icon: UserRound },
    address_added: { label: 'Dirección agregada', icon: MapPin },
    address_updated: { label: 'Dirección modificada', icon: MapPin },
    address_primary: { label: 'Dirección principal cambiada', icon: MapPin },
    address_removed: { label: 'Dirección eliminada', icon: MapPin },
    note_added: { label: 'Observación agregada', icon: MessageSquareText },
    note_removed: { label: 'Observación eliminada', icon: MessageSquareText },
};
