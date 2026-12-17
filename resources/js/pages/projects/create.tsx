import { Head, Link } from '@inertiajs/react';
import { Users } from 'lucide-react';
import { ProjectForm } from '@/components/projects/project-form';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { create as createClient } from '@/routes/clients';
import { create, index } from '@/routes/projects';
import type { Option, ProjectFormOptions } from '@/types';

type Props = {
    clients: Option[];
    selectedClient: string | null;
    options: ProjectFormOptions;
    can: { viewBudget: boolean };
};

export default function ProjectsCreate({
    clients,
    selectedClient,
    options,
    can,
}: Props) {
    return (
        <>
            <Head title="Nuevo proyecto" />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Sistemas a la medida"
                    title="Nuevo proyecto"
                    description="Empieza como Solicitado. Su estado se cambia después, desde la ficha."
                />
                {clients.length === 0 ? (
                    <TabEmptyState
                        icon={Users}
                        title="Aún no hay clientes"
                        text="Todo proyecto pertenece a un cliente."
                        action={
                            <Button asChild>
                                <Link href={createClient()}>
                                    Registrar cliente
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <ProjectForm
                        clients={clients}
                        selectedClient={selectedClient}
                        options={options}
                        canViewBudget={can.viewBudget}
                    />
                )}
            </div>
        </>
    );
}

ProjectsCreate.layout = {
    breadcrumbs: [
        { title: 'Sistemas a la medida', href: index() },
        { title: 'Nuevo proyecto', href: create() },
    ],
};
