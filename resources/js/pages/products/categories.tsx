import { Head } from '@inertiajs/react';
import { Pencil, Plus, Power, PowerOff, Tags, Trash2 } from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { Tag } from '@/components/products/product-badges';
import { ActionButton } from '@/components/records/action-button';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as productsIndex } from '@/routes/products';
import categoryRoutes from '@/routes/products/categories';
import type { ProductCategory } from '@/types';

export default function ProductCategories({
    categories,
    can,
}: {
    categories: ProductCategory[];
    can: { manage: boolean };
}) {
    const addButton = can.manage && (
        <EntityDialog
            trigger={
                <Button>
                    <Plus />
                    Nueva categoría
                </Button>
            }
            title="Nueva categoría"
            submitLabel="Crear categoría"
            form={categoryRoutes.store.form()}
        >
            {(errors) => <CategoryFields errors={errors} />}
        </EntityDialog>
    );

    return (
        <>
            <Head title="Categorías de productos" />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Productos SaaS"
                    title="Categorías"
                    description="Agrupan los productos del catálogo. Una categoría con productos se desactiva, no se elimina."
                    actions={categories.length > 0 && addButton}
                />

                {categories.length === 0 ? (
                    <TabEmptyState
                        icon={Tags}
                        title="Sin categorías"
                        text="Crea la primera para poder clasificar y activar productos."
                        action={addButton}
                    />
                ) : (
                    <ul className="divide-y divide-border rounded-xl border border-border bg-card">
                        {categories.map((category) => (
                            <li
                                key={category.id}
                                className="flex flex-col gap-3 p-5 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div className="min-w-0">
                                    <p className="flex flex-wrap items-center gap-2 text-sm font-medium">
                                        {category.name}
                                        {!category.isActive && (
                                            <Tag>Inactiva</Tag>
                                        )}
                                    </p>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        <span className="font-mono">
                                            {category.slug}
                                        </span>
                                        {' · '}
                                        {category.productsCount === 1
                                            ? '1 producto'
                                            : `${category.productsCount} productos`}
                                    </p>
                                    {category.description && (
                                        <p className="mt-1.5 text-sm text-muted-foreground">
                                            {category.description}
                                        </p>
                                    )}
                                </div>

                                {can.manage && (
                                    <div className="-ml-3 flex shrink-0 flex-wrap gap-1 sm:ml-0">
                                        <EntityDialog
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                >
                                                    <Pencil />
                                                    Editar
                                                </Button>
                                            }
                                            title="Editar categoría"
                                            submitLabel="Guardar cambios"
                                            form={categoryRoutes.update.form(
                                                category.id,
                                            )}
                                        >
                                            {(errors) => (
                                                <CategoryFields
                                                    values={category}
                                                    errors={errors}
                                                />
                                            )}
                                        </EntityDialog>
                                        <ActionButton
                                            action={categoryRoutes.update(
                                                category.id,
                                            )}
                                            data={{
                                                name: category.name,
                                                description:
                                                    category.description,
                                                is_active: !category.isActive,
                                            }}
                                        >
                                            {category.isActive ? (
                                                <PowerOff />
                                            ) : (
                                                <Power />
                                            )}
                                            {category.isActive
                                                ? 'Desactivar'
                                                : 'Activar'}
                                        </ActionButton>
                                        {category.productsCount === 0 && (
                                            <ConfirmAction
                                                trigger={
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        className="text-destructive-foreground hover:bg-destructive/10"
                                                    >
                                                        <Trash2 />
                                                        Eliminar
                                                    </Button>
                                                }
                                                title="Eliminar categoría"
                                                description={`Se eliminará “${category.name}”. No se puede deshacer.`}
                                                confirmLabel="Eliminar categoría"
                                                form={categoryRoutes.destroy.form(
                                                    category.id,
                                                )}
                                                destructive
                                            />
                                        )}
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

function CategoryFields({
    values,
    errors,
}: {
    values?: ProductCategory;
    errors: Record<string, string>;
}) {
    return (
        <div className="space-y-5">
            <FormField
                id="category-name"
                label="Nombre"
                required
                error={errors.name}
            >
                <Input
                    id="category-name"
                    name="name"
                    defaultValue={values?.name}
                    required
                    maxLength={80}
                    autoComplete="off"
                />
            </FormField>
            <FormField
                id="category-description"
                label="Descripción"
                error={errors.description}
            >
                <Input
                    id="category-description"
                    name="description"
                    defaultValue={values?.description ?? ''}
                    maxLength={255}
                />
            </FormField>
        </div>
    );
}

ProductCategories.layout = {
    breadcrumbs: [
        { title: 'Productos SaaS', href: productsIndex() },
        { title: 'Categorías', href: categoryRoutes.index() },
    ],
};
