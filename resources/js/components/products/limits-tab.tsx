import {
    ChevronDown,
    ChevronUp,
    Gauge,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { ActionButton } from '@/components/records/action-button';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import limitRoutes from '@/routes/products/limits';
import type { Option, ProductLimit } from '@/types';
import { Tag } from './product-badges';

/**
 * Límites de uso que existen en el producto. Aquí se definen; la cantidad
 * que permite cada plan se indica en el plan.
 */
export function LimitsTab({
    productId,
    items,
    valueTypes,
    canManage,
}: {
    productId: number;
    items: ProductLimit[];
    valueTypes: Option[];
    canManage: boolean;
}) {
    const addButton = canManage && (
        <EntityDialog
            trigger={
                <Button size="sm">
                    <Plus />
                    Agregar límite
                </Button>
            }
            title="Nuevo límite"
            description="Defínelo una vez. Después indicarás la cantidad en cada plan."
            submitLabel="Agregar límite"
            form={limitRoutes.store.form(productId)}
        >
            {(errors) => (
                <LimitFields valueTypes={valueTypes} errors={errors} />
            )}
        </EntityDialog>
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Gauge}
                title="Sin límites"
                text="Define qué se limita en este producto, por ejemplo usuarios o almacenamiento. Cada plan indicará su cantidad."
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">
                    La cantidad de cada límite se define en los planes.
                </p>
                {addButton}
            </div>

            <ol className="divide-y divide-border rounded-xl border border-border bg-card">
                {items.map((limit, index) => {
                    const params = { product: productId, limit: limit.id };

                    return (
                        <li
                            key={limit.id}
                            className="flex flex-col gap-3 p-5 md:flex-row md:items-start md:justify-between"
                        >
                            <div className="min-w-0">
                                <p className="flex flex-wrap items-center gap-2 text-sm font-medium">
                                    {limit.name}
                                    {limit.allowsUnlimited && (
                                        <Tag>Admite ilimitado</Tag>
                                    )}
                                </p>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    <span className="font-mono break-all">
                                        {limit.key}
                                    </span>
                                    {` · ${limit.valueTypeLabel} · ${limit.unit}`}
                                </p>
                                {limit.description && (
                                    <p className="mt-1.5 text-sm text-muted-foreground">
                                        {limit.description}
                                    </p>
                                )}
                            </div>

                            {canManage && (
                                <div className="-ml-2 flex shrink-0 flex-wrap items-center gap-1 md:ml-0">
                                    <ActionButton
                                        size="icon"
                                        action={limitRoutes.move(params)}
                                        data={{ direction: 'subir' }}
                                        disabled={index === 0}
                                        aria-label={`Subir ${limit.name}`}
                                        title="Subir"
                                    >
                                        <ChevronUp />
                                    </ActionButton>
                                    <ActionButton
                                        size="icon"
                                        action={limitRoutes.move(params)}
                                        data={{ direction: 'bajar' }}
                                        disabled={index === items.length - 1}
                                        aria-label={`Bajar ${limit.name}`}
                                        title="Bajar"
                                    >
                                        <ChevronDown />
                                    </ActionButton>
                                    <EntityDialog
                                        trigger={
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Editar ${limit.name}`}
                                                title="Editar"
                                            >
                                                <Pencil />
                                            </Button>
                                        }
                                        title="Editar límite"
                                        submitLabel="Guardar cambios"
                                        form={limitRoutes.update.form(params)}
                                    >
                                        {(errors) => (
                                            <LimitFields
                                                values={limit}
                                                valueTypes={valueTypes}
                                                errors={errors}
                                            />
                                        )}
                                    </EntityDialog>
                                    <ConfirmAction
                                        trigger={
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Eliminar ${limit.name}`}
                                                title="Eliminar"
                                                className="text-destructive-foreground hover:bg-destructive/10"
                                            >
                                                <Trash2 />
                                            </Button>
                                        }
                                        title="Eliminar límite"
                                        description={`Se eliminará “${limit.name}” del producto y de sus planes en borrador. No se puede deshacer.`}
                                        confirmLabel="Eliminar límite"
                                        form={limitRoutes.destroy.form(params)}
                                        destructive
                                    />
                                </div>
                            )}
                        </li>
                    );
                })}
            </ol>
        </div>
    );
}

function LimitFields({
    values,
    valueTypes,
    errors,
}: {
    values?: ProductLimit;
    valueTypes: Option[];
    errors: Record<string, string>;
}) {
    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <FormField
                id="limit-name"
                label="Nombre"
                required
                error={errors.name}
                hint="Ej.: Usuarios máximos"
                className="sm:col-span-2"
            >
                <Input
                    id="limit-name"
                    name="name"
                    defaultValue={values?.name}
                    required
                    maxLength={80}
                    autoComplete="off"
                />
            </FormField>
            <FormField
                id="limit-type"
                label="Tipo de valor"
                required
                error={errors.value_type}
            >
                <Select
                    name="value_type"
                    defaultValue={values?.valueType ?? 'entero'}
                >
                    <SelectTrigger id="limit-type" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {valueTypes.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </FormField>
            <FormField
                id="limit-unit"
                label="Unidad de medida"
                required
                error={errors.unit}
                hint="Ej.: usuarios, GB, expedientes"
            >
                <Input
                    id="limit-unit"
                    name="unit"
                    defaultValue={values?.unit}
                    required
                    maxLength={40}
                    autoComplete="off"
                />
            </FormField>
            <FormField
                id="limit-description"
                label="Descripción"
                error={errors.description}
                className="sm:col-span-2"
            >
                <Input
                    id="limit-description"
                    name="description"
                    defaultValue={values?.description ?? ''}
                    maxLength={255}
                />
            </FormField>
            <div className="sm:col-span-2">
                <label className="flex items-center gap-2.5 text-sm">
                    <input
                        type="checkbox"
                        name="allows_unlimited"
                        value="1"
                        defaultChecked={values?.allowsUnlimited}
                        className="size-4 rounded border-input accent-primary"
                    />
                    Permitir que un plan lo ofrezca como ilimitado
                </label>
                {errors.allows_unlimited && (
                    <p className="mt-1.5 text-sm text-destructive-foreground">
                        {errors.allows_unlimited}
                    </p>
                )}
            </div>
        </div>
    );
}
