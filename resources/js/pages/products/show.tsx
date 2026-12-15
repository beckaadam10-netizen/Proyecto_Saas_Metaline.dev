import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Blocks,
    CircleCheck,
    CircleDashed,
    ExternalLink,
    GitBranch,
    Globe,
    History,
    LayoutList,
    Pencil,
    RefreshCw,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import PasswordInput from '@/components/password-input';
import { DomainsTab } from '@/components/products/domains-tab';
import { PRODUCT_EVENTS } from '@/components/products/history-events';
import { ModulesTab } from '@/components/products/modules-tab';
import {
    AvailabilityBadge,
    ProductStatusBadge,
} from '@/components/products/product-badges';
import { ProductLogo } from '@/components/products/product-logo';
import { VersionsTab } from '@/components/products/versions-tab';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { HistoryTab } from '@/components/records/history-tab';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatDateTime } from '@/lib/format';
import { destroy, edit, index, show, status } from '@/routes/products';
import type {
    HistoryEntry,
    ProductDetail,
    ProductDomain,
    ProductModule,
    ProductOptions,
    ProductStatus,
    ProductVersion,
} from '@/types';

type Props = {
    product: ProductDetail;
    modules: ProductModule[];
    versions: ProductVersion[];
    domains: ProductDomain[];
    history: HistoryEntry[];
    options: ProductOptions;
    can: {
        update: boolean;
        changeStatus: boolean;
        manageDetails: boolean;
        deleteStructure: boolean;
        delete: boolean;
    };
};

export default function ProductsShow({
    product,
    modules,
    versions,
    domains,
    history,
    options,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Productos SaaS', href: index() },
            { title: product.name, href: show(product.id) },
        ],
    });

    const primaryDomain = domains.find((domain) => domain.isPrimary);
    const featuresCount = modules.reduce(
        (sum, module) => sum + module.features.length,
        0,
    );

    return (
        <>
            <Head title={product.name} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div className="flex items-start gap-4">
                        <ProductLogo
                            url={product.logoUrl}
                            className="size-12 rounded-xl"
                        />
                        <div className="min-w-0">
                            <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                                {product.code}
                                {product.category && ` · ${product.category}`}
                            </p>
                            <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                                {product.name}
                            </h1>
                            {product.shortDescription && (
                                <p className="mt-1 max-w-2xl text-sm text-muted-foreground">
                                    {product.shortDescription}
                                </p>
                            )}
                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                <ProductStatusBadge
                                    status={product.status}
                                    label={product.statusLabel}
                                />
                                <AvailabilityBadge
                                    availability={product.availability}
                                    label={product.availabilityLabel}
                                />
                            </div>
                        </div>
                    </div>

                    <div className="flex shrink-0 flex-wrap gap-2">
                        {can.update && (
                            <Button variant="outline" asChild>
                                <Link href={edit(product.id)}>
                                    <Pencil />
                                    Editar
                                </Link>
                            </Button>
                        )}
                        {can.changeStatus && (
                            <ChangeStatusAction
                                // Al cambiar de estado cambian las opciones.
                                key={product.status}
                                product={product}
                            />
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
                                title={`Eliminar ${product.name}`}
                                description="Solo los productos en Borrador pueden eliminarse. La eliminación es lógica (recuperable) y queda en el historial. Confirma con tu contraseña."
                                confirmLabel="Eliminar producto"
                                form={destroy.form(product.id)}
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

                {product.status === 'borrador' && can.changeStatus && (
                    <ActivationChecklist product={product} />
                )}

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Versión actual"
                        value={product.version}
                        mono
                        hint={
                            product.versionReleasedAt
                                ? `Publicada el ${formatDate(product.versionReleasedAt)}`
                                : undefined
                        }
                    />
                    <KeyFact
                        label="Módulos"
                        value={String(modules.length)}
                        hint={
                            featuresCount === 1
                                ? '1 funcionalidad'
                                : `${featuresCount} funcionalidades`
                        }
                    />
                    <KeyFact
                        label="Dominio principal"
                        value={primaryDomain?.domain}
                        mono
                        hint={primaryDomain?.environmentLabel}
                    />
                    <KeyFact
                        label="Arquitectura"
                        value={product.architectureLabel}
                        hint="Multi-tenant"
                    />
                </section>

                <DetailTabs
                    label="Secciones del producto"
                    tabs={[
                        {
                            key: 'resumen',
                            label: 'Resumen',
                            icon: LayoutList,
                            content: <SummaryTab product={product} />,
                        },
                        {
                            key: 'modulos',
                            label: 'Módulos',
                            icon: Blocks,
                            count: modules.length,
                            content: (
                                <ModulesTab
                                    productId={product.id}
                                    items={modules}
                                    canManage={can.manageDetails}
                                    canDelete={can.deleteStructure}
                                />
                            ),
                        },
                        {
                            key: 'versiones',
                            label: 'Versiones',
                            icon: GitBranch,
                            count: versions.length,
                            content: (
                                <VersionsTab
                                    productId={product.id}
                                    items={versions}
                                    canManage={can.manageDetails}
                                />
                            ),
                        },
                        {
                            key: 'dominios',
                            label: 'Dominios',
                            icon: Globe,
                            count: domains.length,
                            content: (
                                <DomainsTab
                                    productId={product.id}
                                    items={domains}
                                    environments={options.environments}
                                    canManage={can.manageDetails}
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
                                    events={PRODUCT_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio realizado sobre el producto."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

/** Lo que falta para poder activar un borrador (lo comprueba Laravel). */
function ActivationChecklist({ product }: { product: ProductDetail }) {
    const ready = product.requirements.every((requirement) => requirement.met);

    return (
        <section
            aria-labelledby="activation-title"
            className="rounded-xl border border-border bg-card p-5"
        >
            <h2 id="activation-title" className="text-sm font-semibold">
                {ready ? 'Listo para activar' : 'Requisitos para activar'}
            </h2>
            <ul className="mt-3 grid gap-2 text-sm sm:grid-cols-2 xl:grid-cols-4">
                {product.requirements.map((requirement) => (
                    <li
                        key={requirement.key}
                        className="flex items-center gap-2"
                    >
                        {requirement.met ? (
                            <CircleCheck className="size-4 shrink-0 text-success" />
                        ) : (
                            <CircleDashed className="size-4 shrink-0 text-muted-foreground" />
                        )}
                        <span
                            className={
                                requirement.met ? '' : 'text-muted-foreground'
                            }
                        >
                            {requirement.label}
                            <span className="sr-only">
                                {requirement.met ? ': cumplido' : ': pendiente'}
                            </span>
                        </span>
                    </li>
                ))}
            </ul>
        </section>
    );
}

function SummaryTab({ product }: { product: ProductDetail }) {
    return (
        <div className="space-y-4">
            <DefinitionList
                rows={[
                    [
                        'Código',
                        <span className="font-mono">{product.code}</span>,
                    ],
                    ['Slug', <span className="font-mono">{product.slug}</span>],
                    ['Categoría', product.category],
                    ['Tipo de arquitectura', product.architectureLabel],
                    ['Disponibilidad comercial', product.availabilityLabel],
                    [
                        'URL de acceso',
                        product.accessUrl ? (
                            <a
                                href={product.accessUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex max-w-full items-center gap-1 break-all hover:underline"
                            >
                                {product.accessUrl}
                                <ExternalLink className="size-3.5 shrink-0" />
                            </a>
                        ) : null,
                    ],
                    [
                        'Fecha de creación',
                        product.createdAt
                            ? formatDateTime(product.createdAt)
                            : null,
                    ],
                    ['Registrado por', product.createdBy],
                ]}
            />
            <div className="grid gap-4 lg:grid-cols-2">
                <TextBlock
                    title="Descripción completa"
                    text={product.description}
                />
                <TextBlock
                    title="Observaciones técnicas"
                    text={product.technicalNotes}
                />
            </div>
        </div>
    );
}

function TextBlock({ title, text }: { title: string; text: string | null }) {
    return (
        <section className="min-w-0 rounded-xl border border-border bg-card p-5">
            <h2 className="text-xs text-muted-foreground">{title}</h2>
            <p className="mt-2 text-sm leading-relaxed break-words whitespace-pre-line">
                {text || <span className="text-muted-foreground">—</span>}
            </p>
        </section>
    );
}

/**
 * Cambio de estado. Laravel valida la transición, los requisitos para
 * activar y el motivo.
 */
function ChangeStatusAction({ product }: { product: ProductDetail }) {
    const [target, setTarget] = useState<ProductStatus>(
        product.transitions[0].value,
    );
    const needsReason =
        product.transitions.find(({ value }) => value === target)
            ?.requiresReason ?? false;
    const losesAvailability =
        target !== 'activo' && product.availability === 'disponible';

    return (
        <ConfirmAction
            trigger={
                <Button variant="outline">
                    <RefreshCw />
                    Cambiar estado
                </Button>
            }
            title="Cambiar estado del producto"
            description={`Estado actual: ${product.statusLabel}. El cambio queda registrado en el historial.`}
            confirmLabel="Confirmar cambio"
            form={status.form(product.id)}
        >
            {(errors) => (
                <div className="space-y-4">
                    <FormField
                        id="new-status"
                        label="Nuevo estado"
                        required
                        error={errors.status}
                    >
                        <Select
                            name="status"
                            value={target}
                            onValueChange={(value) =>
                                setTarget(value as ProductStatus)
                            }
                        >
                            <SelectTrigger id="new-status" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {product.transitions.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>
                    {product.status === 'borrador' && (
                        <p className="text-sm text-muted-foreground">
                            Una vez activado no volverá a Borrador ni podrá
                            eliminarse: solo retirarse.
                        </p>
                    )}
                    {losesAvailability && (
                        <p className="text-sm text-muted-foreground">
                            La disponibilidad comercial pasará a “No
                            disponible”.
                        </p>
                    )}
                    <FormField
                        id="status-reason"
                        label="Motivo"
                        required={needsReason}
                        error={errors.reason}
                    >
                        <Textarea
                            id="status-reason"
                            name="reason"
                            rows={3}
                            maxLength={500}
                            required={needsReason}
                            placeholder={
                                needsReason
                                    ? 'Obligatorio para este cambio.'
                                    : 'Opcional.'
                            }
                        />
                    </FormField>
                </div>
            )}
        </ConfirmAction>
    );
}
