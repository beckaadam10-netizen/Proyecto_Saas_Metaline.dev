import type { ReactNode } from 'react';
import { useState } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { todayIsoDate } from '@/lib/format';
import { store, update } from '@/routes/infrastructure/servers';
import type { ServerDetail, ServerFormOptions } from '@/types';
import { OptionalSelect } from './optional-select';

const NO_SECRETS = 'Sin contraseñas, claves ni tokens.';

/**
 * Alta o edición de un servidor. El costo solo aparece para quien puede
 * verlo; el servidor ignora esos campos para los demás.
 */
export function ServerDialog({
    options,
    server,
    withCost,
    trigger,
}: {
    options: ServerFormOptions;
    server?: ServerDetail;
    withCost: boolean;
    trigger: ReactNode;
}) {
    const [mode, setMode] = useState(server?.mode ?? 'compartido');

    return (
        <EntityDialog
            trigger={trigger}
            title={server ? `Editar ${server.code}` : 'Nuevo servidor'}
            description="Solo se registra: el panel no se conecta con el servidor."
            submitLabel={server ? 'Guardar cambios' : 'Registrar servidor'}
            form={server ? update.form(server.id) : store.form()}
        >
            {(errors) => (
                <div className="min-w-0 space-y-6">
                    <DialogSection title="Servidor">
                        <FormField
                            id="name"
                            label="Nombre"
                            required
                            error={errors.name}
                            hint="Por ejemplo, vps-produccion-01."
                            className="sm:col-span-2"
                        >
                            <Input
                                id="name"
                                name="name"
                                defaultValue={server?.name}
                                maxLength={80}
                                required
                                autoComplete="off"
                            />
                        </FormField>
                        <FormField
                            id="type"
                            label="Tipo"
                            required
                            error={errors.type}
                        >
                            <OptionSelect
                                name="type"
                                items={options.types}
                                defaultValue={server?.type ?? 'vps'}
                            />
                        </FormField>
                        <FormField
                            id="mode"
                            label="Modalidad"
                            required
                            error={errors.mode}
                            hint={
                                mode === 'exclusivo'
                                    ? 'Todo el servidor para un cliente.'
                                    : 'Varias instalaciones aisladas.'
                            }
                        >
                            <OptionSelect
                                name="mode"
                                items={options.modes}
                                value={mode}
                                onValueChange={(next) =>
                                    setMode(next as typeof mode)
                                }
                            />
                        </FormField>
                        {mode === 'exclusivo' && (
                            <FormField
                                id="client_id"
                                label="Cliente"
                                required
                                error={errors.client_id}
                                className="sm:col-span-2"
                            >
                                <OptionalSelect
                                    name="client_id"
                                    items={options.clients}
                                    emptyLabel="Selecciona un cliente"
                                    defaultValue={server?.clientId}
                                />
                            </FormField>
                        )}
                    </DialogSection>

                    <DialogSection title="Proveedor y ubicación">
                        <FormField
                            id="provider_id"
                            label="Proveedor"
                            error={errors.provider_id}
                        >
                            <OptionalSelect
                                name="provider_id"
                                items={options.providers}
                                emptyLabel="Propio o sin proveedor"
                                defaultValue={server?.providerId}
                            />
                        </FormField>
                        <FormField
                            id="region"
                            label="Región"
                            error={errors.region}
                        >
                            <Input
                                id="region"
                                name="region"
                                placeholder="us-east-1, fra1…"
                                defaultValue={server?.region ?? ''}
                                maxLength={60}
                            />
                        </FormField>
                        <FormField
                            id="location"
                            label="Ubicación"
                            error={errors.location}
                        >
                            <Input
                                id="location"
                                name="location"
                                placeholder="Ciudad o centro de datos"
                                defaultValue={server?.location ?? ''}
                                maxLength={120}
                            />
                        </FormField>
                        <FormField
                            id="public_ip"
                            label="IP pública"
                            error={errors.public_ip}
                        >
                            <Input
                                id="public_ip"
                                name="public_ip"
                                placeholder="203.0.113.10"
                                defaultValue={server?.publicIp ?? ''}
                                maxLength={45}
                                autoComplete="off"
                                inputMode="decimal"
                            />
                        </FormField>
                    </DialogSection>

                    <DialogSection title="Recursos">
                        <FormField
                            id="operating_system"
                            label="Sistema operativo"
                            error={errors.operating_system}
                            className="sm:col-span-2"
                        >
                            <Input
                                id="operating_system"
                                name="operating_system"
                                placeholder="Ubuntu 24.04 LTS"
                                defaultValue={server?.operatingSystem ?? ''}
                                maxLength={80}
                            />
                        </FormField>
                        <FormField
                            id="cpu_cores"
                            label="CPU (núcleos)"
                            error={errors.cpu_cores}
                        >
                            <Input
                                id="cpu_cores"
                                name="cpu_cores"
                                type="number"
                                min="1"
                                step="1"
                                defaultValue={server?.cpuCores ?? ''}
                            />
                        </FormField>
                        <FormField
                            id="ram_gb"
                            label="RAM (GB)"
                            error={errors.ram_gb}
                        >
                            <Input
                                id="ram_gb"
                                name="ram_gb"
                                type="number"
                                min="0.25"
                                step="0.25"
                                defaultValue={server?.ramGb ?? ''}
                            />
                        </FormField>
                        <FormField
                            id="storage_gb"
                            label="Almacenamiento (GB)"
                            error={errors.storage_gb}
                        >
                            <Input
                                id="storage_gb"
                                name="storage_gb"
                                type="number"
                                min="1"
                                step="1"
                                defaultValue={server?.storageGb ?? ''}
                            />
                        </FormField>
                        <FormField
                            id="storage_type"
                            label="Tipo de almacenamiento"
                            error={errors.storage_type}
                        >
                            <OptionalSelect
                                name="storage_type"
                                items={options.storageTypes}
                                emptyLabel="Sin indicar"
                                defaultValue={server?.storageType}
                            />
                        </FormField>
                    </DialogSection>

                    <DialogSection title="Contrato">
                        <FormField
                            id="contracted_on"
                            label="Fecha de contratación"
                            error={errors.contracted_on}
                        >
                            <Input
                                id="contracted_on"
                                name="contracted_on"
                                type="date"
                                max={todayIsoDate()}
                                defaultValue={server?.contractedOn ?? ''}
                            />
                        </FormField>
                        <FormField
                            id="renews_on"
                            label="Próxima renovación"
                            error={errors.renews_on}
                        >
                            <Input
                                id="renews_on"
                                name="renews_on"
                                type="date"
                                defaultValue={server?.renewsOn ?? ''}
                            />
                        </FormField>
                        {withCost && (
                            <>
                                <FormField
                                    id="monthly_cost"
                                    label="Costo mensual"
                                    error={errors.monthly_cost}
                                >
                                    <Input
                                        id="monthly_cost"
                                        name="monthly_cost"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        inputMode="decimal"
                                        defaultValue={server?.monthlyCost ?? ''}
                                    />
                                </FormField>
                                <FormField
                                    id="currency"
                                    label="Moneda"
                                    error={errors.currency}
                                >
                                    <OptionSelect
                                        name="currency"
                                        items={options.currencies}
                                        defaultValue={server?.currency ?? 'USD'}
                                    />
                                </FormField>
                            </>
                        )}
                    </DialogSection>

                    <DialogSection title="Acceso y notas">
                        <FormField
                            id="secret_reference"
                            label="Dónde está el acceso"
                            error={errors.secret_reference}
                            hint={`Nombre del registro en el gestor de secretos, por ejemplo "Bitwarden › Servidores › vps-01". ${NO_SECRETS}`}
                            className="sm:col-span-2"
                        >
                            <Input
                                id="secret_reference"
                                name="secret_reference"
                                defaultValue={server?.secretReference ?? ''}
                                maxLength={150}
                                autoComplete="off"
                            />
                        </FormField>
                        <FormField
                            id="notes"
                            label="Observaciones"
                            error={errors.notes}
                            hint={NO_SECRETS}
                            className="sm:col-span-2"
                        >
                            <Textarea
                                id="notes"
                                name="notes"
                                defaultValue={server?.notes ?? ''}
                                rows={3}
                                maxLength={3000}
                            />
                        </FormField>
                    </DialogSection>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

/**
 * Grupo de campos dentro de un diálogo: el título va arriba y los campos
 * usan todo el ancho (FormSection es para páginas completas).
 */
function DialogSection({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <fieldset className="min-w-0 space-y-4 border-t border-border pt-5 first:border-t-0 first:pt-0">
            <legend className="float-left mb-4 w-full text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                {title}
            </legend>
            <div className="clear-both grid gap-5 sm:grid-cols-2">
                {children}
            </div>
        </fieldset>
    );
}
