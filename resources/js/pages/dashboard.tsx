import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import { dashboard } from '@/routes';
import type { DashboardInvitation } from '@/types';

type TaskRow = {
    id: number;
    title: string;
    due_on: string | null;
    status?: string;
    project: string | null;
    project_id: number;
};

type Props = {
    pendingInvitations?: DashboardInvitation[];
    role?: string | null;
    stats?: { clients: number | null; projects: number; overdue: number; open: number };
    overdueTasks?: TaskRow[];
    openTasks?: TaskRow[];
    projects?: { id: number; name: string; due_on: string | null; client: string | null }[];
};

export default function Dashboard({
    pendingInvitations = [],
    role,
    stats,
    overdueTasks = [],
    openTasks = [],
    projects = [],
}: Props) {
    const [showInvitations, setShowInvitations] = useState(pendingInvitations.length > 0);
    const slug = usePage().props.currentTeam?.slug;

    return (
        <>
            <Head title="Dashboard" />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />
            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">Dashboard</h1>
                    <p className="text-muted-foreground text-sm">
                        {role === 'member'
                            ? 'Work assigned to you, including anything past its due date.'
                            : 'Agency workload, overdue work, and active projects.'}
                    </p>
                </div>
                <dl className="grid gap-4 md:grid-cols-4">
                    {stats?.clients !== null && stats?.clients !== undefined ? (
                        <div className="rounded-xl border p-4">
                            <dt className="text-muted-foreground text-sm">Clients</dt>
                            <dd className="text-2xl font-semibold tabular-nums">{stats.clients}</dd>
                        </div>
                    ) : null}
                    <div className="rounded-xl border p-4">
                        <dt className="text-muted-foreground text-sm">Active projects</dt>
                        <dd className="text-2xl font-semibold tabular-nums">{stats?.projects ?? 0}</dd>
                    </div>
                    <div className="rounded-xl border p-4">
                        <dt className="text-muted-foreground text-sm">Open tasks</dt>
                        <dd className="text-2xl font-semibold tabular-nums">{stats?.open ?? 0}</dd>
                    </div>
                    <div className="rounded-xl border p-4">
                        <dt className="text-muted-foreground text-sm">Overdue tasks</dt>
                        <dd className="text-2xl font-semibold tabular-nums">{stats?.overdue ?? 0}</dd>
                    </div>
                </dl>
                <div className="grid gap-4 lg:grid-cols-2">
                    <section className="rounded-xl border p-4" aria-labelledby="overdue-heading">
                        <h2 id="overdue-heading" className="mb-3 font-medium">
                            Overdue
                        </h2>
                        {overdueTasks.length === 0 ? (
                            <EmptyState title="Nothing overdue" body="Due dates that have passed will show up here." />
                        ) : (
                            <ul className="grid gap-2">
                                {overdueTasks.map((task) => (
                                    <li key={task.id}>
                                        <Link href={`/${slug}/projects/${task.project_id}`} className="block rounded-lg border px-3 py-2">
                                            <span className="font-medium">{task.title}</span>
                                            <span className="text-muted-foreground mt-1 block text-sm">
                                                {task.project} · due {task.due_on ? String(task.due_on).slice(0, 10) : 'unscheduled'}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                    <section className="rounded-xl border p-4" aria-labelledby="open-heading">
                        <h2 id="open-heading" className="mb-3 font-medium">
                            Open work
                        </h2>
                        {openTasks.length === 0 ? (
                            <EmptyState title="No open tasks" body="New tasks appear here until they are marked done." />
                        ) : (
                            <ul className="grid gap-2">
                                {openTasks.map((task) => (
                                    <li key={task.id}>
                                        <Link href={`/${slug}/projects/${task.project_id}`} className="block rounded-lg border px-3 py-2">
                                            <span className="font-medium">{task.title}</span>
                                            <span className="text-muted-foreground mt-1 block text-sm">
                                                {task.project} · {task.status?.replace('_', ' ')}
                                                {task.due_on ? ` · due ${String(task.due_on).slice(0, 10)}` : ''}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
                <section aria-labelledby="projects-heading">
                    <h2 id="projects-heading" className="mb-3 font-medium">
                        Active projects
                    </h2>
                    {projects.length === 0 ? (
                        <EmptyState title="No active projects" body="Create a project to start tracking delivery." />
                    ) : (
                        <ul className="overflow-hidden rounded-xl border">
                            {projects.map((project) => (
                                <li key={project.id} className="border-b last:border-b-0">
                                    <Link href={`/${slug}/projects/${project.id}`} className="flex justify-between px-4 py-3">
                                        <span>
                                            <span className="font-medium">{project.name}</span>
                                            <span className="text-muted-foreground ml-2 text-sm">{project.client}</span>
                                        </span>
                                        <span className="text-sm">
                                            {project.due_on ? String(project.due_on).slice(0, 10) : 'No deadline'}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

Dashboard.layout = (props: { currentTeam?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: props.currentTeam ? dashboard(props.currentTeam.slug) : '/',
        },
    ],
});
