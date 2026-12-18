import type { ReactNode } from 'react';
import { useState } from 'react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import { RecordError } from '@/components/records/record-error';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { todayIsoDate } from '@/lib/format';
import { store, update } from '@/routes/infrastructure/domains';
import type { DomainDetail, DomainFormOptions, DomainKind } from '@/types';
import { OptionalSelect } from './optional-select';

/**
 * Alta o edición de un dominio. Un subdominio hereda el registro y el
 * vencimiento de su dominio. Con parentId se agrega un subdominio de él.
 */
export function DomainDialog({
    options,
    domain,
    parentId,
    trigger,
}: {
    options: DomainFormOptions;
    domain?: DomainDetail;
    parentId?: number;
    trigger: ReactNode;
}) {
    const [kind, setKind] = useState<DomainKind>(
        domain?.kind ?? (parentId ? 'subdominio' : 'dominio'),
    );
    const [clientId, setClientId] = useState<string | null>(
        domain?.clientId ? String(domain.clientId) : null,
    );
    // Sin cliente elegido se ven todas: la instalación dice de quién es.
    const installations = options.installations.filter(
        (item) => clientId === null || item.clientId === Number(clientId),
    );

    return (
        <EntityDialog
            trigger={trigger}
            title={domain ? `Editar ${domain.name}` : 'Registrar dominio'}
            description="Solo se anota: no cambia nada en el registrador ni en el DNS."
            submitLabel={domain ? 'Guardar cambios' : 'Registrar'}
            form={domain ? update.form(domain.id) : store.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    {!domain && (
                        <>
                            <FormField
                                id="kind"
                                label="Tipo"
                                required
                                error={errors.kind}
                            >
                                <OptionSelect
                                    name="kind"
                                    items={options.kinds}
                                    value={kind}
                                    onValueChange={(next) =>
                                        setKind(next as DomainKind)
                                    }
                                />
                            </FormField>
                            {kind === 'subdominio' && (
                                <FormField
                                    id="parent_id"
                                    label="Cuelga de"
                                    required
                                    error={errors.parent_id}
                                    hint={
                                        options.parents.length === 0
                                            ? 'Registra primero el dominio.'
                                            : undefined
                                    }
                                >
                                    <OptionalSelect
                                        name="parent_id"
                                        items={options.parents}
                                        emptyLabel="Selecciona un dominio"
                                        defaultValue={parentId}
                                    />
                                </FormField>
                            )}
                            <FormField
                                id="name"
                                label={
                                    kind === 'subdominio'
                                        ? 'Subdominio completo'
                                        : 'Dominio'
                                }
                                required
                                error={errors.name}
                                hint={
                                    kind === 'subdominio'
                                        ? 'Por ejemplo, vidal.metaline.dev'
                                        : 'Por ejemplo, metaline.dev'
                                }
                                className="sm:col-span-2"
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    maxLength={253}
                                    required
                                    autoComplete="off"
                                />
                            </FormField>
                        </>
                    )}
                    <FormField
                        id="client_id"
                        label="Cliente"
                        error={errors.client_id}
                    >
                        <OptionalSelect
                            name="client_id"
                            items={options.clients}
                            emptyLabel="Propio de Metaline"
                            defaultValue={domain?.clientId}
                            onChange={setClientId}
                        />
                    </FormField>
                    <FormField
                        id="installation_id"
                        label="Instalación"
                        error={errors.installation_id}
                    >
                        <OptionalSelect
                            key={clientId}
                            name="installation_id"
                            items={installations}
                            emptyLabel="Sin instalación"
                            defaultValue={
                                installations.some(
                                    (item) =>
                                        Number(item.value) ===
                                        domain?.installationId,
                                )
                                    ? domain?.installationId
                                    : null
                            }
                        />
                    </FormField>
                    <FormField
                        id="server_id"
                        label="Servidor"
                        error={errors.server_id}
                        className="sm:col-span-2"
                    >
                        <OptionalSelect
                            name="server_id"
                            items={options.servers}
                            emptyLabel="Sin indicar"
                            defaultValue={domain?.serverId}
                        />
                    </FormField>

                    {kind === 'dominio' && (
                        <>
                            <FormField
                                id="registrar_id"
                                label="Registrador"
                                error={errors.registrar_id}
                                hint="Dónde está registrado."
                            >
                                <OptionalSelect
                                    name="registrar_id"
                                    items={options.registrars}
                                    emptyLabel="Sin indicar"
                                    defaultValue={domain?.registrarId}
                                />
                            </FormField>
                            <FormField
                                id="auto_renew"
                                label="Renovación automática"
                                error={errors.auto_renew}
                                hint="Según el registrador."
                            >
                                <OptionSelect
                                    name="auto_renew"
                                    items={[
                                        { value: '0', label: 'No' },
                                        { value: '1', label: 'Sí' },
                                    ]}
                                    defaultValue={domain?.autoRenew ? '1' : '0'}
                                />
                            </FormField>
                            <FormField
                                id="registered_on"
                                label="Fecha de registro"
                                error={errors.registered_on}
                            >
                                <Input
                                    id="registered_on"
                                    name="registered_on"
                                    type="date"
                                    max={todayIsoDate()}
                                    defaultValue={domain?.registeredOn ?? ''}
                                />
                            </FormField>
                            <FormField
                                id="expires_on"
                                label="Vencimiento"
                                error={errors.expires_on}
                                hint={
                                    domain
                                        ? 'Si se renovó, usa "Registrar renovación".'
                                        : undefined
                                }
                            >
                                <Input
                                    id="expires_on"
                                    name="expires_on"
                                    type="date"
                                    defaultValue={domain?.expiresOn ?? ''}
                                />
                            </FormField>
                        </>
                    )}

                    <FormField
                        id="ssl_issuer"
                        label="Emisor del certificado SSL"
                        error={errors.ssl_issuer}
                    >
                        <Input
                            id="ssl_issuer"
                            name="ssl_issuer"
                            placeholder="Let's Encrypt"
                            defaultValue={domain?.sslIssuer ?? ''}
                            maxLength={80}
                        />
                    </FormField>
                    <FormField
                        id="ssl_expires_on"
                        label="Vencimiento del certificado"
                        error={errors.ssl_expires_on}
                    >
                        <Input
                            id="ssl_expires_on"
                            name="ssl_expires_on"
                            type="date"
                            defaultValue={domain?.sslExpiresOn ?? ''}
                        />
                    </FormField>
                    <FormField
                        id="notes"
                        label="Observaciones"
                        error={errors.notes}
                        hint="Sin contraseñas, claves ni códigos de transferencia."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="notes"
                            name="notes"
                            defaultValue={domain?.notes ?? ''}
                            rows={3}
                            maxLength={3000}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}
