import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { Blocks, Plus, X } from 'lucide-react';
import { useState } from 'react';
import { Tag } from '@/components/products/product-badges';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/plans';
import { edit, update } from '@/routes/plans/features';
import { show as showProduct } from '@/routes/products';
import type {
    PlanCatalogModule,
    PlanFeatureMap,
    PlanFeatureMode,
    PlanFeatureSetting,
} from '@/types';

const MODES: { value: PlanFeatureMode | null; label: string }[] = [
    { value: null, label: 'No' },
    { value: 'incluida', label: 'Incluida' },
    { value: 'opcional', label: 'Opcional' },
];

const MAX_DETAILS = 10;

type Props = {
    plan: {
        id: number;
        code: string;
        name: string;
        product: { id: number; name: string };
    };
    catalog: PlanCatalogModule[];
    planFeatures: PlanFeatureMap;
};

/**
 * Editor de funcionalidades: marca un módulo completo o cada funcionalidad
 * por separado, y agrega detalles cuando haga falta.
 */
export default function PlanFeaturesEditor({
    plan,
    catalog,
    planFeatures,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Planes y funcionalidades', href: index() },
            { title: plan.name, href: show(plan.id) },
            { title: 'Funcionalidades', href: edit(plan.id) },
        ],
    });

    const [settings, setSettings] = useState<PlanFeatureMap>(planFeatures);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const modules = catalog.filter((module) => module.features.length > 0);
    // El orden de envío permite relacionar cada error con su funcionalidad.
    const selectedIds = modules
        .flatMap((module) => module.features)
        .filter((feature) => settings[feature.id])
        .map((feature) => feature.id);

    const change = (next: PlanFeatureMap) => {
        setSettings(next);
        setErrors({});
    };

    const setFeature = (id: number, setting: PlanFeatureSetting | null) => {
        const next = { ...settings };

        if (setting) {
            next[id] = setting;
        } else {
            delete next[id];
        }

        change(next);
    };

    const toggleModule = (module: PlanCatalogModule, checked: boolean) => {
        const next = { ...settings };

        for (const feature of module.features) {
            if (!checked) {
                delete next[feature.id];
            } else if (!next[feature.id] && feature.isActive) {
                next[feature.id] = { mode: 'incluida', values: [] };
            }
        }

        change(next);
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        router.put(
            update.url(plan.id),
            {
                features: selectedIds.map((id) => ({
                    feature_id: id,
                    mode: settings[id].mode,
                    values: settings[id].values,
                })),
            },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: setErrors,
            },
        );
    };

    const errorsFor = (id: number) => {
        const prefix = `features.${selectedIds.indexOf(id)}.`;

        return Object.entries(errors)
            .filter(([key]) => key.startsWith(prefix))
            .map(([, message]) => message);
    };

    return (
        <>
            <Head title={`Funcionalidades de ${plan.name}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={`${plan.code} · ${plan.name}`}
                    title="Funcionalidades del plan"
                    description="“Opcional” es algo que el cliente puede agregar, pero no viene incluido. Los cambios no afectan a contratos ya firmados."
                />

                {modules.length === 0 ? (
                    <TabEmptyState
                        icon={Blocks}
                        title="El producto no tiene funcionalidades"
                        text={`Agrega módulos y funcionalidades a ${plan.product.name} para poder incluirlas en sus planes.`}
                        action={
                            <Button asChild>
                                <Link
                                    href={`${showProduct.url(plan.product.id)}#modulos`}
                                >
                                    Ir a los módulos del producto
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <form onSubmit={submit} className="space-y-4">
                        {modules.map((module) => (
                            <ModuleCard
                                key={module.id}
                                module={module}
                                settings={settings}
                                onToggle={(checked) =>
                                    toggleModule(module, checked)
                                }
                                onChange={setFeature}
                                errorsFor={errorsFor}
                            />
                        ))}

                        {errors.features && (
                            <p
                                role="alert"
                                className="text-sm text-destructive-foreground"
                            >
                                {errors.features}
                            </p>
                        )}

                        <div className="sticky bottom-0 -mx-4 flex flex-col gap-3 border-t border-border bg-background px-4 py-4 sm:flex-row sm:items-center sm:justify-between md:-mx-6 md:px-6">
                            <p className="text-sm text-muted-foreground">
                                {selectedIds.length === 1
                                    ? '1 funcionalidad en el plan'
                                    : `${selectedIds.length} funcionalidades en el plan`}
                            </p>
                            <div className="flex gap-3">
                                <Button variant="outline" asChild>
                                    <Link
                                        href={`${show.url(plan.id)}#funcionalidades`}
                                    >
                                        Cancelar
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Guardar funcionalidades
                                </Button>
                            </div>
                        </div>
                    </form>
                )}
            </div>
        </>
    );
}

function ModuleCard({
    module,
    settings,
    onToggle,
    onChange,
    errorsFor,
}: {
    module: PlanCatalogModule;
    settings: PlanFeatureMap;
    onToggle: (checked: boolean) => void;
    onChange: (id: number, setting: PlanFeatureSetting | null) => void;
    errorsFor: (id: number) => string[];
}) {
    const selected = module.features.filter(
        (feature) => settings[feature.id],
    ).length;
    const all = selected === module.features.length;

    return (
        <section className="overflow-hidden rounded-xl border border-border bg-card">
            <div className="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                <label className="flex items-center gap-3 text-sm font-semibold">
                    <input
                        type="checkbox"
                        checked={all}
                        ref={(element) => {
                            if (element) {
                                element.indeterminate = selected > 0 && !all;
                            }
                        }}
                        disabled={!module.isActive && selected === 0}
                        onChange={(event) => onToggle(event.target.checked)}
                        className="size-4 rounded border-input accent-primary"
                    />
                    {module.name}
                    {!module.isActive && <Tag>Inactivo en el producto</Tag>}
                </label>
                <span className="text-xs text-muted-foreground tabular-nums">
                    {selected} de {module.features.length}
                </span>
            </div>

            <ul className="divide-y divide-border border-t border-border bg-muted/30">
                {module.features.map((feature) => {
                    const setting = settings[feature.id];
                    const messages = setting ? errorsFor(feature.id) : [];

                    return (
                        <li key={feature.id} className="space-y-3 px-5 py-4">
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div className="min-w-0">
                                    <p className="flex flex-wrap items-center gap-2 text-sm">
                                        {feature.name}
                                        {module.isActive &&
                                            !feature.isActive && (
                                                <Tag>
                                                    Inactiva en el producto
                                                </Tag>
                                            )}
                                    </p>
                                    {feature.description && (
                                        <p className="mt-0.5 text-xs text-muted-foreground">
                                            {feature.description}
                                        </p>
                                    )}
                                </div>
                                <ModeSelector
                                    name={feature.name}
                                    featureId={feature.id}
                                    value={setting?.mode ?? null}
                                    // Lo inactivo solo se puede quitar.
                                    canAdd={feature.isActive || !!setting}
                                    onChange={(mode) =>
                                        onChange(
                                            feature.id,
                                            mode && {
                                                mode,
                                                values: setting?.values ?? [],
                                            },
                                        )
                                    }
                                />
                            </div>

                            {setting && (
                                <Details
                                    featureName={feature.name}
                                    values={setting.values}
                                    onChange={(values) =>
                                        onChange(feature.id, {
                                            ...setting,
                                            values,
                                        })
                                    }
                                />
                            )}

                            {messages.map((message) => (
                                <p
                                    key={message}
                                    role="alert"
                                    className="text-sm text-destructive-foreground"
                                >
                                    {message}
                                </p>
                            ))}
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}

function ModeSelector({
    name,
    featureId,
    value,
    canAdd,
    onChange,
}: {
    name: string;
    featureId: number;
    value: PlanFeatureMode | null;
    canAdd: boolean;
    onChange: (mode: PlanFeatureMode | null) => void;
}) {
    return (
        <fieldset className="shrink-0">
            <legend className="sr-only">{name}</legend>
            <div className="inline-flex rounded-md border border-border bg-card p-0.5">
                {MODES.map((mode) => {
                    const checked = value === mode.value;
                    const disabled = !canAdd && mode.value !== null;

                    return (
                        <label
                            key={mode.label}
                            className={cn(
                                'cursor-pointer rounded px-3 py-1 text-xs transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring',
                                checked && mode.value === null
                                    ? 'bg-muted font-medium'
                                    : checked
                                      ? 'bg-primary font-medium text-primary-foreground'
                                      : 'text-muted-foreground hover:text-foreground',
                                disabled && 'cursor-not-allowed opacity-50',
                            )}
                        >
                            <input
                                type="radio"
                                name={`mode-${featureId}`}
                                checked={checked}
                                disabled={disabled}
                                onChange={() => onChange(mode.value)}
                                className="sr-only"
                            />
                            {mode.label}
                        </label>
                    );
                })}
            </div>
        </fieldset>
    );
}

function Details({
    featureName,
    values,
    onChange,
}: {
    featureName: string;
    values: PlanFeatureSetting['values'];
    onChange: (values: PlanFeatureSetting['values']) => void;
}) {
    const edit = (
        position: number,
        changes: Partial<PlanFeatureSetting['values'][number]>,
    ) =>
        onChange(
            values.map((value, index) =>
                index === position ? { ...value, ...changes } : value,
            ),
        );

    return (
        <div className="space-y-2">
            {values.map((value, index) => (
                <div key={index} className="flex items-center gap-2">
                    <Input
                        value={value.name}
                        onChange={(event) =>
                            edit(index, { name: event.target.value })
                        }
                        placeholder="Detalle, ej.: Formatos"
                        aria-label={`Nombre del detalle ${index + 1} de ${featureName}`}
                        maxLength={80}
                        required
                        className="h-8 bg-card sm:max-w-52"
                    />
                    <Input
                        value={value.value}
                        onChange={(event) =>
                            edit(index, { value: event.target.value })
                        }
                        placeholder="Valor, ej.: PDF y Excel"
                        aria-label={`Valor del detalle ${index + 1} de ${featureName}`}
                        maxLength={160}
                        required
                        className="h-8 bg-card"
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-8 shrink-0"
                        aria-label={`Quitar el detalle ${index + 1} de ${featureName}`}
                        onClick={() =>
                            onChange(
                                values.filter(
                                    (_, position) => position !== index,
                                ),
                            )
                        }
                    >
                        <X />
                    </Button>
                </div>
            ))}
            {values.length < MAX_DETAILS && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="-ml-3 h-8 text-xs text-muted-foreground"
                    onClick={() =>
                        onChange([...values, { name: '', value: '' }])
                    }
                >
                    <Plus />
                    Agregar detalle
                </Button>
            )}
        </div>
    );
}
