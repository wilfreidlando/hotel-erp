<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 30 — Payment (unified money-movement ledger).
 *
 * Every cash movement in the system lands in this table — whether it's
 * a settlement against an invoice, a deposit taken at booking, a refund,
 * a city-ledger transfer, or a manual adjustment. We never duplicate
 * the schema per use-case: a single, queryable ledger of all money
 * in / out of the establishment.
 *
 * Linking options (exactly ONE required, mutually exclusive at the DB
 * level via CHECK constraint — see migration):
 *   - `invoice_id`           : payment settles an issued invoice
 *   - `folio_id`             : payment posts to a running folio (no invoice yet)
 *   - `split_invoice_id`     : split-bill (one payment split across two invoices)
 *
 * Status flow:
 *   pending → captured → refunded | voided
 *                  ↓
 *                failed
 *
 * Partial payment invariant:
 *   Invoice.balance = Invoice.total - sum(captured Payment.amount for invoice)
 * `Payment.amount` for captured = positive cash-in; refunded = positive
 * cash-out (the corresponding credit-note cancels the invoice).
 */
class Payment extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const METHOD_CASH = 'CASH';
    public const METHOD_CARD = 'CARD';
    public const METHOD_BANK_TRANSFER = 'BANK_TRANSFER';
    public const METHOD_CHECK = 'CHECK';
    public const METHOD_CITY_LEDGER = 'CITY_LEDGER';
    public const METHOD_VOUCHER = 'VOUCHER';
    public const METHOD_ONLINE_GATEWAY = 'ONLINE_GATEWAY';

    public const STATUS_PENDING = 'pending';
    public const STATUS_CAPTURED = 'captured';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_VOIDED = 'voided';
    public const STATUS_FAILED = 'failed';

    /** Kind of money-movement — drives reporting and routing. */
    public const KIND_SETTLEMENT = 'SETTLEMENT';
    public const KIND_DEPOSIT = 'DEPOSIT';
    public const KIND_PARTIAL = 'PARTIAL';        // partial settlement before full invoice
    public const KIND_REFUND = 'REFUND';
    public const KIND_ADJUSTMENT = 'ADJUSTMENT';  // manual write-up / write-down
    public const KIND_STANDALONE_CASH = 'STANDALONE_CASH'; // Sprint A3 — HOTFIX-CHECKLIST.md#c3.1. POS direct/walk-in without folio.

    /** @var array<string> */
    public const KINDS = [
        self::KIND_SETTLEMENT,
        self::KIND_DEPOSIT,
        self::KIND_PARTIAL,
        self::KIND_REFUND,
        self::KIND_ADJUSTMENT,
        self::KIND_STANDALONE_CASH,
    ];

    protected $table = 'payments';

    protected $fillable = [
        'establishment_id', 'folio_id', 'invoice_id', 'method', 'status',
        'kind', 'amount', 'currency', 'provider_reference', 'idempotency_key',
        'card_brand', 'card_last4', 'split_invoice_id', 'received_by_user_id',
        'received_at', 'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'received_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function isCaptured(): bool
    {
        return $this->status === self::STATUS_CAPTURED;
    }
}
