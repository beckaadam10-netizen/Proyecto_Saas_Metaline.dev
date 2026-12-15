import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowRight, CalendarClock, Zap } from 'lucide-react';
import { FocusFirstError } from '@/components/records/focus-first-error';
import { FormField } from '@/components/records/form-field';
import { FormSection } from '@/components/records/form-section';
import { PageHeader } from '@/components/records/page-header';
import { limitText } from '@/components/subscriptions/limits-tab';
import type { PlanSelection } from '@/components/subscriptions/plan-selection';
import {
    PlanSelectionFields,
    usePlanSelection,
} from '@/components/subscriptions/plan-selection';
import { RecordError } from '@/components/subscriptions/subscription-actions';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatCurrency, formatDate } from '@/lib/format';
import { index, show } from '@/routes/subscriptions';
import { edit, update } from '@/routes/subscriptions/plan';
import type {
    OfferedPlan,
    SubscriptionDetail,
    SubscriptionLimit,
} from '@/types';

type Props = {
    subscription: SubscriptionDetail;
    limits: SubscriptionLimit[];
    plans: OfferedPlan[];
};

/**
 * Cambio de plan. Si sube se aplica de inmediato; si baja, al renovar. El
 * aviso es orientativo: la decisión la toma Laravel al guardar.
 */
export default function ChangePlan({ subscription, limits, plans }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Suscripciones', href: index() },
            { title: subscription.code, href: show(subscription.id) },
            { title: 'Cambiar plan', href: edit(subscription.id) },
        ],
    });

    const selection = usePlanSelection(plans, {
        planId: plans.find((plan) => plan.id !== subscription.plan.id)?.id,
        period: subscription.billingPeriod,
    });

    return (
        <>
            <Head title={`Cambiar plan de ${subscription.code}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={`${subscription.code} · ${subscription.client.name}`}
                    title="Cambiar plan"
                    description={`Producto: ${subscription.product.name}. El plan actual queda guardado en el historial.`}
                />

                <div className="grid items-center gap-4 rounded-xl border border-border bg-card p-5 md:grid-cols-[1fr_auto_1fr]">
                    <PlanSummary
                        title="Ahora"
                        name={subscription.plan.name}
                        price={`${formatCurrency(subscription.price, subscription.currency)} ${subscription.billingPeriodLabel.toLowerCase()}`}
                        limits={limits.map(
                            (limit) => `${limit.name}: ${limitText(limit)}`,
                        )}
                    />
                    <ArrowRight
                        className="size-5 rotate-90 text-muted-foreground md:rotate-0"
                        aria-hidden="true"
                    />
                    <PlanSummary
                        title="Después"
                        name={selection.plan?.name ?? 'Elige un plan'}
                        price={
                            selection.plan && selection.price !== ''
                                ? `${formatCurrency(Number(selection.price), selection.plan.currency)} ${selection.listPrice?.label.toLowerCase() ?? ''}`
                                : '—'
                        }
                        limits={(selection.plan?.limits ?? []).map(
                            (limit) => `${limit.name}: ${limit.value}`,
                        )}
                    />
                </div>

                <Form
                    {...update.form(subscription.id)}
                    className="rounded-xl border border-border bg-card p-5 md:p-8"
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <>
                            <FormSection
                                title="Nuevo plan"
                                description="El precio nuevo se cobra desde el próximo período. No se calculan prorrateos."
                            >
                                <PlanSelectionFields
                                    plans={plans}
                                    selection={selection}
                                    errors={errors}
                                />
                            </FormSection>

                            <FormSection title="Motivo y entrada en vigor">
                                <div className="space-y-5">
                                    <FormField
                                        id="reason"
                                        label="Motivo"
                                        required
                                        error={errors.reason}
                                    >
                                        <Input
                                            id="reason"
                                            name="reason"
                                            maxLength={200}
                                            required
                                        />
                                    </FormField>
                                    <EffectiveNotice
                                        subscription={subscription}
                                        selection={selection}
                                    />
                                    <RecordError errors={errors} />
                                </div>
                            </FormSection>

                            <div className="flex flex-col-reverse gap-3 pt-6 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <Link href={show(subscription.id)}>
                                        Volver
                                    </Link>
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={
                                        processing ||
                                        !selection.plan ||
                                        !subscription.actions.change
                                    }
                                >
                                    {processing && <Spinner />}
                                    Confirmar cambio
                                </Button>
                            </div>

                            <FocusFirstError errors={errors} />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

function PlanSummary({
    title,
    name,
    price,
    limits,
}: {
    title: string;
    name: string;
    price: string;
    limits: string[];
}) {
    return (
        <div>
            <p className="text-xs text-muted-foreground">{title}</p>
            <p className="mt-1 font-semibold">{name}</p>
            <p className="text-sm tabular-nums">{price}</p>
            {limits.length > 0 && (
                <p className="mt-1 text-xs text-muted-foreground">
                    {limits.join(' · ')}
                </p>
            )}
        </div>
    );
}

function EffectiveNotice({
    subscription,
    selection: { plan, price, listPrice },
}: {
    subscription: SubscriptionDetail;
    selection: PlanSelection;
}) {
    if (!subscription.actions.change) {
        return (
            <p role="status" className="text-sm text-muted-foreground">
                Ahora no se puede cambiar el plan: la suscripción está cancelada
                o ya tiene un cambio programado.
            </p>
        );
    }

    if (!plan || !listPrice || price === '') {
        return null;
    }

    const months = subscription.billingPeriod === 'anual' ? 12 : 1;
    const immediate =
        subscription.status === 'pendiente' ||
        (['activa', 'gracia'].includes(subscription.status) &&
            plan.currency === subscription.currency &&
            listPrice.period === subscription.billingPeriod &&
            Number(price) / listPrice.months >= subscription.price / months);
    const Icon = immediate ? Zap : CalendarClock;

    return (
        <p
            role="status"
            className="flex items-start gap-2.5 rounded-lg border border-border bg-muted/50 p-3.5 text-sm"
        >
            <Icon className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
            <span>
                {immediate
                    ? 'Se aplicará de inmediato. La fecha de vencimiento no cambia.'
                    : subscription.nextPeriodStartsOn &&
                        ['activa', 'gracia'].includes(subscription.status)
                      ? `Se aplicará al renovar, desde el ${formatDate(subscription.nextPeriodStartsOn)}. Hasta entonces sigue el plan actual.`
                      : 'Se aplicará al renovar.'}{' '}
                Si algún límite baja, quedará pendiente hasta comprobar el
                consumo del cliente.
            </span>
        </p>
    );
}
