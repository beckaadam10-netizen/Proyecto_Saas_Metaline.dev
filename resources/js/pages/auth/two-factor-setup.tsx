import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowRight, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import TextLink from '@/components/text-link';
import TwoFactorRecoveryCodes from '@/components/two-factor-recovery-codes';
import TwoFactorSetupModal from '@/components/two-factor-setup-modal';
import { Button } from '@/components/ui/button';
import { useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import { dashboard, logout } from '@/routes';
import { enable } from '@/routes/two-factor';

type Props = {
    twoFactorEnabled: boolean;
    requiresConfirmation: boolean;
    hasPendingSetup: boolean;
};

const steps = [
    'Instala una app de autenticación (Google Authenticator, Microsoft Authenticator, 1Password, etc.).',
    'Escanea el código QR o ingresa la clave manualmente.',
    'Confirma con el código de 6 dígitos que muestra la app.',
];

/**
 * Configuración obligatoria de la autenticación en dos pasos.
 * Todas las cuentas del panel deben tenerla activa para continuar.
 */
export default function TwoFactorSetup({
    twoFactorEnabled,
    requiresConfirmation,
    hasPendingSetup,
}: Props) {
    const {
        qrCodeSvg,
        hasSetupData,
        manualSetupKey,
        clearSetupData,
        fetchSetupData,
        recoveryCodesList,
        fetchRecoveryCodes,
        errors,
    } = useTwoFactorAuth();
    const [showSetupModal, setShowSetupModal] = useState(false);

    setLayoutProps(
        twoFactorEnabled
            ? {
                  title: 'Autenticación en dos pasos activa',
                  description:
                      'Guarda tus códigos de recuperación antes de continuar.',
              }
            : {
                  title: 'Protege tu cuenta',
                  description:
                      'La autenticación en dos pasos es obligatoria para acceder al panel de Metaline.dev.',
              },
    );

    return (
        <>
            <Head title="Configurar autenticación en dos pasos" />

            {twoFactorEnabled ? (
                <div className="space-y-6">
                    <div className="flex items-center gap-3 rounded-lg border border-border bg-accent/60 p-4 text-sm text-accent-foreground">
                        <ShieldCheck className="size-5 shrink-0" />
                        <p>
                            Listo. A partir de ahora se te pedirá un código de
                            tu app en cada inicio de sesión.
                        </p>
                    </div>

                    <TwoFactorRecoveryCodes
                        recoveryCodesList={recoveryCodesList}
                        fetchRecoveryCodes={fetchRecoveryCodes}
                        errors={errors}
                    />

                    <Button asChild className="w-full">
                        <Link href={dashboard()}>
                            Ya guardé mis códigos, ir al panel
                            <ArrowRight />
                        </Link>
                    </Button>
                </div>
            ) : (
                <div className="space-y-6">
                    <ol className="space-y-3">
                        {steps.map((step, index) => (
                            <li key={step} className="flex gap-3 text-sm">
                                <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary font-mono text-xs text-primary-foreground">
                                    {index + 1}
                                </span>
                                <span className="pt-0.5 text-muted-foreground">
                                    {step}
                                </span>
                            </li>
                        ))}
                    </ol>

                    {hasSetupData || hasPendingSetup ? (
                        <Button
                            className="w-full"
                            onClick={() => setShowSetupModal(true)}
                        >
                            <ShieldCheck />
                            Continuar configuración
                        </Button>
                    ) : (
                        <Form
                            {...enable.form()}
                            onSuccess={() => setShowSetupModal(true)}
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={processing}
                                >
                                    <ShieldCheck />
                                    Activar autenticación en dos pasos
                                </Button>
                            )}
                        </Form>
                    )}
                </div>
            )}

            <TextLink
                href={logout()}
                className="mx-auto mt-6 block text-center text-sm"
            >
                Cerrar sesión
            </TextLink>

            <TwoFactorSetupModal
                isOpen={showSetupModal}
                onClose={() => setShowSetupModal(false)}
                requiresConfirmation={requiresConfirmation}
                twoFactorEnabled={twoFactorEnabled}
                qrCodeSvg={qrCodeSvg}
                manualSetupKey={manualSetupKey}
                clearSetupData={clearSetupData}
                fetchSetupData={fetchSetupData}
                errors={errors}
            />
        </>
    );
}
