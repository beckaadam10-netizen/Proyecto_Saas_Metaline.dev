import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Turnstile } from '@/components/turnstile';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import type { TurnstileConfig } from '@/types';

type Props = {
    status?: string;
    canResetPassword: boolean;
    turnstile: TurnstileConfig;
};

export default function Login({ status, canResetPassword, turnstile }: Props) {
    const turnstileActive = turnstile.enabled && Boolean(turnstile.siteKey);
    const [verified, setVerified] = useState(false);
    // Cada token de Turnstile es de un solo uso: tras cada intento se pide otro.
    const [widgetKey, setWidgetKey] = useState(0);

    return (
        <>
            <Head title="Iniciar sesión" />

            {status && (
                <div className="mb-2 rounded-md bg-accent px-3 py-2 text-center text-sm font-medium text-accent-foreground">
                    {status}
                </div>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                onFinish={() => setWidgetKey((key) => key + 1)}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <div className="grid gap-2">
                            <Label htmlFor="email">Correo electrónico</Label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                required
                                autoFocus
                                tabIndex={1}
                                autoComplete="email"
                                placeholder="correo@empresa.com"
                            />
                            <InputError message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <div className="flex items-center">
                                <Label htmlFor="password">Contraseña</Label>
                                {canResetPassword && (
                                    <TextLink
                                        href={request()}
                                        className="ml-auto text-sm"
                                        tabIndex={5}
                                    >
                                        ¿Olvidaste tu contraseña?
                                    </TextLink>
                                )}
                            </div>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                tabIndex={2}
                                autoComplete="current-password"
                                placeholder="Contraseña"
                            />
                            <InputError message={errors.password} />
                        </div>

                        {turnstileActive && turnstile.siteKey && (
                            <Turnstile
                                key={widgetKey}
                                siteKey={turnstile.siteKey}
                                onVerifiedChange={setVerified}
                                error={errors.captcha}
                            />
                        )}

                        <Button
                            type="submit"
                            className="mt-2 h-11 w-full"
                            tabIndex={4}
                            disabled={
                                processing || (turnstileActive && !verified)
                            }
                            data-test="login-button"
                        >
                            {processing && <Spinner />}
                            Iniciar sesión
                        </Button>

                        <p className="text-center text-xs text-muted-foreground">
                            Acceso exclusivo para el equipo de
                            superadministración de Metaline.dev.
                        </p>
                    </div>
                )}
            </Form>
        </>
    );
}

Login.layout = {
    title: 'Inicia sesión',
    description: 'Ingresa tus credenciales para acceder al panel',
};
