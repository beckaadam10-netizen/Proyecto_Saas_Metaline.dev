import {
    Archive,
    ArchiveRestore,
    Blocks,
    CircleCheck,
    CircleX,
    Files,
    Pencil,
    Plus,
    RefreshCw,
    Send,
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

/** Historial de una cotización (QuotationService). */
export const QUOTATION_EVENTS: HistoryEvents = {
    created: { label: 'Borrador creado', icon: Plus },
    updated: { label: 'Borrador modificado', icon: Pencil },
    sent: { label: 'Enviada', icon: Send },
    approved: { label: 'Aprobada por el cliente', icon: CircleCheck },
    rejected: { label: 'Rechazada por el cliente', icon: CircleX },
    replaced: { label: 'Reemplazada', icon: Files },
    converted: { label: 'Convertida en proyecto', icon: Blocks },
    deleted: { label: 'Descartada', icon: Trash2 },
};
