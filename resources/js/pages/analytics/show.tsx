import { Head } from '@inertiajs/react';

type Props = {
    projects: { id: number; name: string; budget_cents: number; cost_cents: number; profit_cents: number }[];
    workload: { assignee_id: number; open_tasks: number; assignee: { name: string } | null }[];
    overdue: { id: number; title: string; due_on: string; project: { name: string } | null }[];
};

export default function AnalyticsShow({ projects, workload, overdue }: Props) {
    return (
        <>
            <Head title="Analytics" />
            <div className="grid gap-4 p-4 md:grid-cols-3">
                <section className="rounded-xl border p-4">
                    <h1 className="mb-3 font-semibold">Profitability</h1>
                    {projects.map((project) => (
                        <p key={project.id} className="text-sm">
                            {project.name}: ${(project.profit_cents / 100).toFixed(2)}
                        </p>
                    ))}
                </section>
                <section className="rounded-xl border p-4">
                    <h2 className="mb-3 font-semibold">Workload</h2>
                    {workload.map((row) => (
                        <p key={row.assignee_id} className="text-sm">
                            {row.assignee?.name ?? 'Unassigned'}: {row.open_tasks} open
                        </p>
                    ))}
                </section>
                <section className="rounded-xl border p-4">
                    <h2 className="mb-3 font-semibold">Overdue tasks</h2>
                    {overdue.map((task) => (
                        <p key={task.id} className="text-sm">
                            {task.title} · {task.project?.name} · {task.due_on.slice(0, 10)}
                        </p>
                    ))}
                </section>
            </div>
        </>
    );
}
