import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Columns3, Plus } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    PlanStatusBadge,
    VisibilityBadge,
} from '@/components/plans/plan-badges';
import {
    AnnualSaving,
    FeatureValue,
    LimitValue,
    PlanAmount,
} from '@/components/plans/plan-values';
import { ActionButton } from '@/components/records/action-button';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { compare, create, index, move, show } from '@/routes/plans';
import type { Option, PlanComparison } from '@/types';

type Props = {
    products: Option[];
    comparison: PlanComparison | null;
    can: { manage: boolean };
};

type ComparedPlan = PlanComparison['plans'][number];

/**
 * Comparación de los planes de un producto, en su orden comercial. Las
 * flechas cambian ese orden.
 */
export default function PlansCompare({ products, comparison, can }: Props) {
    return (
        <>
            <Head title="Comparar planes" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Planes y funcionalidades"
                    title="Comparar planes"
                    description="Precios, límites y funcionalidades de los planes de un producto."
                />

                <Select
                    value={
                        comparison ? String(comparison.product.id) : undefined
                    }
                    onValueChange={(value) =>
                        router.get(
                            compare.url({ query: { producto: value } }),
                            {},
                            { preserveScroll: true },
                        )
                    }
                >
                    <SelectTrigger
                        className="w-full sm:w-[360px]"
                        aria-label="Producto"
                    >
                        <SelectValue placeholder="Selecciona un producto" />
                    </SelectTrigger>
                    <SelectContent>
                        {products.map((product) => (
                            <SelectItem
                                key={product.value}
                                value={product.value}
                            >
                                {product.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                {!comparison ? (
                    <TabEmptyState
                        icon={Columns3}
                        title="Elige un producto"
                        text="Se mostrarán todos sus planes, uno al lado del otro."
                    />
                ) : comparison.plans.length === 0 ? (
                    <TabEmptyState
                        icon={Columns3}
                        title="Este producto no tiene planes"
                        text="Crea al menos dos para poder compararlos."
                        action={
                            can.manage && (
                                <Button asChild>
                                    <Link
                                        href={create({
                                            query: {
                                                producto: comparison.product.id,
                                            },
                                        })}
                                    >
                                        <Plus />
                                        Nuevo plan
                                    </Link>
                                </Button>
                            )
                        }
                    />
                ) : (
                    <ComparisonTable
                        comparison={comparison}
                        canManage={can.manage}
                    />
                )}
            </div>
        </>
    );
}

function ComparisonTable({
    comparison: { plans, limits, catalog },
    canManage,
}: {
    comparison: PlanComparison;
    canManage: boolean;
}) {
    const modules = catalog.filter((module) => module.features.length > 0);

    return (
        <div className="overflow-x-auto rounded-xl border border-border bg-card">
            <table className="w-full border-separate border-spacing-0 text-sm">
                <thead>
                    <tr>
                        <th
                            scope="col"
                            className="sticky left-0 z-10 min-w-36 border-b border-border bg-card px-4 py-4 text-left align-bottom text-xs font-medium text-muted-foreground sm:min-w-56"
                        >
                            Plan
                        </th>
                        {plans.map((plan, position) => (
                            <th
                                key={plan.id}
                                scope="col"
                                className="min-w-44 border-b border-l border-border px-4 py-4 text-center align-top font-normal"
                            >
                                <Link
                                    href={show(plan.id)}
                                    className="text-base font-semibold tracking-tight hover:underline"
                                >
                                    {plan.name}
                                </Link>
                                <span className="mt-2 flex flex-wrap justify-center gap-1.5">
                                    <PlanStatusBadge
                                        status={plan.status}
                                        label={plan.statusLabel}
                                    />
                                    <VisibilityBadge isPublic={plan.isPublic} />
                                </span>
                                {canManage && plans.length > 1 && (
                                    <span className="mt-2 flex justify-center">
                                        <ActionButton
                                            size="icon"
                                            className="size-8"
                                            action={move(plan.id)}
                                            data={{ direction: 'subir' }}
                                            disabled={position === 0}
                                            aria-label={`Mostrar antes ${plan.name}`}
                                            title="Mostrar antes"
                                        >
                                            <ChevronLeft />
                                        </ActionButton>
                                        <ActionButton
                                            size="icon"
                                            className="size-8"
                                            action={move(plan.id)}
                                            data={{ direction: 'bajar' }}
                                            disabled={
                                                position === plans.length - 1
                                            }
                                            aria-label={`Mostrar después ${plan.name}`}
                                            title="Mostrar después"
                                        >
                                            <ChevronRight />
                                        </ActionButton>
                                    </span>
                                )}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    <GroupRow label="Precios" columns={plans.length} />
                    <Row
                        label="Mensual"
                        plans={plans}
                        render={(plan) => (
                            <PlanAmount
                                amount={plan.monthlyPrice}
                                currency={plan.currency}
                            />
                        )}
                    />
                    <Row
                        label="Anual"
                        plans={plans}
                        render={(plan) => (
                            <>
                                <PlanAmount
                                    amount={plan.annualPrice}
                                    currency={plan.currency}
                                />
                                <AnnualSaving plan={plan} />
                            </>
                        )}
                    />

                    {limits.length > 0 && (
                        <GroupRow label="Límites" columns={plans.length} />
                    )}
                    {limits.map((limit) => (
                        <Row
                            key={limit.id}
                            label={limit.name}
                            plans={plans}
                            render={(plan) => (
                                <LimitValue
                                    limit={limit}
                                    values={plan.limits}
                                />
                            )}
                        />
                    ))}

                    {modules.map((module) => (
                        <ModuleRows
                            key={module.id}
                            module={module}
                            plans={plans}
                        />
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function ModuleRows({
    module,
    plans,
}: {
    module: PlanComparison['catalog'][number];
    plans: ComparedPlan[];
}) {
    return (
        <>
            <GroupRow
                label={
                    module.isActive ? module.name : `${module.name} (inactivo)`
                }
                columns={plans.length}
            />
            {module.features.map((feature) => (
                <Row
                    key={feature.id}
                    label={
                        module.isActive && !feature.isActive
                            ? `${feature.name} (inactiva)`
                            : feature.name
                    }
                    plans={plans}
                    render={(plan) => (
                        <FeatureValue
                            setting={plan.features[feature.id]}
                            centered
                        />
                    )}
                />
            ))}
        </>
    );
}

function GroupRow({ label, columns }: { label: string; columns: number }) {
    return (
        <tr>
            <th
                scope="rowgroup"
                className="sticky left-0 z-10 border-b border-border bg-muted px-4 py-2 text-left text-xs font-semibold"
            >
                {label}
            </th>
            <td colSpan={columns} className="border-b border-border bg-muted" />
        </tr>
    );
}

function Row({
    label,
    plans,
    render,
}: {
    label: string;
    plans: ComparedPlan[];
    render: (plan: ComparedPlan) => ReactNode;
}) {
    return (
        <tr>
            <th
                scope="row"
                className="sticky left-0 z-10 border-b border-border bg-card px-4 py-3 text-left font-normal"
            >
                {label}
            </th>
            {plans.map((plan) => (
                <td
                    key={plan.id}
                    className="border-b border-l border-border px-4 py-3 text-center"
                >
                    {render(plan)}
                </td>
            ))}
        </tr>
    );
}

PlansCompare.layout = {
    breadcrumbs: [
        { title: 'Planes y funcionalidades', href: index() },
        { title: 'Comparar planes', href: compare() },
    ],
};
