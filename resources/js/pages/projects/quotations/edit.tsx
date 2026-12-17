import { Head, setLayoutProps } from '@inertiajs/react';
import { QuotationForm } from '@/components/projects/quotation-form';
import { PageHeader } from '@/components/records/page-header';
import { index as projects } from '@/routes/projects';
import { edit, index, show } from '@/routes/projects/quotations';
import type { Option, QuotationFormValues } from '@/types';

type Props = {
    quotation: QuotationFormValues;
    options: { systemTypes: Option[]; currencies: Option[] };
};

export default function QuotationsEdit({ quotation, options }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Sistemas a la medida', href: projects() },
            { title: 'Cotizaciones', href: index() },
            { title: quotation.reference, href: show(quotation.id) },
            { title: 'Editar', href: edit(quotation.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${quotation.reference}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={quotation.reference}
                    title="Editar borrador"
                />
                <QuotationForm quotation={quotation} options={options} />
            </div>
        </>
    );
}
