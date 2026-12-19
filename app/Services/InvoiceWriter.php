<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceWriter
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Team $team, array $data): Invoice
    {
        return DB::transaction(function () use ($team, $data) {
            $client = Client::query()
                ->withoutGlobalScopes()
                ->where('team_id', $team->id)
                ->whereKey($data['client_id'])
                ->first();

            if ($client === null) {
                throw ValidationException::withMessages([
                    'client_id' => 'The client does not belong to this agency.',
                ]);
            }

            if ($data['lines'] === []) {
                throw ValidationException::withMessages([
                    'lines' => 'An invoice needs at least one line.',
                ]);
            }

            $subtotal = 0;
            $lines = [];

            foreach ($data['lines'] as $index => $line) {
                $quantity = (int) ($line['quantity'] ?? 0);
                $unit = (int) ($line['unit_cents'] ?? -1);
                $description = trim((string) ($line['description'] ?? ''));

                if ($quantity < 1 || $unit < 0 || $description === '') {
                    throw ValidationException::withMessages([
                        "lines.$index" => 'Each line needs a description, quantity, and unit price.',
                    ]);
                }

                $amount = $quantity * $unit;
                $subtotal += $amount;
                $lines[] = [
                    'team_id' => $team->id,
                    'description' => $description,
                    'quantity' => $quantity,
                    'unit_cents' => $unit,
                    'amount_cents' => $amount,
                ];
            }

            $tax = (int) ($data['tax_cents'] ?? 0);
            $sequence = Invoice::query()->withoutGlobalScopes()->where('team_id', $team->id)->count() + 1;

            $invoice = Invoice::query()->withoutGlobalScopes()->create([
                'team_id' => $team->id,
                'client_id' => $client->id,
                'number' => 'INV-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                'status' => 'draft',
                'currency' => 'USD',
                'subtotal_cents' => $subtotal,
                'tax_cents' => $tax,
                'total_cents' => $subtotal + $tax,
                'due_on' => $data['due_on'] ?? null,
            ]);

            $invoice->lines()->createMany($lines);

            return $invoice->load('lines', 'client');
        });
    }
}
