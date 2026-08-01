<?php

declare(strict_types=1);

namespace App\Domain\Guest\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Module 26 — Loyalty points ledger.
 * Append-only: one row per points_delta (earn / redeem / adjust).
 * The balance_after column lets the API return the running balance
 * without re-scanning the ledger on every read.
 */
class LoyaltyPoint extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'loyalty_points';

    public const SOURCE_STAY = 'STAY';
    public const SOURCE_REFERRAL = 'REFERRAL';
    public const SOURCE_BIRTHDAY = 'BIRTHDAY';
    public const SOURCE_PROMOTION = 'PROMOTION';
    public const SOURCE_REDEMPTION = 'REDEMPTION';
    public const SOURCE_ADJUSTMENT = 'ADJUSTMENT';

    protected $fillable = [
        'establishment_id', 'guest_id', 'reservation_id',
        'points_delta', 'balance_after', 'source', 'reason',
        'expires_at',
    ];

    protected $casts = [
        'points_delta' => 'integer',
        'balance_after' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}