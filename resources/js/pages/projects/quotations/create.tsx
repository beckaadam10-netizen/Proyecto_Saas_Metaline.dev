import { Head, Link } from '@inertiajs/react';
import { Users } from 'lucide-react';
import type { QuotationProject } from '@/components/projects/quotation-form';
import { QuotationForm } from '@/components/projects/quotation-form';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { create as createClient } from '@/routes/clients';
import { index as projects } from '@/routes/projects';
import { create, index } from '@/routes/projects/quotations';
import type { Option } from '@/types';

type Props = {
    clients: Option[];
    selectedClient: string | null;
    project: QuotationProject | null;
    validUntil: string;
    terms: string;
    options: { systemTypes: Option[]; currencies: Option[] };
};

export default function QuotationsCreate(props: Props) {
    return (
        <>
            <Head title="Nueva cotización" />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Sistemas a la medida"
                    title="Nueva cotización"
                    description={
                        props.project
                            ? `Para el proyecto ${props.project.code}. Al aprobarse, fijará su presupuesto.`
                            : 'Se guarda como borrador. Al aprobarse, podrás convertirla en proyecto.'
                    }
                />
                {props.clients.length === 0 ? (
                    <TabEmptyState
                        icon={Users}
                        title="Aún no hay clientes"
                        text="Toda cotización es para un cliente. Puede ser un prospecto."
                        action={
                            <Button asChild>
                                <Link href={createClient()}>
                                    Registrar cliente
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <QuotationForm {...props} />
                )}
            </div>
        </>
    );
}

QuotationsCreate.layout = {
    breadcrumbs: [
        { title: 'Sistemas a la medida', href: projects() },
        { title: 'Cotizaciones', href: index() },
        { title: 'Nueva cotización', href: create() },
    ],
};
