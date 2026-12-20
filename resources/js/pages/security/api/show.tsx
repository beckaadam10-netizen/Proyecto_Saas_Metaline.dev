import { Head, Link, setLayoutProps, usePage } from '@inertiajs/react';
import {
    Ban,
    History,
    KeyRound,
    LayoutList,
    Plus,
    RefreshCw,
    ShieldCheck,
} from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { HistoryTab } from '@/components/records/history-tab';
import type { HistoryEvents } from '@/components/records/history-tab';
import { Notice } from '@/components/records/notice';
import { OptionSelect } from '@/components/records/option-select';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { CopyField } from '@/components/security/copy-field';
import { CredentialBadge } from '@/components/security/credential-badge';
import { LevelBadge } from '@/components/security/level-badge';
import { PasswordConfirmField } from '@/components/security/password-confirm-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime, formatNumber } from '@/lib/format';
import { index, revoke, rotate, show } from '@/routes/security/api';
import type {
    CredentialDetail,
    HistoryEntry,
    SecurityEventDetail,
} from '@/types';

type Props = {
    credential: CredentialDetail;
    history: HistoryEntry[];
    /** Solicitudes rechazadas con esta clave. */
    rejections: SecurityEventDetail[];
    endpoint: string;
    canControl: boolean;
    defaultExpiry: string;
};

const EVENTS: HistoryEvents = {
    created: { label: 'Credencial creada', icon: Plus },
    rotated: { label: 'Credencial rotada', icon: RefreshCw },
    revoked: { label: 'Credencial revocada', icon: Ban },
};

export default function CredentialsShow({
    credential,
    history,
    rejections,
    endpoint,
    canControl,
    defaultExpiry,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'API y credenciales', href: index() },
            { title: credential.name, href: show(credential.id) },
        ],
    });

    const secret = usePage().flash.apiSecret as string | undefined;

    return (
        <>
            <Head title={credential.name} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {credential.installation}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                            {credential.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {credential.client}
                        </p>
                        <div className="mt-2">
                            <CredentialBadge
                                status={credential.status}
                                label={credential.statusLabel}
                            />
                        </div>
                    </div>
                    {canControl && (
                        <div className="flex shrink-0 flex-wrap gap-2">
                            {!credential.replacement && (
                                <RotateAction
                                    credential={credential}
                                    defaultExpiry={defaultExpiry}
                                />
                            )}
                            <RevokeAction credential={credential} />
                        </div>
                    )}
                </header>

                {secret && (
                    <Notice icon={KeyRound}>
                        <p className="font-medium">
                            Copia el secreto ahora: no se volverá a mostrar
                        </p>
                        <p className="mt-0.5 text-muted-foreground">
                            Guárdalo en las variables de entorno del servidor de
                            la instalación. No lo envíes por correo ni por chat.
                        </p>
                        <div className="mt-3 space-y-2">
                            <CopyField label="Clave" value={credential.keyId} />
                            <CopyField label="Secreto" value={secret} />
                        </div>
                    </Notice>
                )}

                {credential.replacement && (
                    <Notice icon={RefreshCw}>
                        La reemplaza{' '}
                        <Link
                            href={show(credential.replacement.id)}
                            className="font-mono text-xs underline underline-offset-2"
                        >
                            {credential.replacement.keyId}
                        </Link>
                        .
                        {canControl &&
                            ` Esta sirve hasta el ${formatDateTime(credential.expiresAt)}.`}
                    </Notice>
                )}

                {credential.revokedAt && (
                    <Notice icon={Ban}>
                        Revocada el {formatDateTime(credential.revokedAt)} por{' '}
                        {credential.revokedBy ?? '—'}: {credential.revokeReason}
                    </Notice>
                )}

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Última comunicación"
                        value={
                            credential.lastUsedAt
                                ? formatDateTime(credential.lastUsedAt)
                                : 'Nunca'
                        }
                        hint={
                            credential.lastUsedIp
                                ? `Desde ${credential.lastUsedIp}`
                                : undefined
                        }
                    />
                    <KeyFact
                        label="Versión que informa"
                        value={credential.reportedVersion}
                    />
                    <KeyFact
                        label="Solicitudes aceptadas"
                        value={formatNumber(credential.requestsCount)}
                    />
                    <KeyFact
                        label="Vence"
                        value={formatDateTime(credential.expiresAt)}
                    />
                </section>

                <DetailTabs
                    label="Secciones de la credencial"
                    tabs={[
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        [
                                            'Clave',
                                            <span
                                                key="clave"
                                                className="font-mono text-xs break-all"
                                            >
                                                {credential.keyId}
                                            </span>,
                                        ],
                                        [
                                            'Dirección',
                                            <span
                                                key="direccion"
                                                className="font-mono text-xs break-all"
                                            >
                                                POST {endpoint}
                                            </span>,
                                        ],
                                        [
                                            'Permisos',
                                            credential.abilities.join(', '),
                                        ],
                                        [
                                            'IP autorizadas',
                                            credential.allowedIps.join(', ') ||
                                                'Cualquiera',
                                        ],
                                        [
                                            'Creada por',
                                            credential.createdBy &&
                                                `${credential.createdBy}${credential.createdAt ? `, ${formatDateTime(credential.createdAt)}` : ''}`,
                                        ],
                                    ]}
                                />
                            ),
                        },
                        {
                            key: 'rechazos',
                            label: 'Rechazos',
                            icon: ShieldCheck,
                            count: rejections.length,
                            content: <RejectionsTab items={rejections} />,
                        },
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={EVENTS}
                                    emptyText="Aquí aparecerá cada cambio de la credencial."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function RejectionsTab({ items }: { items: SecurityEventDetail[] }) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={ShieldCheck}
                title="Sin rechazos"
                text="Aquí verás por qué Metaline no aceptó una solicitud hecha con esta clave."
            />
        );
    }

    return (
        <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {items.map((item) => (
                <li
                    key={item.id}
                    className="flex flex-wrap items-start justify-between gap-3 px-5 py-4 text-sm"
                >
                    <div className="min-w-0">
                        <p className="font-medium">
                            {item.details.find(
                                (detail) => detail.label === 'Motivo',
                            )?.value ?? item.label}
                        </p>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {[item.ip, formatDateTime(item.at)]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    </div>
                    <LevelBadge level={item.level} label={item.levelLabel} />
                </li>
            ))}
        </ul>
    );
}

function RotateAction({
    credential,
    defaultExpiry,
}: {
    credential: CredentialDetail;
    defaultExpiry: string;
}) {
    return (
        <ConfirmAction
            trigger={
                <Button variant="outline">
                    <RefreshCw />
                    Rotar
                </Button>
            }
            title="Rotar credencial"
            description="Crea otra con los mismos permisos y un secreto nuevo. Elige cuánto tiempo más sirve la actual, para cambiarla en la instalación."
            confirmLabel="Crear la nueva"
            form={rotate.form(credential.id)}
        >
            {(errors) => (
                <div className="space-y-4">
                    <FormField
                        id="grace"
                        label="La actual deja de servir"
                        required
                        error={errors.grace}
                    >
                        <OptionSelect
                            name="grace"
                            items={[
                                { value: '24', label: 'En 24 horas' },
                                { value: '72', label: 'En 72 horas' },
                                { value: '0', label: 'Ahora mismo' },
                            ]}
                            defaultValue="24"
                        />
                    </FormField>
                    <FormField
                        id="expires_on"
                        label="La nueva vence el"
                        required
                        error={errors.expires_on}
                    >
                        <Input
                            id="expires_on"
                            name="expires_on"
                            type="date"
                            defaultValue={defaultExpiry}
                            required
                        />
                    </FormField>
                    <PasswordConfirmField errors={errors} />
                </div>
            )}
        </ConfirmAction>
    );
}

function RevokeAction({ credential }: { credential: CredentialDetail }) {
    return (
        <ConfirmAction
            trigger={
                <Button
                    variant="ghost"
                    className="text-destructive-foreground hover:bg-destructive/10"
                >
                    <Ban />
                    Revocar
                </Button>
            }
            title="Revocar credencial"
            description="Deja de servir al instante y no se puede deshacer. La instalación seguirá funcionando, pero no podrá comunicarse con Metaline hasta que tenga otra."
            confirmLabel="Revocar"
            form={revoke.form(credential.id)}
            destructive
        >
            {(errors) => (
                <div className="space-y-4">
                    <FormField
                        id="reason"
                        label="Motivo"
                        required
                        error={errors.reason}
                    >
                        <Textarea
                            id="reason"
                            name="reason"
                            rows={2}
                            maxLength={230}
                            required
                        />
                    </FormField>
                    <PasswordConfirmField errors={errors} />
                </div>
            )}
        </ConfirmAction>
    );
}
