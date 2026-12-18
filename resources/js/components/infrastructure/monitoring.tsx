import { Link } from '@inertiajs/react';
import { BellRing, CircleCheck, CircleHelp, OctagonAlert } from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { FormField } from '@/components/records/form-field';
import { SectionNav } from '@/components/records/section-nav';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime, formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { acknowledge, alerts, index } from '@/routes/infrastructure/monitoring';
import type { DomainCheck, MonitorAlert } from '@/types';
import { SeverityLabel } from './server-badges';

/** Secciones de Monitoreo. */
export function MonitoringNav() {
    return (
        <SectionNav
            label="Monitoreo"
            sections={[
                { label: 'Estado actual', href: index(), exact: true },
                { label: 'Alertas', href: alerts() },
            ]}
        />
    );
}

/** "Responde", "No responde" o por qué no se sabe. */
export function CheckState({ check }: { check: DomainCheck | null }) {
    const [Icon, label, tone] = !check
        ? [CircleHelp, 'Sin revisar', 'text-muted-foreground']
        : check.reachable === null
          ? [CircleHelp, 'No se pudo revisar', 'text-muted-foreground']
          : check.reachable
            ? [CircleCheck, 'Responde', 'text-success']
            : [OctagonAlert, 'No responde', 'text-destructive-foreground'];

    return (
        <div>
            <span
                className={cn(
                    'inline-flex items-center gap-1.5 font-medium',
                    tone,
                )}
            >
                <Icon className="size-4" />
                {label}
            </span>
            {check && (
                <span className="block text-xs text-muted-foreground">
                    {[
                        check.problem,
                        check.httpStatus && `código ${check.httpStatus}`,
                        check.responseMs !== null &&
                            `${formatNumber(check.responseMs)} ms`,
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                </span>
            )}
        </div>
    );
}

/** Lista de alertas, con la opción de anotar que alguien las atiende. */
export function AlertList({
    items,
    canManage,
}: {
    items: MonitorAlert[];
    canManage: boolean;
}) {
    return (
        <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {items.map((item) => (
                <li
                    key={item.id}
                    className="flex flex-wrap items-start justify-between gap-3 px-5 py-4 text-sm"
                >
                    <div className="min-w-0 flex-1">
                        <p className="flex flex-wrap items-center gap-x-2">
                            {item.href ? (
                                <Link
                                    href={item.href}
                                    className="font-medium hover:underline"
                                >
                                    {item.title}
                                </Link>
                            ) : (
                                <span className="font-medium">
                                    {item.title}
                                </span>
                            )}
                            <SeverityLabel
                                severity={item.severity}
                                label={item.severityLabel}
                            />
                        </p>
                        {item.detail && (
                            <p className="mt-0.5 text-muted-foreground">
                                {item.detail}
                            </p>
                        )}
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {[
                                item.typeLabel,
                                `desde el ${formatDateTime(item.openedAt)}`,
                                item.resolvedAt &&
                                    `resuelta el ${formatDateTime(item.resolvedAt)}`,
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                        {item.acknowledgedAt && (
                            <p className="mt-1.5 text-xs">
                                La atiende {item.acknowledgedBy ?? 'el equipo'}:{' '}
                                {item.acknowledgement}
                            </p>
                        )}
                    </div>
                    {canManage && !item.resolvedAt && !item.acknowledgedAt && (
                        <ConfirmAction
                            trigger={
                                <Button variant="outline" size="sm">
                                    <BellRing />
                                    Atender
                                </Button>
                            }
                            title="Atender alerta"
                            description="Avisa al equipo que te ocupas. La alerta se cierra sola cuando el problema desaparece."
                            confirmLabel="Guardar"
                            form={acknowledge.form(item.id)}
                        >
                            {(errors) => (
                                <FormField
                                    id="note"
                                    label="Qué vas a hacer"
                                    required
                                    error={errors.note}
                                >
                                    <Textarea
                                        id="note"
                                        name="note"
                                        rows={2}
                                        maxLength={230}
                                        required
                                    />
                                </FormField>
                            )}
                        </ConfirmAction>
                    )}
                </li>
            ))}
        </ul>
    );
}
