import { Head, Link, usePage } from '@inertiajs/react';

type Props = {
    projects: { id: number; name: string; status: string; tasks_count: number }[];
    invoices: { id: number; number: string; status: string; total_cents: number }[];
};

export default function PortalDashboard({ projects, invoices }: Props) {
    const slug = usePage().props.currentTeam?.slug;

    return (
        <>
            <Head title="Client portal" />
            <div className="flex flex-col gap-6 p-4">
                <h1 className="text-2xl font-semibold">Your projects</h1>
                {projects.map((project) => (
                    <Link key={project.id} href={`/${slug}/portal/projects/${project.id}`} className="rounded-xl border p-4">
                        {project.name} · {project.tasks_count} tasks
                    </Link>
                ))}
                <section className="rounded-xl border p-4">
                    <h2 className="mb-2 font-medium">Invoices</h2>
                    {invoices.map((invoice) => (
                        <p key={invoice.id} className="text-sm">
                            {invoice.number} · {invoice.status} ·{' '}
                            <a className="underline" href={`/${slug}/invoices/${invoice.id}/download`}>
                                Download
                            </a>
                        </p>
                    ))}
                </section>
            </div>
        </>
    );
}
