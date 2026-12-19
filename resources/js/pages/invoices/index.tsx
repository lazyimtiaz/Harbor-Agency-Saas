import { Head, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dollarsToCents, formatMoney } from '@/lib/money';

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
    const page = usePage();
    const slug = page.props.currentTeam?.slug;
    const errors = page.props.errors as Record<string, string>;
    const form = useForm({
        client_id: clients[0]?.id ? String(clients[0].id) : '',
        due_on: '',
        description: '',
        quantity: '1',
        unit_dollars: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.transform((data) => ({
            client_id: data.client_id,
            due_on: data.due_on || null,
            lines: [
                {
                    description: data.description,
                    quantity: Number(data.quantity),
                    unit_cents: dollarsToCents(data.unit_dollars),
                },
            ],
        }));
        form.post(`/${slug}/invoices`, { onSuccess: () => form.reset('description', 'unit_dollars') });
    }

    return (
        <>
            <Head title="Invoices" />
            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">Invoices</h1>
                    <p className="text-muted-foreground text-sm">Create, email, and download client invoices.</p>
                </div>
                <form onSubmit={submit} className="grid gap-3 rounded-xl border p-4 md:grid-cols-2">
                    <div className="grid gap-1">
                        <Label htmlFor="invoice-client">Client</Label>
                        <select
                            id="invoice-client"
                            required
                            value={form.data.client_id}
                            onChange={(event) => form.setData('client_id', event.target.value)}
                            className="border-input bg-background h-9 rounded-md border px-3 text-sm"
                        >
                            {clients.map((client) => (
                                <option key={client.id} value={client.id}>
                                    {client.name}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.client_id} />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="invoice-due">Due date</Label>
                        <Input
                            id="invoice-due"
                            type="date"
                            value={form.data.due_on}
                            onChange={(event) => form.setData('due_on', event.target.value)}
                        />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="invoice-description">Line description</Label>
                        <Input
                            id="invoice-description"
                            required
                            value={form.data.description}
                            aria-invalid={Boolean(errors['lines.0.description'])}
                            onChange={(event) => form.setData('description', event.target.value)}
                        />
                        <InputError message={errors['lines.0.description']} />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="invoice-quantity">Quantity</Label>
                        <Input
                            id="invoice-quantity"
                            type="number"
                            min={1}
                            required
                            value={form.data.quantity}
                            onChange={(event) => form.setData('quantity', event.target.value)}
                        />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="invoice-unit">Unit price (USD)</Label>
                        <Input
                            id="invoice-unit"
                            type="number"
                            min="0"
                            step="0.01"
                            required
                            value={form.data.unit_dollars}
                            onChange={(event) => form.setData('unit_dollars', event.target.value)}
                        />
                        <InputError message={errors['lines.0.unit_cents']} />
                    </div>
                    <div className="flex items-end">
                        <Button type="submit" disabled={form.processing || clients.length === 0}>
                            {form.processing ? 'Creating…' : 'Create invoice'}
                        </Button>
                    </div>
                </form>
                {invoices.data.length === 0 ? (
                    <EmptyState title="No invoices" body="Created invoices will show status, total, and download." />
                ) : (
                    <ul className="overflow-hidden rounded-xl border">
                        {invoices.data.map((invoice) => (
                            <li
                                key={invoice.id}
                                className="flex flex-col gap-2 border-b px-4 py-3 last:border-b-0 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <span>
                                    {invoice.number} · {invoice.client.name} · {invoice.status}
                                </span>
                                <span className="flex items-center gap-2">
                                    <span className="tabular-nums">{formatMoney(invoice.total_cents)}</span>
                                    <Button
                                        size="sm"
                                        variant="secondary"
                                        onClick={() => router.post(`/${slug}/invoices/${invoice.id}/send`)}
                                    >
                                        Email {invoice.number}
                                    </Button>
                                    <a className="text-sm underline" href={`/${slug}/invoices/${invoice.id}/download`}>
                                        Download {invoice.number}
                                    </a>
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
