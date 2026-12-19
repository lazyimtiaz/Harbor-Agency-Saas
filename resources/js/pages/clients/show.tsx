import { Head, Link, usePage } from '@inertiajs/react';
import { EmptyState } from '@/components/empty-state';
import { formatMoney } from '@/lib/money';

type Props = {
    client: {
        id: number;
        name: string;
        email: string | null;
        company: string | null;
        projects: { id: number; name: string; status: string }[];
        invoices: { id: number; number: string; status: string; total_cents: number }[];
    };
};

export default function ClientShow({ client }: Props) {
    const slug = usePage().props.currentTeam?.slug;

    return (
        <>
            <Head title={client.name} />
            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">{client.name}</h1>
                    <p className="text-muted-foreground text-sm">
                        {[client.company, client.email].filter(Boolean).join(' · ') || 'No contact details'}
                    </p>
                </div>
                <section className="rounded-xl border p-4" aria-labelledby="client-projects">
                    <h2 id="client-projects" className="mb-3 font-medium">
                        Projects
                    </h2>
                    {client.projects.length === 0 ? (
                        <EmptyState title="No projects" body="Projects for this client will be listed here." />
                    ) : (
                        <ul>
                            {client.projects.map((project) => (
                                <li key={project.id}>
                                    <Link href={`/${slug}/projects/${project.id}`} className="block py-1">
                                        {project.name} · {project.status}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
                <section className="rounded-xl border p-4" aria-labelledby="client-invoices">
                    <h2 id="client-invoices" className="mb-3 font-medium">
                        Invoices
                    </h2>
                    {client.invoices.length === 0 ? (
                        <EmptyState title="No invoices" body="Invoices issued to this client will be listed here." />
                    ) : (
                        <ul>
                            {client.invoices.map((invoice) => (
                                <li key={invoice.id} className="py-1">
                                    {invoice.number} · {invoice.status} · {formatMoney(invoice.total_cents)}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
