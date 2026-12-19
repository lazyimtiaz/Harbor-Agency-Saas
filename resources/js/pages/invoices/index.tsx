import { Head, router, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Props = {
    invoices: {
        data: {
            id: number;
            number: string;
            status: string;
            total_cents: number;
            client: { name: string };
        }[];
    };
    clients: { id: number; name: string }[];
};

export default function InvoicesIndex({ invoices, clients }: Props) {
    const slug = usePage().props.currentTeam?.slug;

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.post(`/${slug}/invoices`, {
            client_id: form.get('client_id'),
            due_on: form.get('due_on'),
            lines: [
                {
                    description: form.get('description'),
                    quantity: Number(form.get('quantity')),
                    unit_cents: Number(form.get('unit_cents')),
                },
            ],
        });
    }

    return (
        <>
            <Head title="Invoices" />
            <div className="flex flex-col gap-6 p-4">
                <h1 className="text-2xl font-semibold">Invoices</h1>
                <form onSubmit={submit} className="grid gap-3 rounded-xl border p-4 md:grid-cols-2">
                    <select name="client_id" required className="border-input h-9 rounded-md border px-3 text-sm">
                        {clients.map((client) => (
                            <option key={client.id} value={client.id}>
                                {client.name}
                            </option>
                        ))}
                    </select>
                    <Input name="due_on" type="date" />
                    <Input name="description" placeholder="Line description" required />
                    <Input name="quantity" type="number" defaultValue={1} min={1} required />
                    <Input name="unit_cents" type="number" placeholder="Unit cents" required />
                    <Button type="submit">Create invoice</Button>
                </form>
                <div className="overflow-hidden rounded-xl border">
                    {invoices.data.map((invoice) => (
                        <div key={invoice.id} className="flex items-center justify-between border-b px-4 py-3 last:border-b-0">
                            <span>
                                {invoice.number} · {invoice.client.name} · {invoice.status}
                            </span>
                            <span className="flex gap-2">
                                <span>${(invoice.total_cents / 100).toFixed(2)}</span>
                                <Button
                                    size="sm"
                                    variant="secondary"
                                    onClick={() => router.post(`/${slug}/invoices/${invoice.id}/send`)}
                                >
                                    Email
                                </Button>
                                <a className="text-sm underline" href={`/${slug}/invoices/${invoice.id}/download`}>
                                    Download
                                </a>
                            </span>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}
