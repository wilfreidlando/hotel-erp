<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * L'avoir — seul moyen de corriger une facture SaaS émise (règle
 * argent du dépôt : un document émis est immuable).
 *
 * @property string $id
 * @property string $number
 * @property string $subscription_invoice_id
 * @property string $reason
 * @property string $amount
 * @property string $currency
 * @property \Illuminate\Support\Carbon $issued_at
 * @property string|null $issued_by
 */
class SubscriptionInvoiceCreditNote extends Model
{
    use HasUuids;

    protected $table = 'subscription_invoice_credit_notes';

    protected $fillable = [
        'number',
        'subscription_invoice_id',
        'reason',
        'amount',
        'currency',
        'issued_at',
        'issued_by',
    ];

    protected $casts = [
        'amount' => 'decimal:4',
        'issued_at' => 'datetime',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }
}
