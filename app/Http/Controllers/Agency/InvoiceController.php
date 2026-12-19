<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Jobs\SendInvoiceEmail;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Team;
use App\Policies\HarborPolicy;
use App\Services\InvoiceWriter;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function index(Request $request, Team $current_team, HarborPolicy $policy): Response
    {
        abort_unless($policy->viewInvoices($request->user(), $current_team), 403);

        return Inertia::render('invoices/index', [
            'invoices' => Invoice::query()->with('client')->latest()->paginate(15),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, Team $current_team, HarborPolicy $policy, InvoiceWriter $writer): RedirectResponse
    {
        abort_unless($policy->viewInvoices($request->user(), $current_team), 403);

        $data = $request->validate([
            'client_id' => ['required', 'integer'],
            'due_on' => ['nullable', 'date'],
            'tax_cents' => ['nullable', 'integer', 'min:0'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'lines.*.unit_cents' => ['required', 'integer', 'min:0'],
        ]);

        $writer->create($current_team, $data);

        return Toast::back('Invoice created.');
    }

    public function send(Request $request, Team $current_team, Invoice $invoice, HarborPolicy $policy): RedirectResponse
    {
        abort_unless($invoice->team_id === $current_team->id, 404);
        abort_unless($policy->viewInvoices($request->user(), $current_team), 403);

        SendInvoiceEmail::dispatch($invoice->id);

        return Toast::back('Invoice email queued.');
    }

    public function download(Request $request, Team $current_team, Invoice $invoice, HarborPolicy $policy): StreamedResponse
    {
        abort_unless($invoice->team_id === $current_team->id, 404);
        abort_unless($policy->viewInvoice($request->user(), $invoice), 403);

        $invoice->load(['client', 'lines']);

        return response()->streamDownload(function () use ($invoice) {
            echo "Invoice {$invoice->number}\n";
            echo "Client: {$invoice->client->name}\n";
            echo "Status: {$invoice->status}\n";
            echo 'Total: $'.number_format($invoice->total_cents / 100, 2)."\n";
            foreach ($invoice->lines as $line) {
                echo $line->description.' x'.$line->quantity.' $'.number_format($line->amount_cents / 100, 2)."\n";
            }
        }, $invoice->number.'.txt', [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
