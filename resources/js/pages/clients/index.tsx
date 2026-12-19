import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Client = {
    id: number;
    name: string;
    email: string | null;
    company: string | null;
    projects_count: number;
};

type Props = {
    clients: { data: Client[] };
    filters: { search: string };
};

export default function ClientsIndex({ clients, filters }: Props) {
    const slug = usePage().props.currentTeam?.slug;
    const [search, setSearch] = useState(filters.search);

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.post(`/${slug}/clients`, Object.fromEntries(form));
        event.currentTarget.reset();
    }

    return (
        <>
            <Head title="Clients" />
            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">Clients</h1>
                    <p className="text-muted-foreground text-sm">
                        Companies and contacts this agency works with.
                    </p>
                </div>
                <form
                    className="flex gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        router.get(`/${slug}/clients`, { search });
                    }}
                >
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Search clients"
                    />
                    <Button type="submit" variant="secondary">
                        Search
                    </Button>
                </form>
                <form onSubmit={submit} className="grid gap-3 rounded-xl border p-4 md:grid-cols-4">
                    <div className="grid gap-1">
                        <Label htmlFor="name">Name</Label>
                        <Input id="name" name="name" required />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="email">Email</Label>
                        <Input id="email" name="email" type="email" />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="company">Company</Label>
                        <Input id="company" name="company" />
                    </div>
                    <div className="flex items-end">
                        <Button type="submit">Add client</Button>
                    </div>
                </form>
                <div className="overflow-hidden rounded-xl border">
                    {clients.data.map((client) => (
                        <Link
                            key={client.id}
                            href={`/${slug}/clients/${client.id}`}
                            className="flex items-center justify-between border-b px-4 py-3 last:border-b-0"
                        >
                            <span>
                                <span className="font-medium">{client.name}</span>
                                <span className="text-muted-foreground ml-2 text-sm">
                                    {client.company ?? client.email}
                                </span>
                            </span>
                            <span className="text-sm">{client.projects_count} projects</span>
                        </Link>
                    ))}
                </div>
            </div>
        </>
    );
}
