<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\StripeWebhookEvent;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $secret = (string) config('cashier.webhook.secret');

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
            );
        } catch (SignatureVerificationException|\UnexpectedValueException) {
            return response('Invalid signature', 400);
        }

        $inserted = StripeWebhookEvent::query()->insertOrIgnore([
            'id' => $event->id,
            'type' => $event->type,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted === 0) {
            return response('Already processed', 200);
        }

        DB::transaction(function () use ($event) {
            $object = $event->data->object->toArray();

            if (in_array($event->type, ['customer.subscription.created', 'customer.subscription.updated'], true)) {
                $team = Team::query()->where('stripe_id', $object['customer'] ?? null)->first();
                $plan = $object['metadata']['plan'] ?? null;

                if ($team && is_string($plan) && array_key_exists($plan, config('harbor.plans'))) {
                    $team->update(['plan' => $plan]);
                }
            }

            if ($event->type === 'invoice.paid') {
                $invoiceId = $object['metadata']['harbor_invoice_id'] ?? null;
                $invoice = $invoiceId ? Invoice::query()->withoutGlobalScopes()->whereKey($invoiceId)->first() : null;

                if ($invoice) {
                    Payment::query()->withoutGlobalScopes()->firstOrCreate(
                        [
                            'team_id' => $invoice->team_id,
                            'idempotency_key' => $event->id,
                        ],
                        [
                            'invoice_id' => $invoice->id,
                            'amount_cents' => (int) ($object['amount_paid'] ?? $invoice->total_cents),
                            'paid_at' => now(),
                            'reference' => $object['id'] ?? $event->id,
                        ],
                    );

                    $invoice->update([
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]);
                }
            }

            StripeWebhookEvent::query()->whereKey($event->id)->update(['processed_at' => now()]);
        });

        return response('Webhook handled', 200);
    }
}
