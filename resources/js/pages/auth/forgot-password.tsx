import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Turnstile } from '@/components/turnstile';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';
import type { TurnstileConfig } from '@/types';

type Props = {
    status?: string;
    turnstile: TurnstileConfig;
};

export default function ForgotPassword({ status, turnstile }: Props) {
    const turnstileActive = turnstile.enabled && Boolean(turnstile.siteKey);
    const [verified, setVerified] = useState(false);
    const [widgetKey, setWidgetKey] = useState(0);

    return (
        <>
            <Head title="Recuperar contraseña" />

            {status && (
                <div className="mb-2 rounded-md bg-accent px-3 py-2 text-center text-sm font-medium text-accent-foreground">
                    {status}
                </div>
            )}

            <div className="space-y-6">
                <Form
                    {...email.form()}
                    onFinish={() => setWidgetKey((key) => key + 1)}
                >
                    {({ processing, errors }) => (
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    Correo electrónico
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoComplete="email"
                                    autoFocus
                                    placeholder="correo@empresa.com"
                                />
                                <InputError message={errors.email} />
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
                                className="h-11 w-full"
                                disabled={
                                    processing || (turnstileActive && !verified)
                                }
                                data-test="email-password-reset-link-button"
                            >
                                {processing && <Spinner />}
                                Enviar enlace de recuperación
                            </Button>
                        </div>
                    )}
                </Form>

                <div className="space-x-1 text-center text-sm text-muted-foreground">
                    <span>O vuelve a</span>
                    <TextLink href={login()}>iniciar sesión</TextLink>
                </div>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Recuperar contraseña',
    description:
        'Ingresa tu correo y te enviaremos un enlace para restablecer tu contraseña',
};
