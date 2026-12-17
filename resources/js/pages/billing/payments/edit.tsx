import { Head, setLayoutProps } from '@inertiajs/react';
import type { PaymentFormData } from '@/components/billing/payment-form';
import { PaymentForm } from '@/components/billing/payment-form';
import { PageHeader } from '@/components/records/page-header';
import { index as billing } from '@/routes/billing';
import { edit, index, show } from '@/routes/billing/payments';
import type { PaymentFormValues } from '@/types';

type Props = PaymentFormData & { payment: PaymentFormValues };

export default function PaymentsEdit(props: Props) {
    const { payment } = props;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Pagos y facturación', href: billing() },
            { title: 'Pagos', href: index() },
            { title: payment.code, href: show(payment.id) },
            { title: 'Corregir', href: edit(payment.id) },
        ],
    });

    return (
        <>
            <Head title={`Corregir ${payment.code}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={payment.code}
                    title="Corregir pago"
                    description="Solo mientras está pendiente. Cada corrección queda en el historial."
                />
                <PaymentForm {...props} />
            </div>
        </>
    );
}
