import { Head, Link, usePage } from '@inertiajs/react';
import { EmptyState } from '@/components/empty-state';
import { formatMoney } from '@/lib/money';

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
                <div>
                    <h1 className="text-2xl font-semibold">Your projects</h1>
                    <p className="text-muted-foreground text-sm">Progress, approvals, and invoices for your work.</p>
                </div>
                {projects.length === 0 ? (
                    <EmptyState title="No projects yet" body="Projects shared with you will appear here." />
                ) : (
                    <ul className="grid gap-3">
                        {projects.map((project) => (
                            <li key={project.id}>
                                <Link href={`/${slug}/portal/projects/${project.id}`} className="block rounded-xl border p-4">
                                    <span className="font-medium">{project.name}</span>
                                    <span className="text-muted-foreground mt-1 block text-sm">
                                        {project.status} · {project.tasks_count} tasks
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                <section className="rounded-xl border p-4" aria-labelledby="portal-invoices">
                    <h2 id="portal-invoices" className="mb-2 font-medium">
                        Invoices
                    </h2>
                    {invoices.length === 0 ? (
                        <EmptyState title="No invoices" body="Invoices issued to you will appear here." />
                    ) : (
                        <ul className="grid gap-2">
                            {invoices.map((invoice) => (
                                <li key={invoice.id} className="flex items-center justify-between text-sm">
                                    <span>
                                        {invoice.number} · {invoice.status} · {formatMoney(invoice.total_cents)}
                                    </span>
                                    <a className="underline" href={`/${slug}/invoices/${invoice.id}/download`}>
                                        Download {invoice.number}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
