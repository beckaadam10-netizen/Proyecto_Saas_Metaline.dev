import { Form, Head } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { DashboardCard } from '@/components/dashboard/dashboard-card';
import { FormField } from '@/components/records/form-field';
import { Notice } from '@/components/records/notice';
import { PageHeader } from '@/components/records/page-header';
import { PasswordConfirmField } from '@/components/security/password-confirm-field';
import { SecurityNav } from '@/components/security/security-nav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime } from '@/lib/format';
import { settings as settingsRoute } from '@/routes/security';
import { update } from '@/routes/security/settings';

type Field =
    | 'session_minutes'
    | 'password_min'
    | 'login_per_minute'
    | 'login_per_account'
    | 'failures_high'
    | 'failures_critical'
    | 'accounts_per_ip'
    | 'events_months'
    | 'api_per_minute'
    | 'api_days';

type Props = {
    settings: Record<Field, number>;
    limits: Record<Field, { initial: number; min: number; max: number }>;
    updatedAt: string | null;
};

const GROUPS: {
    title: string;
    description: string;
    fields: { name: Field; label: string; hint: string }[];
}[] = [
    {
        title: 'Sesión y contraseñas',
        description: 'Se aplican desde la siguiente petición',
        fields: [
            {
                name: 'session_minutes',
                label: 'Cerrar sesión tras (minutos sin uso)',
                hint: 'Al acortarlo, se cierran las sesiones que ya lo superan.',
            },
            {
                name: 'password_min',
                label: 'Largo mínimo de la contraseña',
                hint: 'Vale para las contraseñas nuevas.',
            },
        ],
    },
    {
        title: 'Límites de intentos',
        description: 'Cuántas veces se puede fallar antes de esperar',
        fields: [
            {
                name: 'login_per_minute',
                label: 'Intentos por minuto',
                hint: 'Por cuenta, desde un mismo lugar.',
            },
            {
                name: 'login_per_account',
                label: 'Intentos por cuenta cada 15 minutos',
                hint: 'Desde cualquier lugar.',
            },
        ],
    },
    {
        title: 'Alertas',
        description: 'Qué se considera sospechoso, en la última hora',
        fields: [
            {
                name: 'failures_high',
                label: 'Fallos antes de entrar: alto',
                hint: 'Si alguien entra después de tantos fallos.',
            },
            {
                name: 'failures_critical',
                label: 'Fallos antes de entrar: crítico',
                hint: 'También marca como alto el intento que llega a esa cifra.',
            },
            {
                name: 'accounts_per_ip',
                label: 'Cuentas probadas desde una IP',
                hint: 'A partir de esa cifra, es alto.',
            },
        ],
    },
    {
        title: 'Auditoría',
        description: 'Los cambios en los módulos se guardan sin límite',
        fields: [
            {
                name: 'events_months',
                label: 'Conservar accesos y eventos (meses)',
                hint: 'Los más antiguos se borran solos cada día.',
            },
        ],
    },
    {
        title: 'API',
        description: 'Comunicación con las instalaciones',
        fields: [
            {
                name: 'api_per_minute',
                label: 'Solicitudes por minuto',
                hint: 'Por credencial.',
            },
            {
                name: 'api_days',
                label: 'Vigencia habitual de una credencial (días)',
                hint: 'Se propone al crearla.',
            },
        ],
    },
];

export default function SecuritySettings({
    settings,
    limits,
    updatedAt,
}: Props) {
    return (
        <>
            <Head title="Configuración de seguridad" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Seguridad"
                    title="Configuración"
                    description={
                        updatedAt
                            ? `Última modificación: ${formatDateTime(updatedAt)}.`
                            : 'Todavía tiene los valores iniciales.'
                    }
                />
                <SecurityNav />

                <Notice icon={Info}>
                    Cada valor tiene un mínimo y un máximo para no dejar el
                    panel desprotegido. La verificación en dos pasos, Turnstile
                    y el registro cerrado no se pueden apagar desde aquí.
                </Notice>

                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess={['password']}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 xl:grid-cols-2">
                                {GROUPS.map((group) => (
                                    <DashboardCard
                                        key={group.title}
                                        title={group.title}
                                        description={group.description}
                                    >
                                        <div className="grid gap-5 sm:grid-cols-2">
                                            {group.fields.map((field) => (
                                                <FormField
                                                    key={field.name}
                                                    id={field.name}
                                                    label={field.label}
                                                    required
                                                    error={errors[field.name]}
                                                    hint={`${field.hint} De ${limits[field.name].min} a ${limits[field.name].max}; inicial: ${limits[field.name].initial}.`}
                                                >
                                                    <Input
                                                        id={field.name}
                                                        name={field.name}
                                                        type="number"
                                                        min={
                                                            limits[field.name]
                                                                .min
                                                        }
                                                        max={
                                                            limits[field.name]
                                                                .max
                                                        }
                                                        defaultValue={
                                                            settings[field.name]
                                                        }
                                                        required
                                                    />
                                                </FormField>
                                            ))}
                                        </div>
                                    </DashboardCard>
                                ))}
                            </div>
                            <DashboardCard
                                title="Confirmar"
                                description="El cambio queda registrado con tu nombre"
                            >
                                <div className="flex flex-col gap-4 sm:flex-row sm:items-start">
                                    <PasswordConfirmField
                                        errors={errors}
                                        className="sm:w-80"
                                    />
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="sm:mt-6"
                                    >
                                        {processing && <Spinner />}
                                        Guardar configuración
                                    </Button>
                                </div>
                            </DashboardCard>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

SecuritySettings.layout = {
    breadcrumbs: [
        { title: 'Configuración de seguridad', href: settingsRoute() },
    ],
};
