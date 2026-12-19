import { Head, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useEffect } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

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
    const taskForm = useForm({
        title: '',
        due_on: '',
        assignee_id: '',
        depends_on_task_id: '',
    });
    const milestoneForm = useForm({ name: '', due_on: '' });
    const deliverableForm = useForm({ title: '' });

    useEffect(() => {
        const echo = (window as Window & {
            Echo?: {
                private: (channel: string) => { listen: (event: string, cb: () => void) => void };
                leave: (channel: string) => void;
            };
        }).Echo;
        if (!echo || !teamId) {
            return;
        }
        const channel = `team.${teamId}`;
        echo.private(channel).listen('.App\\Events\\TaskUpdated', () => {
            router.reload({ only: ['project'] });
        });

        return () => echo.leave(channel);
    }, [teamId]);

    function move(task: Task, status: string) {
        router.patch(`/${slug}/tasks/${task.id}`, { status });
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
                    {project.description ? <p className="mt-2 text-sm">{project.description}</p> : null}
                    <InputError message={page.props.errors.status} />
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {columns.map(([status, label]) => {
                        const tasks = project.tasks.filter((task) => task.status === status);

                        return (
                            <section key={status} className="rounded-xl border p-3" aria-labelledby={`column-${status}`}>
                                <h2 id={`column-${status}`} className="mb-3 text-sm font-medium">
                                    {label}
                                    <span className="text-muted-foreground ml-2">{tasks.length}</span>
                                </h2>
                                <div className="flex flex-col gap-2">
                                    {tasks.length === 0 ? (
                                        <p className="text-muted-foreground text-sm">No tasks</p>
                                    ) : null}
                                    {tasks.map((task) => (
                                        <article key={task.id} className="rounded-lg border p-3 text-sm">
                                            <h3 className="font-medium">{task.title}</h3>
                                            <p className="text-muted-foreground">
                                                {task.assignee?.name ?? 'Unassigned'}
                                                {task.due_on ? ` · due ${task.due_on.slice(0, 10)}` : ''}
                                            </p>
                                            {task.dependencies.length > 0 ? (
                                                <p className="text-xs">
                                                    Depends on {task.dependencies.map((item) => item.title).join(', ')}
                                                </p>
                                            ) : null}
                                            <div className="mt-2 grid gap-1">
                                                <Label htmlFor={`move-${task.id}`}>Move {task.title}</Label>
                                                <select
                                                    id={`move-${task.id}`}
                                                    className="border-input bg-background h-9 rounded-md border px-3 text-sm"
                                                    value={task.status}
                                                    onChange={(event) => move(task, event.target.value)}
                                                >
                                                    {columns.map(([next, nextLabel]) => (
                                                        <option key={next} value={next}>
                                                            {nextLabel}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                            <CommentForm slug={slug} task={task} />
                                            {task.comments.map((comment) => (
                                                <p key={comment.id} className="mt-1 text-xs">
                                                    <span className="font-medium">{comment.user.name}</span>: {comment.body}
                                                </p>
                                            ))}
                                        </article>
                                    ))}
                                </div>
                            </section>
                        );
                    })}
                </div>

                {canManage ? (
                    <div className="grid gap-4 md:grid-cols-3">
                        <form
                            className="grid gap-2 rounded-xl border p-4"
                            onSubmit={(event: FormEvent) => {
                                event.preventDefault();
                                taskForm.post(`/${slug}/projects/${project.id}/tasks`, {
                                    onSuccess: () => taskForm.reset(),
                                });
                            }}
                        >
                            <h2 className="font-medium">New task</h2>
                            <Label htmlFor="task-title">Title</Label>
                            <Input
                                id="task-title"
                                required
                                value={taskForm.data.title}
                                onChange={(event) => taskForm.setData('title', event.target.value)}
                            />
                            <InputError message={taskForm.errors.title} />
                            <Label htmlFor="task-due">Due date</Label>
                            <Input
                                id="task-due"
                                type="date"
                                value={taskForm.data.due_on}
                                onChange={(event) => taskForm.setData('due_on', event.target.value)}
                            />
                            <Label htmlFor="task-assignee">Assignee</Label>
                            <select
                                id="task-assignee"
                                className="border-input bg-background h-9 rounded-md border px-3 text-sm"
                                value={taskForm.data.assignee_id}
                                onChange={(event) => taskForm.setData('assignee_id', event.target.value)}
                            >
                                <option value="">Unassigned</option>
                                {members.map((member) => (
                                    <option key={member.id} value={member.id}>
                                        {member.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={taskForm.errors.assignee_id} />
                            <Label htmlFor="task-dependency">Depends on</Label>
                            <select
                                id="task-dependency"
                                className="border-input bg-background h-9 rounded-md border px-3 text-sm"
                                value={taskForm.data.depends_on_task_id}
                                onChange={(event) => taskForm.setData('depends_on_task_id', event.target.value)}
                            >
                                <option value="">No dependency</option>
                                {project.tasks.map((task) => (
                                    <option key={task.id} value={task.id}>
                                        {task.title}
                                    </option>
                                ))}
                            </select>
                            <Button type="submit" disabled={taskForm.processing}>
                                {taskForm.processing ? 'Adding…' : 'Add task'}
                            </Button>
                        </form>
                        <form
                            className="grid gap-2 rounded-xl border p-4"
                            onSubmit={(event: FormEvent) => {
                                event.preventDefault();
                                milestoneForm.post(`/${slug}/projects/${project.id}/milestones`, {
                                    onSuccess: () => milestoneForm.reset(),
                                });
                            }}
                        >
                            <h2 className="font-medium">Milestones</h2>
                            <Label htmlFor="milestone-name">Name</Label>
                            <Input
                                id="milestone-name"
                                required
                                value={milestoneForm.data.name}
                                onChange={(event) => milestoneForm.setData('name', event.target.value)}
                            />
                            <Label htmlFor="milestone-due">Due date</Label>
                            <Input
                                id="milestone-due"
                                type="date"
                                value={milestoneForm.data.due_on}
                                onChange={(event) => milestoneForm.setData('due_on', event.target.value)}
                            />
                            <Button type="submit" disabled={milestoneForm.processing}>
                                Add milestone
                            </Button>
                            <ul className="grid gap-2">
                                {project.milestones.map((milestone) => (
                                    <li key={milestone.id} className="flex items-center justify-between gap-2 text-sm">
                                        <span>
                                            {milestone.name}
                                            {milestone.completed_at ? ' · done' : ''}
                                        </span>
                                        {!milestone.completed_at ? (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="secondary"
                                                onClick={() => router.patch(`/${slug}/milestones/${milestone.id}/complete`)}
                                            >
                                                Complete {milestone.name}
                                            </Button>
                                        ) : null}
                                    </li>
                                ))}
                            </ul>
                        </form>
                        <form
                            className="grid gap-2 rounded-xl border p-4"
                            onSubmit={(event: FormEvent) => {
                                event.preventDefault();
                                deliverableForm.post(`/${slug}/projects/${project.id}/deliverables`, {
                                    onSuccess: () => deliverableForm.reset(),
                                });
                            }}
                        >
                            <h2 className="font-medium">Deliverables</h2>
                            <Label htmlFor="deliverable-title">Title</Label>
                            <Input
                                id="deliverable-title"
                                required
                                value={deliverableForm.data.title}
                                onChange={(event) => deliverableForm.setData('title', event.target.value)}
                            />
                            <Button type="submit" disabled={deliverableForm.processing}>
                                Add deliverable
                            </Button>
                            <ul className="grid gap-1 text-sm">
                                {project.deliverables.map((deliverable) => (
                                    <li key={deliverable.id}>
                                        {deliverable.title} · {deliverable.status}
                                    </li>
                                ))}
                            </ul>
                        </form>
                    </div>
                ) : null}
            </div>
        </>
    );
}

function CommentForm({ slug, task }: { slug?: string; task: Task }) {
    const form = useForm({ body: '' });

    return (
        <form
            className="mt-2 flex gap-1"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(`/${slug}/tasks/${task.id}/comments`, { onSuccess: () => form.reset() });
            }}
        >
            <Label htmlFor={`comment-${task.id}`} className="sr-only">
                Comment on {task.title}
            </Label>
            <Input
                id={`comment-${task.id}`}
                required
                value={form.data.body}
                onChange={(event) => form.setData('body', event.target.value)}
            />
            <Button type="submit" size="sm" disabled={form.processing}>
                Send
            </Button>
        </form>
    );
}
