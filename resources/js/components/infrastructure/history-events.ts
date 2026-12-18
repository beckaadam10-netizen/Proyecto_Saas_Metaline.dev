import {
    ArchiveRestore,
    Ban,
    CalendarCheck,
    CircleCheck,
    HardDrive,
    ListTree,
    OctagonAlert,
    Pencil,
    Plus,
    Receipt,
    RefreshCw,
    Rocket,
    Settings2,
    ShieldCheck,
    Trash2,
} from 'lucide-react';
import type { HistoryEvents } from '@/components/records/history-tab';

/** Historial de un proveedor (ProviderService). */
export const PROVIDER_EVENTS: HistoryEvents = {
    created: { label: 'Proveedor registrado', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    deleted: { label: 'Eliminado', icon: Trash2 },
};

/** Historial de un servidor (ServerService). */
export const SERVER_EVENTS: HistoryEvents = {
    created: { label: 'Servidor registrado', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    incident_opened: { label: 'Incidencia registrada', icon: OctagonAlert },
    incident_resolved: { label: 'Incidencia resuelta', icon: CircleCheck },
    deleted: { label: 'Eliminado', icon: Trash2 },
};

/** Historial de una instalación (InstallationService). */
export const INSTALLATION_EVENTS: HistoryEvents = {
    created: { label: 'Instalación registrada', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    deployed: { label: 'Despliegue', icon: Rocket },
    deleted: { label: 'Eliminada', icon: Trash2 },
};

/** Historial de un dominio (DomainService). */
export const DOMAIN_EVENTS: HistoryEvents = {
    created: { label: 'Dominio registrado', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    renewed: { label: 'Renovado', icon: CalendarCheck },
    dns: { label: 'DNS anotado', icon: ListTree },
    certificate: { label: 'Certificado actualizado', icon: ShieldCheck },
    deleted: { label: 'Eliminado', icon: Trash2 },
};

/** Historial de una base de datos (DatabaseService). */
export const DATABASE_EVENTS: HistoryEvents = {
    created: { label: 'Base de datos registrada', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    size: { label: 'Tamaño', icon: HardDrive },
    configured: { label: 'Cambio de configuración', icon: Settings2 },
    deleted: { label: 'Eliminada', icon: Trash2 },
};

/** Historial de un respaldo (BackupService). */
export const BACKUP_EVENTS: HistoryEvents = {
    created: { label: 'Respaldo registrado', icon: Plus },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    restore_authorized: {
        label: 'Restauración autorizada',
        icon: ArchiveRestore,
    },
    restore_succeeded: { label: 'Restauración correcta', icon: CircleCheck },
    restore_failed: { label: 'Restauración fallida', icon: OctagonAlert },
    deleted: { label: 'Eliminado', icon: Trash2 },
};

/** Historial de un costo (CostService). */
export const COST_EVENTS: HistoryEvents = {
    created: { label: 'Costo registrado', icon: Plus },
    updated: { label: 'Datos modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    paid: { label: 'Pago registrado', icon: Receipt },
    payment_voided: { label: 'Pago anulado', icon: Ban },
    deleted: { label: 'Eliminado', icon: Trash2 },
};
