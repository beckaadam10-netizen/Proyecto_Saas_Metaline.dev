import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { Gauge } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index, show } from '@/routes/plans';
import { edit, update } from '@/routes/plans/limits';
import { show as showProduct } from '@/routes/products';
import type { PlanLimitMap, ProductLimit } from '@/types';

type Props = {
    plan: {
        id: number;
        code: string;
        name: string;
        product: { id: number; name: string };
        isDraft: boolean;
    };
    limits: ProductLimit[];
    planLimits: PlanLimitMap;
};

type Draft = Record<number, { is_unlimited: boolean; value: string }>;

/**
 * Cantidad de cada límite en el plan. Los límites disponibles salen del
 * producto: aquí no hay ninguno fijo.
 */
export default function PlanLimitsEditor({ plan, limits, planLimits }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Planes y funcionalidades', href: index() },
            { title: plan.name, href: show(plan.id) },
            { title: 'Límites', href: edit(plan.id) },
        ],
    });

    const [values, setValues] = useState<Draft>(() =>
        Object.fromEntries(
            limits.map((limit) => [
                limit.id,
                {
                    is_unlimited: planLimits[limit.id]?.isUnlimited ?? false,
                    value: planLimits[limit.id]?.value?.toString() ?? '',
                },
            ]),
        ),
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const change = (id: number, changes: Partial<Draft[number]>) =>
        setValues((current) => ({
            ...current,
            [id]: { ...current[id], ...changes },
        }));

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        router.put(
            update.url(plan.id),
            { limits: values },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => setErrors({}),
                onError: setErrors,
            },
        );
    };

    return (
        <>
            <Head title={`Límites de ${plan.name}`} />

            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={`${plan.code} · ${plan.name}`}
                    title="Límites del plan"
                    description={
                        plan.isDraft
                            ? 'Puedes dejar alguno vacío por ahora; para activar el plan deben estar todos definidos.'
                            : 'Los cambios no afectan a contratos ya firmados.'
                    }
                />

                {limits.length === 0 ? (
                    <TabEmptyState
                        icon={Gauge}
                        title="El producto no tiene límites"
                        text={`Define en ${plan.product.name} qué se limita (usuarios, almacenamiento…) y luego indica aquí la cantidad.`}
                        action={
                            <Button asChild>
                                <Link
                                    href={`${showProduct.url(plan.product.id)}#limites`}
                                >
                                    Ir a los límites del producto
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <form
                        onSubmit={submit}
                        className="overflow-hidden rounded-xl border border-border bg-card"
                    >
                        <ul className="divide-y divide-border">
                            {limits.map((limit) => {
                                const { is_unlimited, value } =
                                    values[limit.id];
                                const error =
                                    errors[`limits.${limit.id}.value`] ??
                                    errors[`limits.${limit.id}.is_unlimited`];

                                return (
                                    <li
                                        key={limit.id}
                                        className="grid gap-3 p-5 sm:grid-cols-[1fr_260px] sm:items-start"
                                    >
                                        <div className="min-w-0">
                                            <Label
                                                htmlFor={`limit-${limit.id}`}
                                            >
                                                {limit.name}
                                            </Label>
                                            {limit.description && (
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    {limit.description}
                                                </p>
                                            )}
                                        </div>
                                        <div className="space-y-2">
                                            <div className="flex items-center gap-2">
                                                <Input
                                                    id={`limit-${limit.id}`}
                                                    type="number"
                                                    inputMode={
                                                        limit.valueType ===
                                                        'entero'
                                                            ? 'numeric'
                                                            : 'decimal'
                                                    }
                                                    min={0}
                                                    step={
                                                        limit.valueType ===
                                                        'entero'
                                                            ? 1
                                                            : 0.01
                                                    }
                                                    value={
                                                        is_unlimited
                                                            ? ''
                                                            : value
                                                    }
                                                    placeholder={
                                                        is_unlimited
                                                            ? 'Ilimitado'
                                                            : undefined
                                                    }
                                                    disabled={is_unlimited}
                                                    required={
                                                        !plan.isDraft &&
                                                        !is_unlimited
                                                    }
                                                    onChange={(event) =>
                                                        change(limit.id, {
                                                            value: event.target
                                                                .value,
                                                        })
                                                    }
                                                />
                                                <span className="max-w-28 shrink-0 truncate text-sm text-muted-foreground">
                                                    {limit.unit}
                                                </span>
                                            </div>
                                            {limit.allowsUnlimited && (
                                                <label className="flex items-center gap-2 text-sm">
                                                    <input
                                                        type="checkbox"
                                                        checked={is_unlimited}
                                                        onChange={(event) =>
                                                            change(limit.id, {
                                                                is_unlimited:
                                                                    event.target
                                                                        .checked,
                                                            })
                                                        }
                                                        aria-label={`${limit.name}: ilimitado`}
                                                        className="size-4 rounded border-input accent-primary"
                                                    />
                                                    Ilimitado
                                                </label>
                                            )}
                                            <InputError message={error} />
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>

                        <div className="space-y-3 border-t border-border p-5">
                            <InputError message={errors.limits} />
                            <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <Link href={`${show.url(plan.id)}#limites`}>
                                        Cancelar
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Guardar límites
                                </Button>
                            </div>
                        </div>
                    </form>
                )}
            </div>
        </>
    );
}
