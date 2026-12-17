import {
    Archive,
    ArchiveRestore,
    Ban,
    Blocks,
    CalendarCheck,
    CircleCheck,
    CircleX,
    Files,
    KanbanSquare,
    Link2,
    ListChecks,
    Package,
    Pencil,
    Plus,
    ReceiptText,
    RefreshCw,
    Send,
    Server,
    Trash2,
} from 'lucide-react';
import type { HistoryEvents } from '@/components/records/history-tab';

/** Historial de un proyecto (ProjectService). */
export const PROJECT_EVENTS: HistoryEvents = {
    created: { label: 'Proyecto registrado', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    requirement: { label: 'Requerimientos', icon: ListChecks },
    stage: { label: 'Etapas', icon: KanbanSquare },
    task: { label: 'Tareas', icon: KanbanSquare },
    deliverable: { label: 'Entregables', icon: Package },
    deployment: { label: 'Instalaciones', icon: Server },
    milestone_added: { label: 'Cobro agregado al plan', icon: ReceiptText },
    milestone_updated: { label: 'Cobro modificado', icon: Pencil },
    milestone_removed: { label: 'Cobro quitado del plan', icon: Trash2 },
    milestone_charged: {
        label: 'Cuenta por cobrar generada',
        icon: ReceiptText,
    },
    milestone_linked: { label: 'Cuenta vinculada', icon: Link2 },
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

/** Historial de un contrato (MaintenanceService). */
export const CONTRACT_EVENTS: HistoryEvents = {
    created: { label: 'Contrato registrado', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    renewed: { label: 'Renovado', icon: CalendarCheck },
    cancelled: { label: 'Cancelado', icon: Ban },
};

/** Historial de un ticket (TicketService). */
export const TICKET_EVENTS: HistoryEvents = {
    created: { label: 'Ticket registrado', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
};
