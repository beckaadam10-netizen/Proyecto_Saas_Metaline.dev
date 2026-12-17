import { Banknote, Check } from 'lucide-react';
import { Tag } from '@/components/products/product-badges';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatCurrency, formatDate } from '@/lib/format';
import { price as changePrice } from '@/routes/subscriptions';
import type { SubscriptionDetail, SubscriptionVersion } from '@/types';
import { RecordError } from '@/components/records/record-error';

/**
 * Lo contratado hoy y todas sus versiones. Es una copia: no cambia aunque
 * se modifique el plan en el catálogo.
 */
export function TermsTab({
    subscription,
    versions,
    canManage,
}: {
    subscription: SubscriptionDetail;
    versions: SubscriptionVersion[];
    canManage: boolean;
}) {
    const { terms } = subscription;
    const hasCustomPrice = terms.listPrice !== subscription.price;

    return (
        <div className="space-y-6">
            <div className="grid gap-4 lg:grid-cols-2">
                <section className="flex flex-col gap-4 rounded-xl border border-border bg-card p-5">
                    <div>
                        <h2 className="text-xs text-muted-foreground">
                            Precio acordado
                        </h2>
                        <p className="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums">
                            {formatCurrency(
                                subscription.price,
                                subscription.currency,
                            )}
                            <span className="ml-1.5 text-sm font-normal text-muted-foreground">
                                {subscription.billingPeriodLabel.toLowerCase()}
                            </span>
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Plan {terms.planName}
                            {hasCustomPrice &&
                                ` · Precio de lista al contratar: ${formatCurrency(terms.listPrice, subscription.currency)}`}
                        </p>
                        {terms.priceReason && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                {terms.priceReason}
                            </p>
                        )}
                    </div>
                    {canManage && subscription.actions.change && (
                        <div className="mt-auto">
                            <EntityDialog
                                trigger={
                                    <Button variant="outline" size="sm">
                                        <Banknote />
                                        Cambiar precio
                                    </Button>
                                }
                                title="Cambiar precio"
                                description={
                                    subscription.status === 'pendiente'
                                        ? 'Se conservan el plan, las funcionalidades y los límites contratados.'
                                        : 'Se aplicará desde la próxima renovación. Se conservan el plan, las funcionalidades y los límites contratados.'
                                }
                                submitLabel="Registrar precio"
                                form={changePrice.form(subscription.id)}
                            >
                                {(errors) => (
                                    <div className="space-y-5">
                                        <FormField
                                            id="new-price"
                                            label={`Nuevo precio (${subscription.currency === 'BOB' ? 'Bs' : subscription.currency})`}
                                            required
                                            error={errors.price}
                                        >
                                            <Input
                                                id="new-price"
                                                name="price"
                                                type="number"
                                                inputMode="decimal"
                                                min={0}
                                                step="0.01"
                                                defaultValue={
                                                    subscription.price
                                                }
                                                required
                                            />
                                        </FormField>
                                        <FormField
                                            id="price-change-reason"
                                            label="Motivo"
                                            required
                                            error={errors.reason}
                                        >
                                            <Input
                                                id="price-change-reason"
                                                name="reason"
                                                maxLength={200}
                                                required
                                            />
                                        </FormField>
                                        <RecordError errors={errors} />
                                    </div>
                                )}
                            </EntityDialog>
                        </div>
                    )}
                </section>

                <section className="rounded-xl border border-border bg-card p-5">
                    <h2 className="text-xs text-muted-foreground">
                        Funcionalidades contratadas
                    </h2>
                    {terms.features.length === 0 ? (
                        <p className="mt-2 text-sm text-muted-foreground">
                            Ninguna.
                        </p>
                    ) : (
                        <ul className="mt-3 space-y-2 text-sm">
                            {terms.features.map((feature) => (
                                <li
                                    key={feature.key}
                                    className="flex items-start gap-2"
                                >
                                    <Check
                                        className={`mt-0.5 size-4 shrink-0 ${feature.mode === 'incluida' ? 'text-success' : 'text-muted-foreground'}`}
                                        aria-hidden="true"
                                    />
                                    <span>
                                        {feature.name}
                                        {feature.mode === 'opcional' && (
                                            <>
                                                {' '}
                                                <Tag>Opcional</Tag>
                                            </>
                                        )}
                                        {feature.values.map((value) => (
                                            <span
                                                key={value.name}
                                                className="block text-xs text-muted-foreground"
                                            >
                                                {value.name}: {value.value}
                                            </span>
                                        ))}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>

            <section className="overflow-hidden rounded-xl border border-border bg-card">
                <h2 className="border-b border-border px-5 py-3 text-sm font-semibold">
                    Versiones de lo contratado
                </h2>
                <ol className="divide-y divide-border">
                    {versions.map((version) => (
                        <li
                            key={version.id}
                            className="flex flex-col gap-2 px-5 py-4 text-sm md:flex-row md:items-start md:justify-between"
                        >
                            <div className="min-w-0">
                                <p className="flex flex-wrap items-center gap-2">
                                    <span className="font-medium">
                                        {version.version}. {version.typeLabel}
                                    </span>
                                    <Tag
                                        tone={
                                            version.status === 'vigente'
                                                ? 'accent'
                                                : 'muted'
                                        }
                                    >
                                        {version.statusLabel}
                                    </Tag>
                                </p>
                                <p className="mt-1">
                                    {version.planName} ·{' '}
                                    {formatCurrency(
                                        version.price,
                                        version.currency,
                                    )}{' '}
                                    {version.billingPeriodLabel.toLowerCase()}
                                </p>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    {[
                                        ...version.limits.map(
                                            (limit) =>
                                                `${limit.name}: ${limit.value}`,
                                        ),
                                        version.featuresCount === 1
                                            ? '1 funcionalidad'
                                            : `${version.featuresCount} funcionalidades`,
                                    ].join(' · ')}
                                </p>
                                {version.reason && (
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Motivo: {version.reason}
                                    </p>
                                )}
                            </div>
                            <p className="shrink-0 text-xs text-muted-foreground md:text-right">
                                <VersionDates version={version} />
                                {version.author && (
                                    <span className="block">
                                        {version.author}
                                    </span>
                                )}
                            </p>
                        </li>
                    ))}
                </ol>
            </section>
        </div>
    );
}

function VersionDates({ version }: { version: SubscriptionVersion }) {
    if (version.status === 'anulada') {
        return <>No llegó a aplicarse</>;
    }

    if (!version.effectiveOn) {
        return <>Desde la próxima renovación</>;
    }

    return (
        <>
            Desde el {formatDate(version.effectiveOn)}
            {version.endedOn && ` hasta el ${formatDate(version.endedOn)}`}
        </>
    );
}
