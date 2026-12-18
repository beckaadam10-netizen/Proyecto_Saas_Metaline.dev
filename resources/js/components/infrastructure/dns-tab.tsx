import { ListTree, Pencil, Plus, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { destroy, store, update } from '@/routes/infrastructure/domains/dns';
import type { DnsRecord, Option } from '@/types';

const WITH_PRIORITY = ['MX', 'SRV'];
const HEADER = 'px-4 py-2.5 font-medium';

/** DNS anotado: cómo está configurado, sin tocar el DNS real. */
export function DnsTab({
    domainId,
    items,
    types,
}: {
    domainId: number;
    items: DnsRecord[];
    /** null si el usuario no puede modificarlo. */
    types: Option[] | null;
}) {
    const addButton = types && (
        <DnsDialog
            domainId={domainId}
            types={types}
            trigger={
                <Button size="sm">
                    <Plus />
                    Anotar registro
                </Button>
            }
        />
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={ListTree}
                title="Sin registros DNS anotados"
                text="Anota cómo está configurado el DNS. Cambiarlo aquí no cambia nada en el proveedor."
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">
                    Es una copia anotada a mano: cambiarla aquí no cambia el DNS
                    real.
                </p>
                {addButton}
            </div>
            <div className="overflow-x-auto rounded-xl border border-border bg-card">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b border-border text-left text-xs text-muted-foreground">
                            <th scope="col" className={HEADER}>
                                Tipo
                            </th>
                            <th scope="col" className={HEADER}>
                                Nombre
                            </th>
                            <th scope="col" className={HEADER}>
                                Valor
                            </th>
                            <th
                                scope="col"
                                className={`hidden text-right sm:table-cell ${HEADER}`}
                            >
                                TTL
                            </th>
                            {types && (
                                <th scope="col" className={HEADER}>
                                    <span className="sr-only">Acciones</span>
                                </th>
                            )}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-border">
                        {items.map((item) => (
                            <tr key={item.id}>
                                <td className="px-4 py-3 font-mono text-xs font-medium">
                                    {item.type}
                                </td>
                                <td className="px-4 py-3 font-mono text-xs break-all">
                                    {item.host}
                                </td>
                                <td className="px-4 py-3">
                                    <span className="font-mono text-xs break-all">
                                        {item.priority !== null &&
                                            `${item.priority} `}
                                        {item.value}
                                    </span>
                                    {item.notes && (
                                        <span className="mt-0.5 block text-xs text-muted-foreground">
                                            {item.notes}
                                        </span>
                                    )}
                                </td>
                                <td className="hidden px-4 py-3 text-right text-xs tabular-nums sm:table-cell">
                                    {item.ttl ?? '—'}
                                </td>
                                {types && (
                                    <td className="px-4 py-3">
                                        <div className="flex justify-end gap-1">
                                            <DnsDialog
                                                domainId={domainId}
                                                types={types}
                                                record={item}
                                                trigger={
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        aria-label={`Editar ${item.type} ${item.host}`}
                                                    >
                                                        <Pencil />
                                                    </Button>
                                                }
                                            />
                                            <ConfirmAction
                                                trigger={
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        aria-label={`Quitar ${item.type} ${item.host}`}
                                                    >
                                                        <Trash2 />
                                                    </Button>
                                                }
                                                title="Quitar registro anotado"
                                                description="Se quita de esta lista y queda en el historial. El DNS real no cambia."
                                                confirmLabel="Quitar"
                                                form={destroy.form({
                                                    domain: domainId,
                                                    dnsRecord: item.id,
                                                })}
                                                destructive
                                            />
                                        </div>
                                    </td>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

function DnsDialog({
    domainId,
    types,
    record,
    trigger,
}: {
    domainId: number;
    types: Option[];
    record?: DnsRecord;
    trigger: ReactNode;
}) {
    const [type, setType] = useState(record?.type ?? 'A');

    return (
        <EntityDialog
            trigger={trigger}
            title={record ? 'Editar registro anotado' : 'Anotar registro DNS'}
            description="Escríbelo tal como está en el proveedor."
            submitLabel={record ? 'Guardar cambios' : 'Anotar'}
            form={
                record
                    ? update.form({ domain: domainId, dnsRecord: record.id })
                    : store.form(domainId)
            }
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="type"
                        label="Tipo"
                        required
                        error={errors.type}
                    >
                        <OptionSelect
                            name="type"
                            items={types}
                            value={type}
                            onValueChange={setType}
                        />
                    </FormField>
                    <FormField
                        id="host"
                        label="Nombre"
                        required
                        error={errors.host}
                        hint="@ para el dominio; o www, mail…"
                    >
                        <Input
                            id="host"
                            name="host"
                            defaultValue={record?.host ?? '@'}
                            maxLength={253}
                            required
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="value"
                        label="Valor"
                        required
                        error={errors.value}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="value"
                            name="value"
                            defaultValue={record?.value}
                            maxLength={1000}
                            required
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="ttl"
                        label="TTL (segundos)"
                        error={errors.ttl}
                    >
                        <Input
                            id="ttl"
                            name="ttl"
                            type="number"
                            min="1"
                            defaultValue={record?.ttl ?? ''}
                        />
                    </FormField>
                    {WITH_PRIORITY.includes(type) && (
                        <FormField
                            id="priority"
                            label="Prioridad"
                            required
                            error={errors.priority}
                        >
                            <Input
                                id="priority"
                                name="priority"
                                type="number"
                                min="0"
                                defaultValue={record?.priority ?? 10}
                                required
                            />
                        </FormField>
                    )}
                    <FormField
                        id="dns_notes"
                        label="Nota"
                        error={errors.notes}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="dns_notes"
                            name="notes"
                            defaultValue={record?.notes ?? ''}
                            maxLength={255}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}
