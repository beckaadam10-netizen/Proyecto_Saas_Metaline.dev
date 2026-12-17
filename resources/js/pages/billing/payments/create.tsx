import { Head, Link } from '@inertiajs/react';
import { Wallet } from 'lucide-react';
import type { PaymentFormData } from '@/components/billing/payment-form';
import { PaymentForm } from '@/components/billing/payment-form';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { index as billing } from '@/routes/billing';
import { index as methodsIndex } from '@/routes/billing/methods';
import { create, index } from '@/routes/billing/payments';
import { index as clientsIndex } from '@/routes/clients';

type Props = PaymentFormData & {
    selectedObligation: number | null;
    submissionId: string;
};

export default function PaymentsCreate(props: Props) {
    const missing =
        props.clients.length === 0
            ? {
                  title: 'Aún no hay clientes',
                  text: 'Todo pago pertenece a un cliente.',
                  href: clientsIndex(),
                  action: 'Ir a clientes',
              }
            : props.methods.length === 0
              ? {
                    title: 'No hay métodos de pago activos',
                    text: 'Hace falta al menos uno para registrar un pago. Los gestiona un administrador.',
                    href: methodsIndex(),
                    action: 'Ir a métodos de pago',
                }
              : null;

    return (
        <>
            <Head title="Registrar pago" />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pagos y facturación"
                    title="Registrar pago"
                    description="Queda pendiente: no cuenta como ingreso ni baja ningún saldo hasta que un administrador lo confirme."
                />

                {missing ? (
                    <TabEmptyState
                        icon={Wallet}
                        title={missing.title}
                        text={missing.text}
                        action={
                            <Button asChild>
                                <Link href={missing.href}>
                                    {missing.action}
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <PaymentForm {...props} />
                )}
            </div>
        </>
    );
}

PaymentsCreate.layout = {
    breadcrumbs: [
        { title: 'Pagos y facturación', href: billing() },
        { title: 'Pagos', href: index() },
        { title: 'Registrar pago', href: create() },
    ],
};
