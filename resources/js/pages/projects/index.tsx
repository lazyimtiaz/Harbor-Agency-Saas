import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dollarsToCents } from '@/lib/money';

type Props = {
    projects: {
        data: {
            id: number;
            name: string;
            status: string;
            due_on: string | null;
            client: { name: string };
        }[];
    };
    clients: { id: number; name: string }[];
    canManage: boolean;
};

export default function ProjectsIndex({ projects, clients, canManage }: Props) {
    const slug = usePage().props.currentTeam?.slug;
    const form = useForm({
        name: '',
        client_id: clients[0]?.id ? String(clients[0].id) : '',
        budget: '0',
        due_on: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.transform((data) => ({
            name: data.name,
            client_id: data.client_id,
            budget_cents: dollarsToCents(data.budget),
            due_on: data.due_on || null,
        }));
        form.post(`/${slug}/projects`);
    }

    return (
        <>
            <Head title="Projects" />
            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">Projects</h1>
                    <p className="text-muted-foreground text-sm">Active delivery work for this agency.</p>
                </div>
                {canManage ? (
                    <form onSubmit={submit} className="grid gap-3 rounded-xl border p-4 md:grid-cols-2">
                        <div className="grid gap-1">
                            <Label htmlFor="name">Project name</Label>
                            <Input
                                id="name"
                                required
                                value={form.data.name}
                                aria-invalid={Boolean(form.errors.name)}
                                onChange={(event) => form.setData('name', event.target.value)}
                            />
                            <InputError message={form.errors.name} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="client_id">Client</Label>
                            <select
                                id="client_id"
                                required
                                value={form.data.client_id}
                                onChange={(event) => form.setData('client_id', event.target.value)}
                                className="border-input bg-background h-9 rounded-md border px-3 text-sm"
                            >
                                {clients.map((client) => (
                                    <option key={client.id} value={client.id}>
                                        {client.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors.client_id} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="budget">Budget (USD)</Label>
                            <Input
                                id="budget"
                                type="number"
                                min="0"
                                step="0.01"
                                value={form.data.budget}
                                onChange={(event) => form.setData('budget', event.target.value)}
                            />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="due_on">Deadline</Label>
                            <Input
                                id="due_on"
                                type="date"
                                value={form.data.due_on}
                                onChange={(event) => form.setData('due_on', event.target.value)}
                            />
                        </div>
                        <Button type="submit" disabled={form.processing || clients.length === 0}>
                            {form.processing ? 'Creating…' : 'Create project'}
                        </Button>
                    </form>
                ) : null}
                {projects.data.length === 0 ? (
                    <EmptyState title="No projects" body="Projects you can open will be listed here." />
                ) : (
                    <ul className="overflow-hidden rounded-xl border">
                        {projects.data.map((project) => (
                            <li key={project.id} className="border-b last:border-b-0">
                                <Link href={`/${slug}/projects/${project.id}`} className="flex justify-between px-4 py-3">
                                    <span>
                                        <span className="font-medium">{project.name}</span>
                                        <span className="text-muted-foreground ml-2 text-sm">{project.client.name}</span>
                                    </span>
                                    <span className="text-sm">
                                        {project.due_on ? project.due_on.slice(0, 10) : 'No deadline'}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
