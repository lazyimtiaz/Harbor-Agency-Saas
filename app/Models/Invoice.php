<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['team_id', 'client_id', 'number', 'status', 'currency', 'subtotal_cents', 'tax_cents', 'total_cents', 'due_on', 'sent_at', 'paid_at', 'email_claimed_at', 'emailed_at'])]
class Invoice extends Model
{
    use BelongsToTeam;

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<InvoiceLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'sent_at' => 'datetime',
            'paid_at' => 'datetime',
            'email_claimed_at' => 'datetime',
            'emailed_at' => 'datetime',
        ];
    }
}
