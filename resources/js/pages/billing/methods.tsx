import { Head } from '@inertiajs/react';
import { Pencil, Plus, Wallet } from 'lucide-react';
import type { ReactNode } from 'react';
import { BillingNav } from '@/components/billing/billing-nav';
import { ActionButton } from '@/components/records/action-button';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { PageHeader } from '@/components/records/page-header';
import { RecordError } from '@/components/records/record-error';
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
import { cn } from '@/lib/utils';
import { index as billing } from '@/routes/billing';
import {
    defaults,
    index,
    store,
    toggle,
    update,
} from '@/routes/billing/methods';
import type { Option, PaymentMethod } from '@/types';

type Props = {
    methods: PaymentMethod[];
    types: Option[];
    can: { manage: boolean };
};

export default function BillingMethods({ methods, types, can }: Props) {
    const createButton = (
        <MethodDialog
            types={types}
            trigger={
                <Button>
                    <Plus />
                    Nuevo método
                </Button>
            }
        />
    );

    return (
        <>
            <Head title="Métodos de pago" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pagos y facturación"
                    title="Métodos de pago"
                    description="Las formas en que tus clientes te pagan. Uno desactivado ya no se puede elegir, pero se conserva en los pagos anteriores."
                    actions={can.manage && methods.length > 0 && createButton}
                />
                <BillingNav />

                {methods.length === 0 ? (
                    <TabEmptyState
                        icon={Wallet}
                        title="Aún no hay métodos de pago"
                        text={
                            can.manage
                                ? 'Hace falta al menos uno para registrar pagos. Puedes empezar con los habituales y editarlos después.'
                                : 'Un administrador debe crear al menos uno para poder registrar pagos.'
                        }
                        action={
                            can.manage && (
                                <div className="flex flex-wrap justify-center gap-2">
                                    <ActionButton
                                        variant="outline"
                                        size="default"
                                        action={defaults()}
                                    >
                                        Crear los métodos habituales
                                    </ActionButton>
                                    {createButton}
                                </div>
                            )
                        }
                    />
                ) : (
                    <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                        {methods.map((method) => (
                            <li
                                key={method.id}
                                className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div
                                    className={cn(
                                        'min-w-0',
                                        !method.isActive && 'opacity-60',
                                    )}
                                >
                                    <p className="text-sm font-medium">
                                        {method.name}
                                        {!method.isActive && (
                                            <span className="ml-2 text-xs font-normal text-muted-foreground">
                                                Desactivado
                                            </span>
                                        )}
                                    </p>
                                    <p className="mt-0.5 text-xs break-words text-muted-foreground">
                                        {[
                                            method.typeLabel,
                                            method.bankName,
                                            method.accountAlias,
                                            method.accountLast4 &&
                                                `termina en ${method.accountLast4}`,
                                            method.requiresReference &&
                                                'exige referencia',
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                    {method.notes && (
                                        <p className="mt-1 text-xs break-words text-muted-foreground">
                                            {method.notes}
                                        </p>
                                    )}
                                </div>
                                {can.manage && (
                                    <div className="flex shrink-0 gap-1">
                                        <MethodDialog
                                            types={types}
                                            method={method}
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    aria-label={`Editar ${method.name}`}
                                                >
                                                    <Pencil />
                                                    Editar
                                                </Button>
                                            }
                                        />
                                        <ActionButton
                                            action={toggle(method.id)}
                                            data={{
                                                is_active: !method.isActive,
                                            }}
                                            aria-label={`${method.isActive ? 'Desactivar' : 'Activar'} ${method.name}`}
                                        >
                                            {method.isActive
                                                ? 'Desactivar'
                                                : 'Activar'}
                                        </ActionButton>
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

function MethodDialog({
    trigger,
    types,
    method,
}: {
    trigger: ReactNode;
    types: Option[];
    method?: PaymentMethod;
}) {
    return (
        <EntityDialog
            trigger={trigger}
            title={method ? 'Editar método de pago' : 'Nuevo método de pago'}
            description="No guardes números de cuenta ni de tarjeta completos: basta un nombre y los últimos 4 dígitos."
            submitLabel={method ? 'Guardar cambios' : 'Crear método'}
            form={method ? update.form(method.id) : store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Nombre"
                        required
                        error={errors.name}
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={method?.name}
                            maxLength={80}
                            required
                        />
                    </FormField>
                    <FormField
                        id="type"
                        label="Tipo"
                        required
                        error={errors.type}
                    >
                        <Select name="type" defaultValue={method?.type}>
                            <SelectTrigger id="type" className="w-full">
                                <SelectValue placeholder="Selecciona un tipo" />
                            </SelectTrigger>
                            <SelectContent>
                                {types.map((type) => (
                                    <SelectItem
                                        key={type.value}
                                        value={type.value}
                                    >
                                        {type.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField
                        id="bank_name"
                        label="Banco"
                        error={errors.bank_name}
                    >
                        <Input
                            id="bank_name"
                            name="bank_name"
                            defaultValue={method?.bankName ?? ''}
                            maxLength={80}
                        />
                    </FormField>
                    <FormField
                        id="account_last4"
                        label="Últimos 4 dígitos"
                        error={errors.account_last4}
                    >
                        <Input
                            id="account_last4"
                            name="account_last4"
                            defaultValue={method?.accountLast4 ?? ''}
                            inputMode="numeric"
                            maxLength={4}
                        />
                    </FormField>
                    <FormField
                        id="account_alias"
                        label="Alias de la cuenta"
                        error={errors.account_alias}
                        className="sm:col-span-2"
                        hint="Para reconocerla, por ejemplo: cuenta corriente principal."
                    >
                        <Input
                            id="account_alias"
                            name="account_alias"
                            defaultValue={method?.accountAlias ?? ''}
                            maxLength={80}
                        />
                    </FormField>
                    <FormField
                        id="notes"
                        label="Notas"
                        error={errors.notes}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="notes"
                            name="notes"
                            defaultValue={method?.notes ?? ''}
                            maxLength={255}
                        />
                    </FormField>
                    <label className="flex items-start gap-2.5 text-sm sm:col-span-2">
                        <input
                            type="checkbox"
                            name="requires_reference"
                            value="1"
                            defaultChecked={method?.requiresReference}
                            className="mt-0.5 size-4 rounded border-input accent-primary"
                        />
                        <span>
                            Exigir número de operación o referencia
                            <span className="block text-xs text-muted-foreground">
                                Evita registrar dos veces el mismo depósito o
                                transferencia.
                            </span>
                        </span>
                    </label>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

BillingMethods.layout = {
    breadcrumbs: [
        { title: 'Pagos y facturación', href: billing() },
        { title: 'Métodos de pago', href: index() },
    ],
};
