<?php

use App\Jobs\SendInvoiceEmail;
use App\Mail\InvoiceIssued;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\InvoiceWriter;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

test('a failed invoice write rolls back without leaving rows', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $client = Client::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'name' => 'Rollback Client',
        'status' => 'active',
    ]);

    try {
        app(InvoiceWriter::class)->create($team, [
            'client_id' => $client->id,
            'lines' => [
                ['description' => 'Valid', 'quantity' => 1, 'unit_cents' => 1000],
                ['description' => '', 'quantity' => 1, 'unit_cents' => 1000],
            ],
        ]);
        $this->fail('Expected validation failure');
    } catch (ValidationException) {
        //
    }

    expect(Invoice::query()->withoutGlobalScopes()->where('team_id', $team->id)->count())->toBe(0);
});

test('stripe webhook is idempotent for subscription and payment', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $team->update(['stripe_id' => 'cus_harbor', 'plan' => 'starter']);

    $client = Client::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'name' => 'Pay Client',
        'status' => 'active',
    ]);
    $invoice = Invoice::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'client_id' => $client->id,
        'number' => 'INV-PAY',
        'status' => 'sent',
        'total_cents' => 2500,
    ]);

    $subscription = stripePayload('evt_sub_1', 'customer.subscription.updated', [
        'customer' => 'cus_harbor',
        'metadata' => ['plan' => 'studio'],
    ]);
    $payment = stripePayload('evt_pay_1', 'invoice.paid', [
        'id' => 'in_123',
        'amount_paid' => 2500,
        'metadata' => ['harbor_invoice_id' => (string) $invoice->id],
    ]);

    $this->call('POST', '/stripe/webhook', [], [], [], $subscription['server'], $subscription['body'])->assertOk();
    $this->call('POST', '/stripe/webhook', [], [], [], $subscription['server'], $subscription['body'])->assertOk();
    $this->call('POST', '/stripe/webhook', [], [], [], $payment['server'], $payment['body'])->assertOk();
    $this->call('POST', '/stripe/webhook', [], [], [], $payment['server'], $payment['body'])->assertOk();

    expect($team->fresh()->plan)->toBe('studio');
    expect(Payment::query()->withoutGlobalScopes()->where('invoice_id', $invoice->id)->count())->toBe(1);
    expect($invoice->fresh()->status)->toBe('paid');
});

test('invoice email retry does not send twice', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $client = Client::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'name' => 'Mail Client',
        'email' => 'mail@example.com',
        'status' => 'active',
    ]);
    $invoice = Invoice::query()->withoutGlobalScopes()->create([
        'team_id' => $team->id,
        'client_id' => $client->id,
        'number' => 'INV-MAIL',
        'status' => 'draft',
        'total_cents' => 1000,
    ]);

    (new SendInvoiceEmail($invoice->id))->handle();
    (new SendInvoiceEmail($invoice->id))->handle();

    Mail::assertSent(InvoiceIssued::class, 1);
    expect($invoice->fresh()->emailed_at)->not->toBeNull();
});

test('plan client limit rejects the extra client', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $team->update(['plan' => 'starter']);

    foreach (range(1, 5) as $index) {
        Client::query()->withoutGlobalScopes()->create([
            'team_id' => $team->id,
            'name' => 'Client '.$index,
            'status' => 'active',
        ]);
    }

    $this->actingAs($owner)
        ->post('/'.$team->slug.'/clients', ['name' => 'Overflow'])
        ->assertSessionHasErrors('name');

    expect(Client::query()->withoutGlobalScopes()->where('team_id', $team->id)->count())->toBe(5);
});

/**
 * @param  array<string, mixed>  $object
 * @return array{body: string, server: array<string, string>}
 */
function stripePayload(string $id, string $type, array $object): array
{
    $body = json_encode([
        'id' => $id,
        'object' => 'event',
        'type' => $type,
        'data' => ['object' => $object],
    ], JSON_THROW_ON_ERROR);

    $timestamp = time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'whsec_test_harbor');

    return [
        'body' => $body,
        'server' => [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$signature,
        ],
    ];
}
