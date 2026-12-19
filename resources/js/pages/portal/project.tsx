import { Head, router, usePage } from '@inertiajs/react';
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

    return (
        <>
            <Head title={project.name} />
            <div className="flex flex-col gap-4 p-4">
                <h1 className="text-2xl font-semibold">{project.name}</h1>
                <p className="text-sm">{project.description}</p>
                <section className="rounded-xl border p-4">
                    <h2 className="font-medium">Progress</h2>
                    {project.tasks.map((task) => (
                        <p key={task.id} className="text-sm">
                            {task.title} · {task.status}
                        </p>
                    ))}
                </section>
                <section className="rounded-xl border p-4">
                    <h2 className="font-medium">Deliverables</h2>
                    {project.deliverables.map((deliverable) => (
                        <div key={deliverable.id} className="flex items-center justify-between py-2">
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
                                        Approve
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
                                        Reject
                                    </Button>
                                </span>
                            ) : null}
                        </div>
                    ))}
                </section>
            </div>
        </>
    );
}
