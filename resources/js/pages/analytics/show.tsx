import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/empty-state';
import { formatMoney } from '@/lib/money';

type Props = {
    projects: { id: number; name: string; budget_cents: number; cost_cents: number; profit_cents: number }[];
    workload: { assignee_id: number; open_tasks: number; assignee: { name: string } | null }[];
    overdue: { id: number; title: string; due_on: string; project: { name: string } | null }[];
};

export default function AnalyticsShow({ projects, workload, overdue }: Props) {
    return (
        <>
            <Head title="Analytics" />
            <div className="flex flex-col gap-4 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">Analytics</h1>
                    <p className="text-muted-foreground text-sm">Profitability, workload, and overdue delivery.</p>
                </div>
                <div className="grid gap-4 md:grid-cols-3">
                    <section className="rounded-xl border p-4" aria-labelledby="profit-heading">
                        <h2 id="profit-heading" className="mb-3 font-semibold">
                            Profitability
                        </h2>
                        {projects.length === 0 ? (
                            <EmptyState title="No projects" body="Profit appears once projects have a budget." />
                        ) : (
                            <ul className="grid gap-2 text-sm">
                                {projects.map((project) => (
                                    <li key={project.id}>
                                        {project.name}: {formatMoney(project.profit_cents)}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                    <section className="rounded-xl border p-4" aria-labelledby="workload-heading">
                        <h2 id="workload-heading" className="mb-3 font-semibold">
                            Workload
                        </h2>
                        {workload.length === 0 ? (
                            <EmptyState title="No assigned work" body="Open tasks with an assignee show up here." />
                        ) : (
                            <ul className="grid gap-2 text-sm">
                                {workload.map((row) => (
                                    <li key={row.assignee_id}>
                                        {row.assignee?.name ?? 'Unassigned'}: {row.open_tasks} open
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                    <section className="rounded-xl border p-4" aria-labelledby="analytics-overdue">
                        <h2 id="analytics-overdue" className="mb-3 font-semibold">
                            Overdue tasks
                        </h2>
                        {overdue.length === 0 ? (
                            <EmptyState title="Nothing overdue" body="Tasks past their due date are listed here." />
                        ) : (
                            <ul className="grid gap-2 text-sm">
                                {overdue.map((task) => (
                                    <li key={task.id}>
                                        {task.title} · {task.project?.name} · {task.due_on.slice(0, 10)}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}
