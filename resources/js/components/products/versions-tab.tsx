import { Check, GitBranch, Pencil, Plus, Trash2 } from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { ActionButton } from '@/components/records/action-button';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, todayIsoDate } from '@/lib/format';
import versions from '@/routes/products/versions';
import type { ProductVersion } from '@/types';
import { Tag } from './product-badges';

/**
 * Historial de versiones del producto. Registrar una versión no despliega
 * nada: solo documenta qué se publicó y cuándo.
 */
export function VersionsTab({
    productId,
    items,
    canManage,
}: {
    productId: number;
    items: ProductVersion[];
    canManage: boolean;
}) {
    const addButton = canManage && (
        <EntityDialog
            trigger={
                <Button size="sm">
                    <Plus />
                    Registrar versión
                </Button>
            }
            title="Nueva versión"
            submitLabel="Registrar versión"
            form={versions.store.form(productId)}
        >
            {(errors) => (
                <div className="space-y-5">
                    <VersionFields errors={errors} />
                    <label className="flex items-center gap-2.5 text-sm">
                        <input
                            type="checkbox"
                            name="is_current"
                            value="1"
                            className="size-4 rounded border-input accent-primary"
                        />
                        Marcar como versión actual
                    </label>
                </div>
            )}
        </EntityDialog>
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={GitBranch}
                title="Sin versiones"
                text="Registra la primera versión publicada: quedará como la actual del producto."
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex justify-end">{addButton}</div>

            <ul className="divide-y divide-border rounded-xl border border-border bg-card">
                {items.map((version) => {
                    const params = { product: productId, version: version.id };

                    return (
                        <li
                            key={version.id}
                            className="flex flex-col gap-3 p-5 md:flex-row md:items-start md:justify-between"
                        >
                            <div className="min-w-0">
                                <p className="flex flex-wrap items-center gap-2">
                                    <span className="font-mono text-sm font-semibold">
                                        {version.number}
                                    </span>
                                    {version.isCurrent && (
                                        <Tag tone="accent">
                                            <Check className="size-3" />
                                            Actual
                                        </Tag>
                                    )}
                                    {!version.isReleased && (
                                        <Tag>
                                            {version.releasedAt
                                                ? 'Programada'
                                                : 'En preparación'}
                                        </Tag>
                                    )}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {version.releasedAt
                                        ? `${version.isReleased ? 'Publicada' : 'Prevista'} el ${formatDate(version.releasedAt)}`
                                        : 'Sin fecha de publicación'}
                                </p>
                                {version.notes && (
                                    <p className="mt-2 text-sm break-words whitespace-pre-line text-muted-foreground">
                                        {version.notes}
                                    </p>
                                )}
                            </div>

                            {canManage && (
                                <div className="-ml-3 flex shrink-0 flex-wrap gap-1 md:ml-0">
                                    {!version.isCurrent &&
                                        version.isReleased && (
                                            <ActionButton
                                                action={versions.current(
                                                    params,
                                                )}
                                            >
                                                <Check />
                                                Marcar como actual
                                            </ActionButton>
                                        )}
                                    <EntityDialog
                                        trigger={
                                            <Button variant="ghost" size="sm">
                                                <Pencil />
                                                Editar
                                            </Button>
                                        }
                                        title={`Editar versión ${version.number}`}
                                        submitLabel="Guardar cambios"
                                        form={versions.update.form(params)}
                                    >
                                        {(errors) => (
                                            <VersionFields
                                                values={version}
                                                errors={errors}
                                            />
                                        )}
                                    </EntityDialog>
                                    {!version.isCurrent && (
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
                                            title="Eliminar versión"
                                            description={`Se eliminará la versión ${version.number} del registro. No se puede deshacer.`}
                                            confirmLabel="Eliminar versión"
                                            form={versions.destroy.form(params)}
                                            destructive
                                        />
                                    )}
                                </div>
                            )}
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}

function VersionFields({
    values,
    errors,
}: {
    values?: ProductVersion;
    errors: Record<string, string>;
}) {
    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <FormField
                id="version-number"
                label="Número de versión"
                required
                error={errors.number}
                hint="Ej.: 1.0.0 o 1.0.0-beta.1"
            >
                <Input
                    id="version-number"
                    name="number"
                    defaultValue={values?.number}
                    required
                    maxLength={40}
                    autoComplete="off"
                    className="font-mono"
                />
            </FormField>
            <FormField
                id="version-released"
                label="Fecha de publicación"
                error={errors.released_at}
                hint="Déjala vacía si está en preparación."
            >
                <Input
                    id="version-released"
                    name="released_at"
                    type="date"
                    defaultValue={
                        values ? (values.releasedAt ?? '') : todayIsoDate()
                    }
                />
            </FormField>
            <FormField
                id="version-notes"
                label="Notas de la versión"
                error={errors.notes}
                className="sm:col-span-2"
            >
                <Textarea
                    id="version-notes"
                    name="notes"
                    defaultValue={values?.notes ?? ''}
                    rows={5}
                    maxLength={5000}
                />
            </FormField>
        </div>
    );
}
