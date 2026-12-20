import { Head, Link } from '@inertiajs/react';
import { CircleAlert, CircleCheck, Settings2 } from 'lucide-react';
import { DashboardCard } from '@/components/dashboard/dashboard-card';
import { PageHeader } from '@/components/records/page-header';
import { SecurityNav } from '@/components/security/security-nav';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/hooks/use-permissions';
import { policies as policiesRoute, settings } from '@/routes/security';

type Rule = { text: string; ok: boolean };

type Props = {
    policies: { title: string; rules: Rule[] }[];
    production: Rule[];
};

export default function Policies({ policies, production }: Props) {
    const { can } = usePermissions();
    const pending = production.filter((rule) => !rule.ok).length;

    return (
        <>
            <Head title="Políticas de seguridad" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Seguridad"
                    title="Políticas"
                    description="Reglas que se están aplicando ahora mismo, leídas de la configuración del sistema."
                    actions={
                        can('seguridad.configurar') && (
                            <Button variant="outline" asChild>
                                <Link href={settings()}>
                                    <Settings2 />
                                    Ajustar valores
                                </Link>
                            </Button>
                        )
                    }
                />
                <SecurityNav />

                <div className="grid gap-4 xl:grid-cols-2">
                    {policies.map((policy) => (
                        <DashboardCard key={policy.title} title={policy.title}>
                            <RuleList rules={policy.rules} />
                        </DashboardCard>
                    ))}
                </div>

                <DashboardCard
                    title="Antes de publicar en internet"
                    description={
                        pending === 0
                            ? 'Todo listo'
                            : pending === 1
                              ? 'Falta 1 punto. En tu PC es normal.'
                              : `Faltan ${pending} puntos. En tu PC es normal.`
                    }
                >
                    <RuleList rules={production} pendingLabel="Pendiente" />
                </DashboardCard>
            </div>
        </>
    );
}

function RuleList({
    rules,
    pendingLabel = 'Atención',
}: {
    rules: Rule[];
    pendingLabel?: string;
}) {
    return (
        <ul className="space-y-2.5 text-sm">
            {rules.map((rule) => (
                <li key={rule.text} className="flex items-start gap-2.5">
                    {rule.ok ? (
                        <CircleCheck
                            className="mt-0.5 size-4 shrink-0 text-success"
                            aria-label="Se cumple"
                        />
                    ) : (
                        <CircleAlert
                            className="mt-0.5 size-4 shrink-0 text-amber-700 dark:text-amber-300"
                            aria-hidden
                        />
                    )}
                    <span>
                        {!rule.ok && (
                            <span className="font-medium text-amber-700 dark:text-amber-300">
                                {pendingLabel}:{' '}
                            </span>
                        )}
                        {rule.text}
                    </span>
                </li>
            ))}
        </ul>
    );
}

Policies.layout = {
    breadcrumbs: [{ title: 'Políticas de seguridad', href: policiesRoute() }],
};
