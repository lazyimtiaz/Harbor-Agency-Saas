import { Head, Link, usePage } from '@inertiajs/react';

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
                        {client.company} {client.email}
                    </p>
                </div>
                <section className="rounded-xl border p-4">
                    <h2 className="mb-3 font-medium">Projects</h2>
                    {client.projects.map((project) => (
                        <Link
                            key={project.id}
                            href={`/${slug}/projects/${project.id}`}
                            className="block py-1"
                        >
                            {project.name} · {project.status}
                        </Link>
                    ))}
                </section>
                <section className="rounded-xl border p-4">
                    <h2 className="mb-3 font-medium">Invoices</h2>
                    {client.invoices.map((invoice) => (
                        <p key={invoice.id}>
                            {invoice.number} · {invoice.status} · {invoice.total_cents}
                        </p>
                    ))}
                </section>
            </div>
        </>
    );
}
