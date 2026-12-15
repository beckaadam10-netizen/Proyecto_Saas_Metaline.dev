import {
    Blocks,
    ChevronDown,
    ChevronUp,
    Pencil,
    Plus,
    Power,
    PowerOff,
    Trash2,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { ActionButton } from '@/components/records/action-button';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import featureRoutes from '@/routes/products/features';
import moduleRoutes from '@/routes/products/modules';
import type { ProductFeature, ProductModule } from '@/types';
import { Tag } from './product-badges';

type Props = {
    productId: number;
    items: ProductModule[];
    canManage: boolean;
    /** Eliminar solo está permitido mientras el producto es un borrador. */
    canDelete: boolean;
};

/**
 * Módulos del producto y sus funcionalidades: alta, edición, orden,
 * activación y, en Borrador, eliminación.
 */
export function ModulesTab({ productId, items, canManage, canDelete }: Props) {
    const addButton = canManage && (
        <EntityDialog
            trigger={
                <Button size="sm">
                    <Plus />
                    Agregar módulo
                </Button>
            }
            title="Nuevo módulo"
            submitLabel="Agregar módulo"
            form={moduleRoutes.store.form(productId)}
        >
            {(errors) => (
                <ItemFields prefix="module" maxLength={80} errors={errors} />
            )}
        </EntityDialog>
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Blocks}
                title="Sin módulos"
                text="Agrega las áreas que componen el producto y, dentro de cada una, sus funcionalidades."
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">
                    {canManage && !canDelete
                        ? 'El producto ya fue publicado: los módulos se desactivan, no se eliminan.'
                        : 'El orden se usará al mostrar el producto.'}
                </p>
                {addButton}
            </div>

            <ol className="space-y-4">
                {items.map((module, index) => {
                    const params = { product: productId, module: module.id };

                    return (
                        <li
                            key={module.id}
                            className="overflow-hidden rounded-xl border border-border bg-card"
                        >
                            <div className="flex flex-col gap-3 p-5 lg:flex-row lg:items-start lg:justify-between">
                                <ItemText item={module} strong />
                                {canManage && (
                                    <ItemActions
                                        item={module}
                                        noun="módulo"
                                        isFirst={index === 0}
                                        isLast={index === items.length - 1}
                                        toggle={moduleRoutes.toggle(params)}
                                        move={moduleRoutes.move(params)}
                                        updateForm={moduleRoutes.update.form(
                                            params,
                                        )}
                                        destroyForm={
                                            canDelete
                                                ? moduleRoutes.destroy.form(
                                                      params,
                                                  )
                                                : undefined
                                        }
                                        destroyText={
                                            module.features.length > 0
                                                ? `Se eliminará “${module.name}” con sus ${module.features.length} funcionalidades. No se puede deshacer.`
                                                : `Se eliminará “${module.name}”. No se puede deshacer.`
                                        }
                                        prefix="module"
                                        maxLength={80}
                                    />
                                )}
                            </div>

                            <div className="border-t border-border bg-muted/30 px-5 py-3">
                                {module.features.length === 0 ? (
                                    <p className="py-1 text-sm text-muted-foreground">
                                        Sin funcionalidades.
                                    </p>
                                ) : (
                                    <ol className="divide-y divide-border">
                                        {module.features.map(
                                            (feature, featureIndex) => {
                                                const featureParams = {
                                                    ...params,
                                                    feature: feature.id,
                                                };

                                                return (
                                                    <li
                                                        key={feature.id}
                                                        className="flex flex-col gap-2 py-3 lg:flex-row lg:items-start lg:justify-between"
                                                    >
                                                        <ItemText
                                                            item={feature}
                                                        />
                                                        {canManage && (
                                                            <ItemActions
                                                                item={feature}
                                                                noun="funcionalidad"
                                                                isFirst={
                                                                    featureIndex ===
                                                                    0
                                                                }
                                                                isLast={
                                                                    featureIndex ===
                                                                    module
                                                                        .features
                                                                        .length -
                                                                        1
                                                                }
                                                                toggle={featureRoutes.toggle(
                                                                    featureParams,
                                                                )}
                                                                move={featureRoutes.move(
                                                                    featureParams,
                                                                )}
                                                                updateForm={featureRoutes.update.form(
                                                                    featureParams,
                                                                )}
                                                                destroyForm={
                                                                    canDelete
                                                                        ? featureRoutes.destroy.form(
                                                                              featureParams,
                                                                          )
                                                                        : undefined
                                                                }
                                                                destroyText={`Se eliminará “${feature.name}”. No se puede deshacer.`}
                                                                prefix="feature"
                                                                maxLength={120}
                                                            />
                                                        )}
                                                    </li>
                                                );
                                            },
                                        )}
                                    </ol>
                                )}

                                {canManage && (
                                    <div className="pt-2">
                                        <EntityDialog
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    className="-ml-3"
                                                >
                                                    <Plus />
                                                    Agregar funcionalidad
                                                </Button>
                                            }
                                            title="Nueva funcionalidad"
                                            description={`Módulo: ${module.name}`}
                                            submitLabel="Agregar funcionalidad"
                                            form={featureRoutes.store.form(
                                                params,
                                            )}
                                        >
                                            {(errors) => (
                                                <ItemFields
                                                    prefix="feature"
                                                    maxLength={120}
                                                    errors={errors}
                                                />
                                            )}
                                        </EntityDialog>
                                    </div>
                                )}
                            </div>
                        </li>
                    );
                })}
            </ol>
        </div>
    );
}

function ItemText({
    item,
    strong = false,
}: {
    item: ProductFeature;
    strong?: boolean;
}) {
    return (
        <div className={cn('min-w-0', !item.isActive && 'opacity-70')}>
            <p className="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span className={cn('text-sm', strong ? 'font-semibold' : '')}>
                    {item.name}
                </span>
                {!item.isActive && <Tag>Inactivo</Tag>}
            </p>
            <p className="mt-0.5 font-mono text-[11px] break-all text-muted-foreground">
                {item.key}
            </p>
            {item.description && (
                <p className="mt-1.5 text-sm text-muted-foreground">
                    {item.description}
                </p>
            )}
        </div>
    );
}

function ItemActions({
    item,
    noun,
    isFirst,
    isLast,
    toggle,
    move,
    updateForm,
    destroyForm,
    destroyText,
    prefix,
    maxLength,
}: {
    item: ProductFeature;
    noun: 'módulo' | 'funcionalidad';
    isFirst: boolean;
    isLast: boolean;
    toggle: { url: string; method: 'patch' };
    move: { url: string; method: 'patch' };
    updateForm: { action: string; method: 'post' };
    destroyForm?: { action: string; method: 'post' };
    destroyText: ReactNode;
    prefix: string;
    maxLength: number;
}) {
    const toggleLabel = item.isActive ? 'Desactivar' : 'Activar';

    return (
        <div className="-ml-2 flex shrink-0 flex-wrap items-center gap-1 lg:ml-0">
            <ActionButton
                size="icon"
                action={move}
                data={{ direction: 'subir' }}
                disabled={isFirst}
                aria-label={`Subir ${item.name}`}
                title="Subir"
            >
                <ChevronUp />
            </ActionButton>
            <ActionButton
                size="icon"
                action={move}
                data={{ direction: 'bajar' }}
                disabled={isLast}
                aria-label={`Bajar ${item.name}`}
                title="Bajar"
            >
                <ChevronDown />
            </ActionButton>
            <EntityDialog
                trigger={
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={`Editar ${item.name}`}
                        title="Editar"
                    >
                        <Pencil />
                    </Button>
                }
                title={`Editar ${noun}`}
                submitLabel="Guardar cambios"
                form={updateForm}
            >
                {(errors) => (
                    <ItemFields
                        prefix={prefix}
                        maxLength={maxLength}
                        values={item}
                        errors={errors}
                    />
                )}
            </EntityDialog>
            <ActionButton
                size="icon"
                action={toggle}
                data={{ is_active: !item.isActive }}
                aria-label={`${toggleLabel} ${item.name}`}
                title={toggleLabel}
            >
                {item.isActive ? <PowerOff /> : <Power />}
            </ActionButton>
            {destroyForm && (
                <ConfirmAction
                    trigger={
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={`Eliminar ${item.name}`}
                            title="Eliminar"
                            className="text-destructive-foreground hover:bg-destructive/10"
                        >
                            <Trash2 />
                        </Button>
                    }
                    title={`Eliminar ${noun}`}
                    description={destroyText}
                    confirmLabel="Eliminar"
                    form={destroyForm}
                    destructive
                />
            )}
        </div>
    );
}

function ItemFields({
    prefix,
    maxLength,
    values,
    errors,
}: {
    prefix: string;
    maxLength: number;
    values?: ProductFeature;
    errors: Record<string, string>;
}) {
    return (
        <div className="space-y-5">
            <FormField
                id={`${prefix}-name`}
                label="Nombre"
                required
                error={errors.name}
            >
                <Input
                    id={`${prefix}-name`}
                    name="name"
                    defaultValue={values?.name}
                    required
                    maxLength={maxLength}
                    autoComplete="off"
                />
            </FormField>
            <FormField
                id={`${prefix}-description`}
                label="Descripción"
                error={errors.description}
            >
                <Textarea
                    id={`${prefix}-description`}
                    name="description"
                    defaultValue={values?.description ?? ''}
                    rows={3}
                    maxLength={500}
                />
            </FormField>
        </div>
    );
}
