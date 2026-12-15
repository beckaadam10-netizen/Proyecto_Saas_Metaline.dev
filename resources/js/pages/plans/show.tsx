import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Banknote,
    Columns3,
    Eye,
    EyeOff,
    Gauge,
    History,
    Info,
    LayoutList,
    ListChecks,
    Pencil,
    Power,
    PowerOff,
    Trash2,
} from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import PasswordInput from '@/components/password-input';
import { PLAN_EVENTS } from '@/components/plans/history-events';
import {
    PlanStatusBadge,
    VisibilityBadge,
} from '@/components/plans/plan-badges';
import { FeatureValue, LimitValue } from '@/components/plans/plan-values';
import { PricesTab } from '@/components/plans/prices-tab';
import { Tag } from '@/components/products/product-badges';
import { ActionButton } from '@/components/records/action-button';
import { ActivationChecklist } from '@/components/records/activation-checklist';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { HistoryTab } from '@/components/records/history-tab';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { formatCurrency, formatDateTime } from '@/lib/format';
import {
    compare,
    destroy,
    edit,
    index,
    show,
    status,
    visibility,
} from '@/routes/plans';
import { edit as editFeatures } from '@/routes/plans/features';
import { edit as editLimits } from '@/routes/plans/limits';
import { show as showProduct } from '@/routes/products';
import type {
    HistoryEntry,
    Option,
    PlanCatalogModule,
    PlanDetail,
    PlanFeatureMap,
    PlanLimitMap,
    PlanPrice,
    ProductLimit,
} from '@/types';

type Props = {
    plan: PlanDetail;
    prices: PlanPrice[];
    catalog: PlanCatalogModule[];
    planFeatures: PlanFeatureMap;
    limits: ProductLimit[];
    planLimits: PlanLimitMap;
    history: HistoryEntry[];
    options: { periods: Option[] };
    can: { update: boolean; delete: boolean };
};

export default function PlansShow({
    plan,
    prices,
    catalog,
    planFeatures,
    limits,
    planLimits,
    history,
    options,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Planes y funcionalidades', href: index() },
            { title: plan.name, href: show(plan.id) },
        ],
    });

    const modes = Object.values(planFeatures).map((setting) => setting.mode);
    const included = modes.filter((mode) => mode === 'incluida').length;
    const optional = modes.length - included;
    const definedLimits = limits.filter((limit) => planLimits[limit.id]).length;

    return (
        <>
            <Head title={plan.name} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {plan.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {plan.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Plan de{' '}
                            <Link
                                href={showProduct(plan.product.id)}
                                className="underline underline-offset-2 hover:text-foreground"
                            >
                                {plan.product.name}
                            </Link>
                        </p>
                        <div className="mt-2 flex flex-wrap items-center gap-2">
                            <PlanStatusBadge
                                status={plan.status}
                                label={plan.statusLabel}
                            />
                            <VisibilityBadge isPublic={plan.isPublic} />
                        </div>
                    </div>

                    <div className="flex shrink-0 flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link
                                href={compare({
                                    query: { producto: plan.product.id },
                                })}
                            >
                                <Columns3 />
                                Comparar
                            </Link>
                        </Button>
                        {can.update && (
                            <>
                                <Button variant="outline" asChild>
                                    <Link href={edit(plan.id)}>
                                        <Pencil />
                                        Editar
                                    </Link>
                                </Button>
                                {plan.status === 'activo' && (
                                    <ActionButton
                                        variant="outline"
                                        size="default"
                                        action={visibility(plan.id)}
                                        data={{ is_public: !plan.isPublic }}
                                    >
                                        {plan.isPublic ? <EyeOff /> : <Eye />}
                                        {plan.isPublic ? 'Ocultar' : 'Publicar'}
                                    </ActionButton>
                                )}
                                <StatusAction key={plan.status} plan={plan} />
                            </>
                        )}
                        {can.delete && (
                            <ConfirmAction
                                trigger={
                                    <Button
                                        variant="ghost"
                                        className="text-destructive-foreground hover:bg-destructive/10"
                                    >
                                        <Trash2 />
                                        Eliminar
                                    </Button>
                                }
                                title={`Eliminar ${plan.name}`}
                                description="Solo los planes en Borrador pueden eliminarse. La eliminación es lógica (recuperable) y queda en el historial. Confirma con tu contraseña."
                                confirmLabel="Eliminar plan"
                                form={destroy.form(plan.id)}
                                destructive
                            >
                                {(errors) => (
                                    <FormField
                                        id="delete-password"
                                        label="Contraseña actual"
                                        required
                                        error={errors.password}
                                    >
                                        <PasswordInput
                                            id="delete-password"
                                            name="password"
                                            autoComplete="current-password"
                                            required
                                        />
                                    </FormField>
                                )}
                            </ConfirmAction>
                        )}
                    </div>
                </header>

                {plan.status === 'borrador' && can.update && (
                    <ActivationChecklist requirements={plan.requirements} />
                )}

                {plan.offerNote && <Notice>{plan.offerNote}</Notice>}
                {plan.status !== 'borrador' && plan.missingLimits > 0 && (
                    <Notice>
                        El producto tiene límites nuevos que este plan aún no
                        define. Complétalos en la pestaña Límites.
                    </Notice>
                )}

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Precio mensual"
                        value={
                            plan.monthlyPrice !== null
                                ? formatCurrency(
                                      plan.monthlyPrice,
                                      plan.currency,
                                  )
                                : null
                        }
                    />
                    <KeyFact
                        label="Precio anual"
                        value={
                            plan.annualPrice !== null
                                ? formatCurrency(
                                      plan.annualPrice,
                                      plan.currency,
                                  )
                                : null
                        }
                        hint={
                            plan.annualSaving !== null
                                ? `Ahorra ${plan.annualSaving} % frente a 12 meses`
                                : undefined
                        }
                    />
                    <KeyFact
                        label="Funcionalidades incluidas"
                        value={String(included)}
                        hint={
                            optional === 1
                                ? '1 opcional'
                                : `${optional} opcionales`
                        }
                    />
                    <KeyFact
                        label="Límites definidos"
                        value={`${definedLimits} de ${limits.length}`}
                    />
                </section>

                <DetailTabs
                    label="Secciones del plan"
                    tabs={[
                        {
                            key: 'resumen',
                            label: 'Resumen',
                            icon: LayoutList,
                            content: <SummaryTab plan={plan} />,
                        },
                        {
                            key: 'precios',
                            label: 'Precios',
                            icon: Banknote,
                            content: (
                                <PricesTab
                                    plan={plan}
                                    prices={prices}
                                    periods={options.periods}
                                    canManage={can.update}
                                />
                            ),
                        },
                        {
                            key: 'funcionalidades',
                            label: 'Funcionalidades',
                            icon: ListChecks,
                            count: modes.length,
                            content: (
                                <FeaturesTab
                                    planId={plan.id}
                                    catalog={catalog}
                                    planFeatures={planFeatures}
                                    canManage={can.update}
                                />
                            ),
                        },
                        {
                            key: 'limites',
                            label: 'Límites',
                            icon: Gauge,
                            count: definedLimits,
                            content: (
                                <LimitsTab
                                    planId={plan.id}
                                    limits={limits}
                                    planLimits={planLimits}
                                    canManage={can.update}
                                />
                            ),
                        },
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={PLAN_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio realizado sobre el plan."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function Notice({ children }: { children: React.ReactNode }) {
    return (
        <p
            role="status"
            className="flex items-start gap-2.5 rounded-xl border border-border bg-card px-5 py-3.5 text-sm"
        >
            <Info className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
            <span>{children}</span>
        </p>
    );
}

/** Activar o desactivar. Laravel valida los requisitos y el motivo. */
function StatusAction({ plan }: { plan: PlanDetail }) {
    const activating = plan.status !== 'activo';

    return (
        <ConfirmAction
            trigger={
                <Button variant={activating ? 'default' : 'outline'}>
                    {activating ? <Power /> : <PowerOff />}
                    {activating ? 'Activar' : 'Desactivar'}
                </Button>
            }
            title={activating ? 'Activar plan' : 'Desactivar plan'}
            description={
                activating
                    ? plan.status === 'borrador'
                        ? 'Una vez activado no volverá a Borrador ni podrá eliminarse, y su moneda quedará fija. Seguirá oculto hasta que lo publiques.'
                        : 'El plan volverá a estar activo, pero oculto hasta que lo publiques.'
                    : 'Dejará de ofrecerse y quedará oculto. Los contratos ya firmados no cambian.'
            }
            confirmLabel={activating ? 'Activar plan' : 'Desactivar plan'}
            form={status.form(plan.id)}
        >
            {(errors) => (
                <div className="space-y-4">
                    <input
                        type="hidden"
                        name="status"
                        value={activating ? 'activo' : 'inactivo'}
                    />
                    {!activating && (
                        <FormField
                            id="status-reason"
                            label="Motivo"
                            required
                            error={errors.reason}
                        >
                            <Textarea
                                id="status-reason"
                                name="reason"
                                rows={3}
                                maxLength={500}
                                required
                            />
                        </FormField>
                    )}
                    {errors.status && (
                        <p
                            role="alert"
                            className="text-sm text-destructive-foreground"
                        >
                            {errors.status}
                        </p>
                    )}
                </div>
            )}
        </ConfirmAction>
    );
}

function SummaryTab({ plan }: { plan: PlanDetail }) {
    return (
        <DefinitionList
            rows={[
                ['Código', <span className="font-mono">{plan.code}</span>],
                ['Producto', plan.product.name],
                ['Moneda', plan.currencyLabel],
                [
                    'Disponibilidad comercial',
                    plan.isOffered ? 'Se puede contratar' : 'No disponible',
                ],
                [
                    'Descripción',
                    plan.description && (
                        <span className="whitespace-pre-line">
                            {plan.description}
                        </span>
                    ),
                ],
                ['Registrado por', plan.createdBy],
                [
                    'Fecha de creación',
                    plan.createdAt ? formatDateTime(plan.createdAt) : null,
                ],
                [
                    'Última modificación de la ficha',
                    plan.updatedAt ? formatDateTime(plan.updatedAt) : null,
                ],
            ]}
        />
    );
}

function FeaturesTab({
    planId,
    catalog,
    planFeatures,
    canManage,
}: {
    planId: number;
    catalog: PlanCatalogModule[];
    planFeatures: PlanFeatureMap;
    canManage: boolean;
}) {
    const modules = catalog.filter((module) => module.features.length > 0);
    const editButton = canManage && (
        <Button size="sm" asChild>
            <Link href={editFeatures(planId)}>
                <Pencil />
                Editar funcionalidades
            </Link>
        </Button>
    );

    if (Object.keys(planFeatures).length === 0) {
        return (
            <TabEmptyState
                icon={ListChecks}
                title="Sin funcionalidades"
                text="Elige qué módulos y funcionalidades del producto ofrece este plan."
                action={editButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex justify-end">{editButton}</div>
            {modules.map((module) => (
                <section
                    key={module.id}
                    className="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <h2 className="flex items-center gap-2 border-b border-border px-5 py-3 text-sm font-semibold">
                        {module.name}
                        {!module.isActive && <Tag>Inactivo en el producto</Tag>}
                    </h2>
                    <ul className="divide-y divide-border">
                        {module.features.map((feature) => (
                            <li
                                key={feature.id}
                                className="grid gap-1.5 px-5 py-3 text-sm sm:grid-cols-[1fr_260px]"
                            >
                                <span
                                    className={
                                        planFeatures[feature.id]
                                            ? ''
                                            : 'text-muted-foreground'
                                    }
                                >
                                    {feature.name}
                                    {module.isActive && !feature.isActive && (
                                        <>
                                            {' '}
                                            <Tag>Inactiva en el producto</Tag>
                                        </>
                                    )}
                                </span>
                                <FeatureValue
                                    setting={planFeatures[feature.id]}
                                />
                            </li>
                        ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}

function LimitsTab({
    planId,
    limits,
    planLimits,
    canManage,
}: {
    planId: number;
    limits: ProductLimit[];
    planLimits: PlanLimitMap;
    canManage: boolean;
}) {
    const editButton = canManage && (
        <Button size="sm" asChild>
            <Link href={editLimits(planId)}>
                <Pencil />
                Editar límites
            </Link>
        </Button>
    );

    if (limits.length === 0) {
        return (
            <TabEmptyState
                icon={Gauge}
                title="El producto no tiene límites"
                text="Los límites se definen una vez en el producto y aquí se indica la cantidad de este plan."
                action={editButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex justify-end">{editButton}</div>
            <ul className="divide-y divide-border rounded-xl border border-border bg-card">
                {limits.map((limit) => (
                    <li
                        key={limit.id}
                        className="grid gap-1 px-5 py-3.5 text-sm sm:grid-cols-[1fr_260px]"
                    >
                        <span>
                            {limit.name}
                            {limit.description && (
                                <span className="mt-0.5 block text-xs text-muted-foreground">
                                    {limit.description}
                                </span>
                            )}
                        </span>
                        <LimitValue limit={limit} values={planLimits} />
                    </li>
                ))}
            </ul>
        </div>
    );
}
