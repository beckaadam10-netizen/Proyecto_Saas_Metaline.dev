import { Globe, Pencil, Plus, Star, Trash2 } from 'lucide-react';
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
import domains from '@/routes/products/domains';
import type { Option, ProductDomain } from '@/types';
import { Tag } from './product-badges';

/**
 * Dominios asociados al producto. Es solo un registro: no modifica DNS ni
 * certificados.
 */
export function DomainsTab({
    productId,
    items,
    environments,
    canManage,
}: {
    productId: number;
    items: ProductDomain[];
    environments: Option[];
    canManage: boolean;
}) {
    const addButton = canManage && (
        <EntityDialog
            trigger={
                <Button size="sm">
                    <Plus />
                    Agregar dominio
                </Button>
            }
            title="Nuevo dominio"
            description="Se registra en el catálogo. No configura DNS ni certificados."
            submitLabel="Agregar dominio"
            form={domains.store.form(productId)}
            showPrimaryToggle={items.length > 0}
        >
            {(errors) => (
                <DomainFields environments={environments} errors={errors} />
            )}
        </EntityDialog>
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Globe}
                title="Sin dominios"
                text="Registra los dominios en los que se ofrece el producto. El primero quedará como principal."
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex justify-end">{addButton}</div>

            <ul className="divide-y divide-border rounded-xl border border-border bg-card">
                {items.map((domain) => {
                    const params = { product: productId, domain: domain.id };

                    return (
                        <li
                            key={domain.id}
                            className="flex flex-col gap-3 p-5 md:flex-row md:items-start md:justify-between"
                        >
                            <div className="min-w-0">
                                <p className="flex flex-wrap items-center gap-2">
                                    <span className="font-mono text-sm font-medium break-all">
                                        {domain.domain}
                                    </span>
                                    {domain.isPrimary && (
                                        <Tag tone="accent">
                                            <Star className="size-3" />
                                            Principal
                                        </Tag>
                                    )}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {domain.environmentLabel}
                                    {domain.notes && ` · ${domain.notes}`}
                                </p>
                            </div>

                            {canManage && (
                                <div className="-ml-3 flex shrink-0 flex-wrap gap-1 md:ml-0">
                                    {!domain.isPrimary && (
                                        <ActionButton
                                            action={domains.primary(params)}
                                        >
                                            <Star />
                                            Hacer principal
                                        </ActionButton>
                                    )}
                                    <EntityDialog
                                        trigger={
                                            <Button variant="ghost" size="sm">
                                                <Pencil />
                                                Editar
                                            </Button>
                                        }
                                        title="Editar dominio"
                                        submitLabel="Guardar cambios"
                                        form={domains.update.form(params)}
                                    >
                                        {(errors) => (
                                            <DomainFields
                                                values={domain}
                                                environments={environments}
                                                errors={errors}
                                            />
                                        )}
                                    </EntityDialog>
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
                                        title="Eliminar dominio"
                                        description={
                                            domain.isPrimary && items.length > 1
                                                ? `${domain.domain} es el principal: otro dominio pasará a serlo.`
                                                : `${domain.domain} dejará de estar asociado al producto.`
                                        }
                                        confirmLabel="Eliminar dominio"
                                        form={domains.destroy.form(params)}
                                        destructive
                                    />
                                </div>
                            )}
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}

function DomainFields({
    values,
    environments,
    errors,
}: {
    values?: ProductDomain;
    environments: Option[];
    errors: Record<string, string>;
}) {
    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <FormField
                id="domain-name"
                label="Dominio"
                required
                error={errors.domain}
                hint="Ej.: app.ejemplo.com o *.ejemplo.com"
            >
                <Input
                    id="domain-name"
                    name="domain"
                    defaultValue={values?.domain}
                    required
                    maxLength={253}
                    autoComplete="off"
                    spellCheck={false}
                    className="font-mono"
                />
            </FormField>
            <FormField
                id="domain-environment"
                label="Uso"
                required
                error={errors.environment}
            >
                <Select
                    name="environment"
                    defaultValue={values?.environment ?? 'produccion'}
                >
                    <SelectTrigger id="domain-environment" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {environments.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </FormField>
            <FormField
                id="domain-notes"
                label="Notas"
                error={errors.notes}
                className="sm:col-span-2"
            >
                <Input
                    id="domain-notes"
                    name="notes"
                    defaultValue={values?.notes ?? ''}
                    maxLength={255}
                />
            </FormField>
        </div>
    );
}
