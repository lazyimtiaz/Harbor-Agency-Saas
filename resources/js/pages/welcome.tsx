import { Head, Link, usePage } from '@inertiajs/react';
import { dashboard, login, register } from '@/routes';

export default function Welcome() {
    const { auth, currentTeam } = usePage().props;
    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';

    return (
        <>
            <Head title="Welcome" />
            <div className="bg-background text-foreground flex min-h-screen flex-col">
                <header className="flex items-center justify-between px-6 py-5">
                    <p className="text-lg font-semibold">Harbor</p>
                    <nav aria-label="Account" className="flex items-center gap-3">
                        {auth.user ? (
                            <Link
                                href={dashboardUrl}
                                className="bg-primary text-primary-foreground rounded-md px-4 py-2 text-sm font-medium"
                            >
                                Open workspace
                            </Link>
                        ) : (
                            <>
                                <Link href={login()} className="rounded-md px-4 py-2 text-sm font-medium">
                                    Log in
                                </Link>
                                <Link
                                    href={register()}
                                    className="bg-primary text-primary-foreground rounded-md px-4 py-2 text-sm font-medium"
                                >
                                    Register
                                </Link>
                            </>
                        )}
                    </nav>
                </header>
                <main className="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center gap-10 px-6 py-12">
                    <div className="max-w-2xl">
                        <h1 className="text-4xl font-semibold tracking-tight md:text-5xl">
                            Run the agency from one workspace.
                        </h1>
                        <p className="text-muted-foreground mt-4 max-w-xl text-lg">
                            Harbor keeps clients, projects, invoices, and the client portal together, with each agency
                            seeing only its own work.
                        </p>
                    </div>
                    <ul className="grid gap-4 md:grid-cols-3">
                        <li className="rounded-xl border p-5">
                            <h2 className="font-medium">Delivery</h2>
                            <p className="text-muted-foreground mt-2 text-sm">
                                Plan projects on a board, track milestones, and keep task dependencies visible.
                            </p>
                        </li>
                        <li className="rounded-xl border p-5">
                            <h2 className="font-medium">Client portal</h2>
                            <p className="text-muted-foreground mt-2 text-sm">
                                Clients review progress, approve deliverables, and download their invoices.
                            </p>
                        </li>
                        <li className="rounded-xl border p-5">
                            <h2 className="font-medium">Billing</h2>
                            <p className="text-muted-foreground mt-2 text-sm">
                                Issue invoices, watch plan limits, and keep payment history with the agency.
                            </p>
                        </li>
                    </ul>
                </main>
            </div>
        </>
    );
}
