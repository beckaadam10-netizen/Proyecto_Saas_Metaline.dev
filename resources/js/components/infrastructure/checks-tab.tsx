import { Form } from '@inertiajs/react';
import { Activity, Pause, Play, RefreshCw } from 'lucide-react';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import { check, toggle } from '@/routes/infrastructure/monitoring/domains';
import type { DomainMonitoring } from '@/types';
import { CheckState } from './monitoring';

/** Últimas revisiones automáticas de un dominio. */
export function ChecksTab({
    domainId,
    monitoring,
    canUpdate,
}: {
    domainId: number;
    monitoring: DomainMonitoring;
    canUpdate: boolean;
}) {
    const actions = canUpdate && (
        <div className="flex flex-wrap justify-end gap-2">
            {monitoring.active && (
                <Form
                    {...check.form(domainId)}
                    options={{ preserveScroll: true }}
                >
                    <Button type="submit" size="sm">
                        <RefreshCw />
                        Revisar ahora
                    </Button>
                </Form>
            )}
            <Form {...toggle.form(domainId)} options={{ preserveScroll: true }}>
                <Button type="submit" size="sm" variant="outline">
                    {monitoring.enabled ? <Pause /> : <Play />}
                    {monitoring.enabled ? 'Dejar de vigilar' : 'Vigilar'}
                </Button>
            </Form>
        </div>
    );

    if (monitoring.checks.length === 0) {
        return (
            <TabEmptyState
                icon={Activity}
                title="Sin revisiones"
                text={
                    monitoring.active
                        ? 'El panel visita el dominio cada 15 minutos. Aquí verás si responde.'
                        : 'Solo se revisan los dominios activos que estén vigilados.'
                }
                action={actions}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">
                    Respondió en {monitoring.reachable} de {monitoring.total}{' '}
                    revisiones de los últimos 30 días.
                </p>
                {actions}
            </div>
            <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                {monitoring.checks.map((item) => (
                    <li
                        key={item.id}
                        className="flex flex-wrap items-start justify-between gap-3 px-5 py-3 text-sm"
                    >
                        <CheckState check={item} />
                        <time
                            dateTime={item.checkedAt}
                            className="text-xs text-muted-foreground"
                        >
                            {formatDateTime(item.checkedAt)}
                        </time>
                    </li>
                ))}
            </ol>
        </div>
    );
}
