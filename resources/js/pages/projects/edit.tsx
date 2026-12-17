import { Head, setLayoutProps } from '@inertiajs/react';
import { ProjectForm } from '@/components/projects/project-form';
import { PageHeader } from '@/components/records/page-header';
import { edit, index, show } from '@/routes/projects';
import type { ProjectFormOptions, ProjectFormValues } from '@/types';

type Props = {
    project: ProjectFormValues;
    options: ProjectFormOptions;
    can: { viewBudget: boolean };
};

export default function ProjectsEdit({ project, options, can }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Sistemas a la medida', href: index() },
            { title: project.code, href: show(project.id) },
            { title: 'Editar', href: edit(project.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${project.code}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader eyebrow={project.code} title="Editar proyecto" />
                <ProjectForm
                    project={project}
                    options={options}
                    canViewBudget={can.viewBudget}
                />
            </div>
        </>
    );
}
