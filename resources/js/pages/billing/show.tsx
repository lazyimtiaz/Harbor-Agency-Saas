import { Head, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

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
    const slug = window.location.pathname.split('/')[1];

    return (
        <>
            <Head title="Billing" />
            <div className="flex flex-col gap-6 p-4">
                <h1 className="text-2xl font-semibold">Billing</h1>
                {!stripeConfigured ? (
                    <p className="rounded-xl border p-4 text-sm">
                        Live checkout needs Stripe keys. Plan changes are stored locally until those keys are set.
                    </p>
                ) : null}
                <div className="grid gap-3 md:grid-cols-3">
                    <div className="rounded-xl border p-4">Seats {usage.seats}/{usage.seatLimit}</div>
                    <div className="rounded-xl border p-4">Clients {usage.clients}/{usage.clientLimit}</div>
                    <div className="rounded-xl border p-4">Projects {usage.projects}/{usage.projectLimit}</div>
                </div>
                <div className="grid gap-3 md:grid-cols-3">
                    {Object.entries(plans).map(([key, item]) => (
                        <div key={key} className="rounded-xl border p-4">
                            <h2 className="font-medium">{item.name}</h2>
                            <p className="text-sm">${(item.price_cents / 100).toFixed(2)} / month</p>
                            <p className="text-muted-foreground text-sm">
                                {item.seats} seats · {item.clients} clients · {item.projects} projects
                            </p>
                            <Button
                                className="mt-3"
                                variant={plan === key ? 'secondary' : 'default'}
                                onClick={() => router.post(`/${slug}/billing`, { plan: key })}
                            >
                                {plan === key ? 'Current plan' : 'Choose plan'}
                            </Button>
                        </div>
                    ))}
                </div>
                <section className="rounded-xl border p-4">
                    <h2 className="mb-2 font-medium">Recent invoices</h2>
                    {payments.map((invoice) => (
                        <p key={invoice.id} className="text-sm">
                            {invoice.number} · {invoice.status} · {invoice.total_cents}
                        </p>
                    ))}
                </section>
            </div>
        </>
    );
}
