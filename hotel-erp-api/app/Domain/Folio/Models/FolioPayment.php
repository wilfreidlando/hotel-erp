<?php

declare(strict_types=1);

namespace App\Domain\Folio\Models;

use App\Domain\Billing\Models\Payment;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Junction between a {@see Folio} and a {@see Payment}. A single
 * payment can settle multiple folios (split-payment for groups) and
 * a single folio can have many payments (deposit + final + extras).
 *
 * HOTFIX-CHECKLIST.md#c1 — the payment is the canonical record in
 * the `payments` table. This junction is purely a many-to-many
 * link that records the apportionment.
 *
 * @property string $id
 * @property string $folio_id
 * @property string $payment_id
 * @property int $amount_cents
 * @property string $currency
 */
class FolioPayment extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'folio_payments';

    protected $fillable = [
        'id', 'establishment_id', 'folio_id', 'payment_id',
        'amount_cents', 'currency', 'posted_at', 'posted_by_user_id',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'posted_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function folio(): BelongsTo
    {
        return $this->belongsTo(Folio::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Identity\Models\User::class, 'posted_by_user_id');
    }
}