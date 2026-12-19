import { Head, router, usePage } from '@inertiajs/react';
import { FormEvent, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Task = {
    id: number;
    title: string;
    status: string;
    due_on: string | null;
    assignee: { name: string } | null;
    dependencies: { id: number; title: string }[];
    comments: { id: number; body: string; user: { name: string } }[];
};

type Props = {
    project: {
        id: number;
        name: string;
        description: string | null;
        due_on: string | null;
        client: { name: string };
        milestones: { id: number; name: string; due_on: string | null; completed_at: string | null }[];
        deliverables: { id: number; title: string; status: string }[];
        tasks: Task[];
    };
    members: { id: number; name: string }[];
    canManage: boolean;
};

const columns = [
    ['backlog', 'Backlog'],
    ['in_progress', 'In progress'],
    ['review', 'Review'],
    ['done', 'Done'],
] as const;

export default function ProjectShow({ project, members, canManage }: Props) {
    const page = usePage();
    const slug = page.props.currentTeam?.slug;
    const teamId = page.props.currentTeam?.id;

    useEffect(() => {
        const echo = (window as Window & { Echo?: { private: (channel: string) => { listen: (event: string, cb: () => void) => void } } }).Echo;
        if (!echo || !teamId) {
            return;
        }
        echo.private(`team.${teamId}`).listen('.App\\Events\\TaskUpdated', () => {
            router.reload({ only: ['project'] });
        });
    }, [teamId]);

    function post(url: string, event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        router.post(url, Object.fromEntries(new FormData(event.currentTarget)));
        event.currentTarget.reset();
    }

    return (
        <>
            <Head title={project.name} />
            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">{project.name}</h1>
                    <p className="text-muted-foreground text-sm">
                        {project.client.name} · due {project.due_on ? project.due_on.slice(0, 10) : 'unscheduled'}
                    </p>
                    <p className="mt-2 text-sm">{project.description}</p>
                </div>

                <div className="grid gap-4 md:grid-cols-4">
                    {columns.map(([status, label]) => (
                        <section key={status} className="rounded-xl border p-3">
                            <h2 className="mb-3 text-sm font-medium">{label}</h2>
                            <div className="flex flex-col gap-2">
                                {project.tasks
                                    .filter((task) => task.status === status)
                                    .map((task) => (
                                        <article key={task.id} className="rounded-lg border p-3 text-sm">
                                            <p className="font-medium">{task.title}</p>
                                            <p className="text-muted-foreground">
                                                {task.assignee?.name ?? 'Unassigned'}
                                            </p>
                                            {task.dependencies.length > 0 ? (
                                                <p className="text-xs">
                                                    Depends on {task.dependencies.map((item) => item.title).join(', ')}
                                                </p>
                                            ) : null}
                                            <div className="mt-2 flex flex-wrap gap-1">
                                                {columns
                                                    .filter(([next]) => next !== task.status)
                                                    .map(([next, nextLabel]) => (
                                                        <Button
                                                            key={next}
                                                            size="sm"
                                                            variant="secondary"
                                                            onClick={() =>
                                                                router.patch(`/${slug}/tasks/${task.id}`, {
                                                                    status: next,
                                                                })
                                                            }
                                                        >
                                                            {nextLabel}
                                                        </Button>
                                                    ))}
                                            </div>
                                            <form
                                                className="mt-2 flex gap-1"
                                                onSubmit={(event) =>
                                                    post(`/${slug}/tasks/${task.id}/comments`, event)
                                                }
                                            >
                                                <Input name="body" placeholder="Comment" required />
                                                <Button type="submit" size="sm">
                                                    Send
                                                </Button>
                                            </form>
                                            {task.comments.map((comment) => (
                                                <p key={comment.id} className="mt-1 text-xs">
                                                    {comment.user.name}: {comment.body}
                                                </p>
                                            ))}
                                        </article>
                                    ))}
                            </div>
                        </section>
                    ))}
                </div>

                {canManage ? (
                    <div className="grid gap-4 md:grid-cols-3">
                        <form
                            className="grid gap-2 rounded-xl border p-4"
                            onSubmit={(event) => post(`/${slug}/projects/${project.id}/tasks`, event)}
                        >
                            <h2 className="font-medium">New task</h2>
                            <Input name="title" placeholder="Title" required />
                            <Input name="due_on" type="date" />
                            <select name="assignee_id" className="border-input h-9 rounded-md border px-3 text-sm">
                                <option value="">Unassigned</option>
                                {members.map((member) => (
                                    <option key={member.id} value={member.id}>
                                        {member.name}
                                    </option>
                                ))}
                            </select>
                            <select name="depends_on_task_id" className="border-input h-9 rounded-md border px-3 text-sm">
                                <option value="">No dependency</option>
                                {project.tasks.map((task) => (
                                    <option key={task.id} value={task.id}>
                                        {task.title}
                                    </option>
                                ))}
                            </select>
                            <Button type="submit">Add task</Button>
                        </form>
                        <form
                            className="grid gap-2 rounded-xl border p-4"
                            onSubmit={(event) => post(`/${slug}/projects/${project.id}/milestones`, event)}
                        >
                            <h2 className="font-medium">Milestone</h2>
                            <Input name="name" required />
                            <Input name="due_on" type="date" />
                            <Button type="submit">Add milestone</Button>
                            {project.milestones.map((milestone) => (
                                <p key={milestone.id} className="text-sm">
                                    {milestone.name} {milestone.completed_at ? '· done' : ''}
                                </p>
                            ))}
                        </form>
                        <form
                            className="grid gap-2 rounded-xl border p-4"
                            onSubmit={(event) => post(`/${slug}/projects/${project.id}/deliverables`, event)}
                        >
                            <h2 className="font-medium">Deliverable</h2>
                            <Input name="title" required />
                            <Button type="submit">Add deliverable</Button>
                            {project.deliverables.map((deliverable) => (
                                <p key={deliverable.id} className="text-sm">
                                    {deliverable.title} · {deliverable.status}
                                </p>
                            ))}
                        </form>
                    </div>
                ) : null}
            </div>
        </>
    );
}
