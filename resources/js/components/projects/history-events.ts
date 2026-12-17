import {
    Archive,
    ArchiveRestore,
    Pencil,
    Plus,
    RefreshCw,
    Trash2,
} from 'lucide-react';
import type { HistoryEvents } from '@/components/records/history-tab';

/** Historial de un proyecto (ProjectService). */
export const PROJECT_EVENTS: HistoryEvents = {
    created: { label: 'Proyecto registrado', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    archived: { label: 'Archivado', icon: Archive },
    unarchived: { label: 'Desarchivado', icon: ArchiveRestore },
    deleted: { label: 'Eliminado', icon: Trash2 },
};
