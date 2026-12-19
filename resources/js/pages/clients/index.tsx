import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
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
    const form = useForm({ name: '', email: '', company: '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(`/${slug}/clients`, { onSuccess: () => form.reset() });
    }

    return (
        <>
            <Head title="Clients" />
            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">Clients</h1>
                    <p className="text-muted-foreground text-sm">Companies and contacts this agency works with.</p>
                </div>
                <form
                    className="flex flex-col gap-2 sm:flex-row"
                    onSubmit={(event) => {
                        event.preventDefault();
                        router.get(`/${slug}/clients`, { search });
                    }}
                >
                    <div className="grid flex-1 gap-1">
                        <Label htmlFor="client-search">Search clients</Label>
                        <Input
                            id="client-search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                        />
                    </div>
                    <div className="flex items-end">
                        <Button type="submit" variant="secondary">
                            Search
                        </Button>
                    </div>
                </form>
                <form onSubmit={submit} className="grid gap-3 rounded-xl border p-4 md:grid-cols-4">
                    <div className="grid gap-1">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            required
                            value={form.data.name}
                            aria-invalid={Boolean(form.errors.name)}
                            onChange={(event) => form.setData('name', event.target.value)}
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="email">Email</Label>
                        <Input
                            id="email"
                            name="email"
                            type="email"
                            value={form.data.email}
                            aria-invalid={Boolean(form.errors.email)}
                            onChange={(event) => form.setData('email', event.target.value)}
                        />
                        <InputError message={form.errors.email} />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="company">Company</Label>
                        <Input
                            id="company"
                            name="company"
                            value={form.data.company}
                            onChange={(event) => form.setData('company', event.target.value)}
                        />
                    </div>
                    <div className="flex items-end">
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Adding…' : 'Add client'}
                        </Button>
                    </div>
                </form>
                {clients.data.length === 0 ? (
                    <EmptyState title="No clients yet" body="Add a client to start a project or invoice." />
                ) : (
                    <ul className="overflow-hidden rounded-xl border">
                        {clients.data.map((client) => (
                            <li key={client.id} className="border-b last:border-b-0">
                                <Link
                                    href={`/${slug}/clients/${client.id}`}
                                    className="flex items-center justify-between px-4 py-3"
                                >
                                    <span>
                                        <span className="font-medium">{client.name}</span>
                                        <span className="text-muted-foreground ml-2 text-sm">
                                            {client.company ?? client.email}
                                        </span>
                                    </span>
                                    <span className="text-sm">{client.projects_count} projects</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
