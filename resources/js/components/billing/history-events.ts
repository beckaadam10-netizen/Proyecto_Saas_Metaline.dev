import {
    Ban,
    CircleCheck,
    CircleX,
    Pencil,
    Plus,
    Undo2,
    Wallet,
} from 'lucide-react';
import type { HistoryEvents } from '@/components/records/history-tab';

/** Historial de una cuenta por cobrar (ObligationService). */
export const OBLIGATION_EVENTS: HistoryEvents = {
    created: { label: 'Cuenta registrada', icon: Plus },
    updated: { label: 'Datos corregidos', icon: Pencil },
    cancelled: { label: 'Cuenta cancelada', icon: Ban },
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
};
