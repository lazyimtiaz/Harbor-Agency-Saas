import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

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

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        router.post(`/${slug}/projects`, Object.fromEntries(new FormData(event.currentTarget)));
    }

    return (
        <>
            <Head title="Projects" />
            <div className="flex flex-col gap-6 p-4">
                <h1 className="text-2xl font-semibold">Projects</h1>
                {canManage ? (
                    <form onSubmit={submit} className="grid gap-3 rounded-xl border p-4 md:grid-cols-2">
                        <div className="grid gap-1">
                            <Label htmlFor="name">Project name</Label>
                            <Input id="name" name="name" required />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="client_id">Client</Label>
                            <select
                                id="client_id"
                                name="client_id"
                                required
                                className="border-input h-9 rounded-md border px-3 text-sm"
                            >
                                {clients.map((client) => (
                                    <option key={client.id} value={client.id}>
                                        {client.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="budget_cents">Budget (cents)</Label>
                            <Input id="budget_cents" name="budget_cents" type="number" defaultValue={0} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="due_on">Deadline</Label>
                            <Input id="due_on" name="due_on" type="date" />
                        </div>
                        <Button type="submit">Create project</Button>
                    </form>
                ) : null}
                <div className="overflow-hidden rounded-xl border">
                    {projects.data.map((project) => (
                        <Link
                            key={project.id}
                            href={`/${slug}/projects/${project.id}`}
                            className="flex justify-between border-b px-4 py-3 last:border-b-0"
                        >
                            <span>
                                {project.name}
                                <span className="text-muted-foreground ml-2 text-sm">
                                    {project.client.name}
                                </span>
                            </span>
                            <span className="text-sm">{project.due_on ? project.due_on.slice(0, 10) : 'No deadline'}</span>
                        </Link>
                    ))}
                </div>
            </div>
        </>
    );
}
