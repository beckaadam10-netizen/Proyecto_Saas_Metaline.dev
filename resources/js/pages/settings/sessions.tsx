import { Form, Head } from '@inertiajs/react';
import { LogOut, Monitor, Smartphone } from 'lucide-react';
import { useRef } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { LOCALE } from '@/lib/format';
import {
    destroy,
    destroyOthers,
    index as sessionsIndex,
} from '@/routes/sessions';

type SessionItem = {
    key: string;
    device: string;
    mobile: boolean;
    ip: string | null;
    isCurrent: boolean;
    lastActiveAt: string;
    lastActiveAgo: string;
};

type Props = {
    sessions: SessionItem[];
    lifetimeMinutes: number;
};

/**
 * Diálogo que pide la contraseña antes de cerrar sesiones.
 */
function ConfirmWithPassword({
    trigger,
    title,
    description,
    confirmLabel,
    form,
}: {
    trigger: React.ReactNode;
    title: string;
    description: string;
    confirmLabel: string;
    form: ReturnType<typeof destroyOthers.form>;
}) {
    const passwordInput = useRef<HTMLInputElement>(null);

    return (
        <Dialog>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>

                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onError={() => passwordInput.current?.focus()}
                    resetOnSuccess
                    className="space-y-6"
                >
                    {({ processing, errors, resetAndClearErrors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="session-password">
                                    Contraseña actual
                                </Label>
                                <PasswordInput
                                    id="session-password"
                                    name="password"
                                    ref={passwordInput}
                                    autoComplete="current-password"
                                    placeholder="Contraseña"
                                    autoFocus
                                />
                                <InputError message={errors.password} />
                            </div>

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button
                                        variant="secondary"
                                        type="button"
                                        onClick={() => resetAndClearErrors()}
                                    >
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    disabled={processing}
                                >
                                    {confirmLabel}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export default function Sessions({ sessions, lifetimeMinutes }: Props) {
    const dateFormat = new Intl.DateTimeFormat(LOCALE, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
    const otherSessions = sessions.filter((session) => !session.isCurrent);

    return (
        <>
            <Head title="Sesiones activas" />

            <h1 className="sr-only">Sesiones activas</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Sesiones activas"
                    description={`Dispositivos con acceso a tu cuenta. Las sesiones se cierran solas tras ${lifetimeMinutes} minutos de inactividad.`}
                />

                <ul className="divide-y divide-border overflow-hidden rounded-lg border border-border">
                    {sessions.map((session) => {
                        const DeviceIcon = session.mobile
                            ? Smartphone
                            : Monitor;

                        return (
                            <li
                                key={session.key}
                                className="flex items-center gap-4 px-4 py-3.5"
                            >
                                <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                    <DeviceIcon className="size-4" />
                                </span>

                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <p className="text-sm font-medium">
                                            {session.device}
                                        </p>
                                        {session.isCurrent && (
                                            <Badge className="bg-success/15 text-success hover:bg-success/15">
                                                Este dispositivo
                                            </Badge>
                                        )}
                                    </div>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        {session.ip ?? 'IP desconocida'} ·{' '}
                                        <time
                                            dateTime={session.lastActiveAt}
                                            title={dateFormat.format(
                                                new Date(session.lastActiveAt),
                                            )}
                                        >
                                            {session.isCurrent
                                                ? 'activa ahora'
                                                : `última actividad ${session.lastActiveAgo}`}
                                        </time>
                                    </p>
                                </div>

                                {!session.isCurrent && (
                                    <ConfirmWithPassword
                                        trigger={
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                className="text-destructive-foreground hover:bg-destructive/10"
                                            >
                                                <LogOut />
                                                Cerrar
                                            </Button>
                                        }
                                        title="Cerrar sesión en este dispositivo"
                                        description={`Se desconectará "${session.device}". Confirma con tu contraseña.`}
                                        confirmLabel="Cerrar sesión"
                                        form={destroy.form(session.key)}
                                    />
                                )}
                            </li>
                        );
                    })}
                </ul>

                {otherSessions.length > 0 ? (
                    <ConfirmWithPassword
                        trigger={
                            <Button variant="outline">
                                <LogOut />
                                Cerrar las demás sesiones (
                                {otherSessions.length})
                            </Button>
                        }
                        title="Cerrar las demás sesiones"
                        description="Todos los demás dispositivos quedarán desconectados. Esta sesión seguirá activa."
                        confirmLabel="Cerrar las demás"
                        form={destroyOthers.form()}
                    />
                ) : (
                    <p className="text-sm text-muted-foreground">
                        No hay otras sesiones abiertas con tu cuenta.
                    </p>
                )}
            </div>
        </>
    );
}

Sessions.layout = {
    breadcrumbs: [
        {
            title: 'Sesiones activas',
            href: sessionsIndex(),
        },
    ],
};
