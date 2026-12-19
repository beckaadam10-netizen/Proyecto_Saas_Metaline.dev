import { Head, Link, setLayoutProps, usePage } from '@inertiajs/react';
import {
    Ban,
    Check,
    CircleCheck,
    Copy,
    History,
    KeyRound,
    Link as LinkIcon,
    LogOut,
    Pencil,
    ShieldCheck,
    Smartphone,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { DetailTabs } from '@/components/records/detail-tabs';
import { KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { HistoryTab } from '@/components/records/history-tab';
import type { HistoryEvents } from '@/components/records/history-tab';
import { Notice } from '@/components/records/notice';
import SecurityActivity from '@/components/security-activity';
import type { SecurityActivityItem } from '@/components/security-activity';
import { AccountBadge } from '@/components/security/account-badge';
import { PasswordConfirmField } from '@/components/security/password-confirm-field';
import { UserDialog } from '@/components/security/user-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useClipboard } from '@/hooks/use-clipboard';
import { formatDate, formatDateTime } from '@/lib/format';
import {
    accessLink,
    closeSessions,
    deactivate,
    index,
    reactivate,
    resetTwoFactor,
    show,
} from '@/routes/security/users';
import { index as sessionsIndex } from '@/routes/security/sessions';
import type { AdminAccount, HistoryEntry, Option } from '@/types';

type Props = {
    user: AdminAccount;
    isSelf: boolean;
    openSessions: number;
    events: SecurityActivityItem[];
    history: HistoryEntry[];
    roles: Option[];
    /** false: los correos todavía no llegan a nadie. */
    mailReady: boolean;
    can: { update: boolean; control: boolean; revokeSessions: boolean };
};

const EVENTS: HistoryEvents = {
    created: { label: 'Cuenta creada', icon: CircleCheck },
    updated: { label: 'Datos modificados', icon: Pencil },
    deactivated: { label: 'Cuenta desactivada', icon: Ban },
    reactivated: { label: 'Cuenta activada', icon: CircleCheck },
    access_link: { label: 'Enlace de acceso', icon: LinkIcon },
    two_factor_reset: {
        label: 'Verificación en dos pasos restablecida',
        icon: Smartphone,
    },
    sessions_closed: { label: 'Sesiones cerradas', icon: LogOut },
    session_closed: { label: 'Sesión cerrada', icon: LogOut },
};

export default function UsersShow({
    user,
    isSelf,
    openSessions,
    events,
    history,
    roles,
    mailReady,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Usuarios y accesos', href: index() },
            { title: user.name, href: show(user.id) },
        ],
    });

    const link = usePage().flash.accessLink as string | undefined;

    return (
        <>
            <Head title={user.name} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {user.roleLabel}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                            {user.name}
                            {isSelf && (
                                <span className="ml-2 text-sm font-normal text-muted-foreground">
                                    (tú)
                                </span>
                            )}
                        </h1>
                        <p className="mt-1 text-sm break-all text-muted-foreground">
                            {user.email}
                        </p>
                        <div className="mt-2">
                            <AccountBadge
                                status={user.status}
                                label={user.statusLabel}
                            />
                        </div>
                    </div>
                    <div className="flex shrink-0 flex-wrap gap-2">
                        {can.update && (
                            <UserDialog
                                key={`${user.email}-${user.role}`}
                                roles={roles}
                                user={user}
                                isSelf={isSelf}
                                trigger={
                                    <Button variant="outline">
                                        <Pencil />
                                        Editar
                                    </Button>
                                }
                            />
                        )}
                        {can.revokeSessions && (
                            <AccountAction
                                icon={<LogOut />}
                                label="Cerrar sesiones"
                                title="Cerrar sus sesiones"
                                description={
                                    isSelf
                                        ? 'Se cierran tus otras sesiones; esta sigue abierta.'
                                        : 'La persona tendrá que volver a iniciar sesión.'
                                }
                                form={closeSessions.form(user.id)}
                            />
                        )}
                        {can.control && user.status !== 'desactivada' && (
                            <>
                                <AccountAction
                                    icon={<KeyRound />}
                                    label="Restablecer contraseña"
                                    title="Restablecer contraseña"
                                    description={
                                        mailReady
                                            ? 'Le llegará un correo con un enlace para crear una contraseña nueva. Vence en 60 minutos.'
                                            : 'Se creará un enlace para que elija una contraseña nueva. Como el correo aún no está configurado, se lo entregas tú. Vence en 60 minutos.'
                                    }
                                    form={accessLink.form(user.id)}
                                />
                                {user.status === 'activa' && (
                                    <AccountAction
                                        icon={<Smartphone />}
                                        label="Restablecer 2FA"
                                        title="Restablecer verificación en dos pasos"
                                        description="Para quien perdió su teléfono. Confirma antes que es la persona: después solo necesitará su contraseña para configurar otro."
                                        form={resetTwoFactor.form(user.id)}
                                        withReason
                                        destructive
                                    />
                                )}
                                <AccountAction
                                    icon={<Ban />}
                                    label="Desactivar"
                                    title="Desactivar cuenta"
                                    description="Se cierran sus sesiones y no podrá entrar. Su historial se conserva y puedes activarla después."
                                    form={deactivate.form(user.id)}
                                    withReason
                                    destructive
                                />
                            </>
                        )}
                        {can.control && user.status === 'desactivada' && (
                            <AccountAction
                                icon={<CircleCheck />}
                                label="Activar"
                                title="Activar cuenta"
                                description="Podrá volver a entrar con su contraseña y su verificación en dos pasos."
                                form={reactivate.form(user.id)}
                            />
                        )}
                    </div>
                </header>

                {link && <AccessLink link={link} name={user.name} />}

                {openSessions > 0 && (
                    <Notice icon={LogOut}>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            {openSessions === 1
                                ? 'Tiene 1 sesión abierta.'
                                : `Tiene ${openSessions} sesiones abiertas.`}
                            <Button variant="outline" size="sm" asChild>
                                <Link
                                    href={sessionsIndex({
                                        query: { usuario: user.id },
                                    })}
                                >
                                    Ver dispositivos
                                </Link>
                            </Button>
                        </span>
                    </Notice>
                )}

                {user.status === 'pendiente' && !link && (
                    <Notice icon={ShieldCheck}>
                        Todavía no configuró su verificación en dos pasos. Hasta
                        que lo haga no puede ver nada del panel.
                    </Notice>
                )}

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact label="Rol" value={user.roleLabel} />
                    <KeyFact
                        label="Último acceso"
                        value={
                            user.lastLoginAt && formatDateTime(user.lastLoginAt)
                        }
                    />
                    <KeyFact
                        label="Sesiones abiertas"
                        value={String(openSessions)}
                    />
                    <KeyFact
                        label="Cuenta creada"
                        value={user.createdAt && formatDate(user.createdAt)}
                    />
                </section>

                <DetailTabs
                    label="Secciones de la cuenta"
                    tabs={[
                        {
                            key: 'actividad',
                            label: 'Accesos',
                            icon: ShieldCheck,
                            count: events.length,
                            content: (
                                <SecurityActivity
                                    items={events}
                                    title="Accesos y seguridad"
                                    description="Los últimos 30 eventos de esta cuenta."
                                />
                            ),
                        },
                        {
                            key: 'historial',
                            label: 'Cambios en la cuenta',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={EVENTS}
                                    emptyText="Aquí aparecerá cada cambio hecho a esta cuenta."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

/** Enlace de un solo uso: no se vuelve a mostrar al salir de la página. */
function AccessLink({ link, name }: { link: string; name: string }) {
    const [copied, copy] = useClipboard();

    return (
        <Notice icon={LinkIcon}>
            <p className="font-medium">Enlace de acceso para {name}</p>
            <p className="mt-0.5 text-muted-foreground">
                Entrégaselo por un medio privado. Sirve una vez, vence en 60
                minutos y no se volverá a mostrar.
            </p>
            <div className="mt-3 flex gap-2">
                <Input
                    readOnly
                    value={link}
                    aria-label="Enlace de acceso"
                    onFocus={(event) => event.target.select()}
                    className="font-mono text-xs"
                />
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => void copy(link)}
                >
                    {copied === link ? <Check /> : <Copy />}
                    {copied === link ? 'Copiado' : 'Copiar'}
                </Button>
            </div>
        </Notice>
    );
}

function AccountAction({
    icon,
    label,
    title,
    description,
    form,
    withReason = false,
    destructive = false,
}: {
    icon: ReactNode;
    label: string;
    title: string;
    description: string;
    form: Parameters<typeof ConfirmAction>[0]['form'];
    withReason?: boolean;
    destructive?: boolean;
}) {
    return (
        <ConfirmAction
            trigger={
                <Button variant="outline">
                    {icon}
                    {label}
                </Button>
            }
            title={title}
            description={description}
            confirmLabel={label}
            form={form}
            destructive={destructive}
        >
            {(errors) => (
                <div className="space-y-4">
                    {withReason && (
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
                    )}
                    <PasswordConfirmField errors={errors} />
                </div>
            )}
        </ConfirmAction>
    );
}
