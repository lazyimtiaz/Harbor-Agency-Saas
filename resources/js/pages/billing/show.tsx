import { Head, router, usePage } from '@inertiajs/react';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';

type Plan = { name: string; price_cents: number; seats: number; clients: number; projects: number };

type Props = {
    plan: string;
    plans: Record<string, Plan>;
    usage: {
        seats: number;
        seatLimit: number;
        clients: number;
        clientLimit: number;
        projects: number;
        projectLimit: number;
    };
    stripeConfigured: boolean;
    payments: { id: number; number: string; status: string; total_cents: number }[];
};

export default function BillingShow({ plan, plans, usage, stripeConfigured, payments }: Props) {
    const slug = usePage().props.currentTeam?.slug;

    return (
        <>
            <Head title="Billing" />
            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">Billing</h1>
                    <p className="text-muted-foreground text-sm">Plan limits and recent invoices for this agency.</p>
                </div>
                {!stripeConfigured ? (
                    <p className="rounded-xl border p-4 text-sm" role="status">
                        Live checkout needs Stripe keys. Plan changes are stored locally until those keys are set.
                    </p>
                ) : null}
                <dl className="grid gap-3 md:grid-cols-3">
                    <div className="rounded-xl border p-4">
                        <dt className="text-muted-foreground text-sm">Seats</dt>
                        <dd>
                            {usage.seats}/{usage.seatLimit}
                        </dd>
                    </div>
                    <div className="rounded-xl border p-4">
                        <dt className="text-muted-foreground text-sm">Clients</dt>
                        <dd>
                            {usage.clients}/{usage.clientLimit}
                        </dd>
                    </div>
                    <div className="rounded-xl border p-4">
                        <dt className="text-muted-foreground text-sm">Projects</dt>
                        <dd>
                            {usage.projects}/{usage.projectLimit}
                        </dd>
                    </div>
                </dl>
                <div className="grid gap-3 md:grid-cols-3">
                    {Object.entries(plans).map(([key, item]) => (
                        <section key={key} className="rounded-xl border p-4" aria-labelledby={`plan-${key}`}>
                            <h2 id={`plan-${key}`} className="font-medium">
                                {item.name}
                            </h2>
                            <p className="text-sm">{formatMoney(item.price_cents)} / month</p>
                            <p className="text-muted-foreground text-sm">
                                {item.seats} seats · {item.clients} clients · {item.projects} projects
                            </p>
                            <Button
                                className="mt-3"
                                variant={plan === key ? 'secondary' : 'default'}
                                disabled={plan === key}
                                onClick={() => router.post(`/${slug}/billing`, { plan: key })}
                            >
                                {plan === key ? 'Current plan' : `Choose ${item.name}`}
                            </Button>
                        </section>
                    ))}
                </div>
                <section className="rounded-xl border p-4" aria-labelledby="billing-invoices">
                    <h2 id="billing-invoices" className="mb-2 font-medium">
                        Recent invoices
                    </h2>
                    {payments.length === 0 ? (
                        <EmptyState title="No invoices yet" body="Issued invoices will be listed here." />
                    ) : (
                        <ul className="grid gap-1 text-sm">
                            {payments.map((invoice) => (
                                <li key={invoice.id}>
                                    {invoice.number} · {invoice.status} · {formatMoney(invoice.total_cents)}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
