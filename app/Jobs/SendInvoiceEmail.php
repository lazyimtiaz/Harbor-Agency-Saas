<?php

namespace App\Jobs;

use App\Mail\InvoiceIssued;
use App\Models\Invoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendInvoiceEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60, 120];
    }

    public function __construct(public int $invoiceId) {}

    public function handle(): void
    {
        $invoice = Invoice::query()->withoutGlobalScopes()->with('client')->find($this->invoiceId);

        if ($invoice === null || $invoice->client?->email === null) {
            return;
        }

        $claimed = DB::transaction(function () use ($invoice) {
            $locked = Invoice::query()->withoutGlobalScopes()->whereKey($invoice->id)->lockForUpdate()->first();

            if ($locked === null || $locked->emailed_at !== null || $locked->email_claimed_at !== null) {
                return false;
            }

            $locked->forceFill(['email_claimed_at' => now()])->save();

            return true;
        });

        if (! $claimed) {
            return;
        }

        try {
            Mail::to($invoice->client->email)->send(new InvoiceIssued($invoice));
        } catch (Throwable $exception) {
            Invoice::query()->withoutGlobalScopes()->whereKey($invoice->id)->update([
                'email_claimed_at' => null,
            ]);

            throw $exception;
        }

        Invoice::query()->withoutGlobalScopes()->whereKey($invoice->id)->update([
            'emailed_at' => now(),
            'status' => $invoice->status === 'draft' ? 'sent' : $invoice->status,
            'sent_at' => $invoice->sent_at ?? now(),
        ]);
    }
}
