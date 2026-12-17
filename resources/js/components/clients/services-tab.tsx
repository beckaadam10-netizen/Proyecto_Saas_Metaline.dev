import { Link } from '@inertiajs/react';
import { Blocks, Plus, Repeat } from 'lucide-react';
import {
    DeliveryCell,
    ProjectBadge,
} from '@/components/projects/project-badges';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import {
    ExpiryCell,
    SubscriptionBadge,
} from '@/components/subscriptions/subscription-badge';
import { Button } from '@/components/ui/button';
import { formatCurrency } from '@/lib/format';
import {
    create as createProject,
    show as showProject,
} from '@/routes/projects';
import { create, show } from '@/routes/subscriptions';
import type { ProjectItem, SubscriptionListItem } from '@/types';

/** Servicios contratados: suscripciones SaaS y sistemas a la medida. */
export function ServicesTab({
    clientId,
    subscriptions,
    projects,
    canSubscribe,
    canCreateProject,
}: {
    clientId: number;
    subscriptions: SubscriptionListItem[];
    projects: ProjectItem[];
    canSubscribe: boolean;
    canCreateProject: boolean;
}) {
    const projectButton = canCreateProject && (
        <Button size="sm" asChild>
            <Link href={createProject({ query: { cliente: clientId } })}>
                <Plus />
                Nuevo proyecto
            </Link>
        </Button>
    );
    const addButton = canSubscribe && (
        <Button size="sm" asChild>
            <Link href={create({ query: { cliente: clientId } })}>
                <Plus />
                Nueva suscripción
            </Link>
        </Button>
    );

    return (
        <div className="space-y-6">
            {subscriptions.length === 0 ? (
                <TabEmptyState
                    icon={Repeat}
                    title="Sin suscripciones"
                    text="Este cliente todavía no contrató ningún producto SaaS."
                    action={addButton}
                />
            ) : (
                <section className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-sm font-semibold">Suscripciones</h2>
                        {addButton}
                    </div>
                    <ul className="divide-y divide-border rounded-xl border border-border bg-card">
                        {subscriptions.map((item) => (
                            <li
                                key={item.id}
                                className="grid gap-2 p-5 text-sm sm:grid-cols-[1fr_auto_auto] sm:items-center sm:gap-6"
                            >
                                <div className="min-w-0">
                                    <Link
                                        href={show(item.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {item.product.name} · {item.plan.name}
                                    </Link>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        <span className="font-mono">
                                            {item.code}
                                        </span>
                                        {` · ${item.tenantName} · ${formatCurrency(item.price, item.currency)} ${item.billingPeriodLabel.toLowerCase()}`}
                                    </p>
                                </div>
                                <div>
                                    <ExpiryCell item={item} />
                                </div>
                                <div>
                                    <SubscriptionBadge
                                        status={item.status}
                                        label={item.statusLabel}
                                    />
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {projects.length === 0 ? (
                <TabEmptyState
                    icon={Blocks}
                    title="Sin sistemas a la medida"
                    text="Este cliente todavía no tiene proyectos de desarrollo."
                    action={projectButton}
                />
            ) : (
                <section className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-sm font-semibold">
                            Sistemas a la medida
                        </h2>
                        {projectButton}
                    </div>
                    <ul className="divide-y divide-border rounded-xl border border-border bg-card">
                        {projects.map((item) => (
                            <li
                                key={item.id}
                                className="grid gap-2 p-5 text-sm sm:grid-cols-[1fr_auto_auto] sm:items-center sm:gap-6"
                            >
                                <div className="min-w-0">
                                    <Link
                                        href={showProject(item.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {item.name}
                                    </Link>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        <span className="font-mono">
                                            {item.code}
                                        </span>
                                        {` · ${item.systemTypeLabel}`}
                                        {item.budget !== null &&
                                            item.currency &&
                                            ` · ${formatCurrency(item.budget, item.currency)}`}
                                    </p>
                                </div>
                                <div>
                                    <DeliveryCell project={item} />
                                </div>
                                <div>
                                    <ProjectBadge
                                        status={item.status}
                                        label={item.statusLabel}
                                    />
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}
