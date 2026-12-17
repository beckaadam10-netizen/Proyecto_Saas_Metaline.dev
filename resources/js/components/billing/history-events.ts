import {
    Ban,
    FilePlus,
    CircleCheck,
    CircleX,
    Link2,
    Paperclip,
    Pencil,
    Plus,
    Trash2,
    Undo2,
    Unlink,
    Wallet,
} from 'lucide-react';
import type { HistoryEvents } from '@/components/records/history-tab';

/** Historial de una cuenta por cobrar (ObligationService). */
export const OBLIGATION_EVENTS: HistoryEvents = {
    created: { label: 'Cuenta registrada', icon: Plus },
    updated: { label: 'Datos corregidos', icon: Pencil },
    cancelled: { label: 'Cuenta cancelada', icon: Ban },
    linked: { label: 'Vinculada a un proyecto', icon: Link2 },
    unlinked: { label: 'Desvinculada de un proyecto', icon: Unlink },
};

/** Historial de un pago (PaymentService). */
export const PAYMENT_EVENTS: HistoryEvents = {
    created: { label: 'Pago registrado', icon: Plus },
    updated: { label: 'Pago corregido', icon: Pencil },
    confirmed: { label: 'Pago confirmado', icon: CircleCheck },
    rejected: { label: 'Pago rechazado', icon: CircleX },
    voided: { label: 'Pago anulado', icon: Ban },
    refunded: { label: 'Reembolso', icon: Undo2 },
    credit_applied: { label: 'Saldo a favor aplicado', icon: Wallet },
    attachment_added: { label: 'Comprobante adjuntado', icon: Paperclip },
    attachment_removed: { label: 'Comprobante quitado', icon: Trash2 },
};

/** Historial de un documento (DocumentService). */
export const DOCUMENT_EVENTS: HistoryEvents = {
    created: { label: 'Documento creado', icon: FilePlus },
    attachment_added: { label: 'Archivo adjuntado', icon: Paperclip },
    voided: { label: 'Documento anulado', icon: Ban },
};
