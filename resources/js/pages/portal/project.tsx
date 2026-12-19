import { Head, router, usePage } from '@inertiajs/react';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';

type Props = {
    project: {
        id: number;
        name: string;
        description: string | null;
        milestones: { id: number; name: string; completed_at: string | null }[];
        tasks: { id: number; title: string; status: string }[];
        deliverables: { id: number; title: string; status: string }[];
    };
};

export default function PortalProject({ project }: Props) {
    const slug = usePage().props.currentTeam?.slug;
    const done = project.tasks.filter((task) => task.status === 'done').length;

    return (
        <>
            <Head title={project.name} />
            <div className="flex flex-col gap-4 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">{project.name}</h1>
                    <p className="text-muted-foreground text-sm">
                        {done} of {project.tasks.length} tasks complete
                    </p>
                    {project.description ? <p className="mt-2 text-sm">{project.description}</p> : null}
                </div>
                <section className="rounded-xl border p-4" aria-labelledby="portal-progress">
                    <h2 id="portal-progress" className="font-medium">
                        Progress
                    </h2>
                    {project.tasks.length === 0 ? (
                        <EmptyState title="No tasks yet" body="Task progress will show here as work starts." />
                    ) : (
                        <ul className="mt-2 grid gap-1">
                            {project.tasks.map((task) => (
                                <li key={task.id} className="text-sm">
                                    {task.title} · {task.status.replace('_', ' ')}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
                <section className="rounded-xl border p-4" aria-labelledby="portal-milestones">
                    <h2 id="portal-milestones" className="font-medium">
                        Milestones
                    </h2>
                    <ul className="mt-2 grid gap-1 text-sm">
                        {project.milestones.map((milestone) => (
                            <li key={milestone.id}>
                                {milestone.name}
                                {milestone.completed_at ? ' · done' : ' · open'}
                            </li>
                        ))}
                    </ul>
                </section>
                <section className="rounded-xl border p-4" aria-labelledby="portal-deliverables">
                    <h2 id="portal-deliverables" className="font-medium">
                        Deliverables
                    </h2>
                    {project.deliverables.length === 0 ? (
                        <EmptyState title="No deliverables" body="Items waiting for your review will appear here." />
                    ) : (
                        <ul>
                            {project.deliverables.map((deliverable) => (
                                <li key={deliverable.id} className="flex items-center justify-between gap-3 py-2">
                                    <span>
                                        {deliverable.title} · {deliverable.status}
                                    </span>
                                    {deliverable.status === 'pending' ? (
                                        <span className="flex gap-2">
                                            <Button
                                                size="sm"
                                                onClick={() =>
                                                    router.post(`/${slug}/portal/deliverables/${deliverable.id}`, {
                                                        status: 'approved',
                                                    })
                                                }
                                            >
                                                Approve {deliverable.title}
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="secondary"
                                                onClick={() =>
                                                    router.post(`/${slug}/portal/deliverables/${deliverable.id}`, {
                                                        status: 'rejected',
                                                    })
                                                }
                                            >
                                                Reject {deliverable.title}
                                            </Button>
                                        </span>
                                    ) : null}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
