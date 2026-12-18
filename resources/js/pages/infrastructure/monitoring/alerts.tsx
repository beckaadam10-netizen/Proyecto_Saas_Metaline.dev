import { Head, router } from '@inertiajs/react';
import { BellOff } from 'lucide-react';
import {
    AlertList,
    MonitoringNav,
} from '@/components/infrastructure/monitoring';
import { Pagination } from '@/components/pagination';
import { FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import {
    alerts as alertsRoute,
    index,
} from '@/routes/infrastructure/monitoring';
import type { MonitorAlert, Option, Paginated } from '@/types';

type Filters = { estado: 'abiertas' | 'resueltas'; tipo: string | null };

type Props = {
    alerts: Paginated<MonitorAlert>;
    filters: Filters;
    types: Option[];
    canManage: boolean;
};

export default function MonitoringAlerts({
    alerts,
    filters,
    types,
    canManage,
}: Props) {
    const apply = (changes: Partial<Filters>) => {
        const { estado, tipo } = { ...filters, ...changes };

        router.get(
            alertsRoute.url({ query: { estado, ...(tipo ? { tipo } : {}) } }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Alertas" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura"
                    title="Alertas"
                    description="Cada alerta se abre y se cierra sola según lo que está pasando. Las resueltas quedan como historial."
                />
                <MonitoringNav />

                <div className="flex flex-wrap items-center gap-3">
                    <div
                        className="flex gap-1"
                        role="group"
                        aria-label="Estado"
                    >
                        {(['abiertas', 'resueltas'] as const).map((estado) => (
                            <Button
                                key={estado}
                                size="sm"
                                variant={
                                    filters.estado === estado
                                        ? 'default'
                                        : 'outline'
                                }
                                aria-pressed={filters.estado === estado}
                                onClick={() => apply({ estado })}
                            >
                                {estado === 'abiertas'
                                    ? 'Abiertas'
                                    : 'Resueltas'}
                            </Button>
                        ))}
                    </div>
                    <div className="w-full sm:w-auto">
                        <FilterSelect
                            all="Todos los tipos"
                            items={types}
                            value={filters.tipo}
                            onChange={(tipo) => apply({ tipo })}
                        />
                    </div>
                </div>

                {alerts.data.length === 0 ? (
                    <TabEmptyState
                        icon={BellOff}
                        title={
                            filters.estado === 'abiertas'
                                ? 'No hay alertas abiertas'
                                : 'No hay alertas resueltas'
                        }
                        text="Avisan cuando un dominio no responde, algo está por vencer, falta o falla un respaldo, o hay una incidencia de servidor."
                    />
                ) : (
                    <AlertList items={alerts.data} canManage={canManage} />
                )}

                {alerts.last_page > 1 && <Pagination paginator={alerts} />}
            </div>
        </>
    );
}

MonitoringAlerts.layout = {
    breadcrumbs: [
        { title: 'Monitoreo', href: index() },
        { title: 'Alertas', href: alertsRoute() },
    ],
};
