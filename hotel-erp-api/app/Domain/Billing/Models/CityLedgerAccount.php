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
 * Module 30 — City ledger account (deferred billing for partner companies).
 *
 * Vol.1 §Module 30 — corporate clients can run a tab against a
 * pre-approved credit limit. Invoices are issued against this account
 * and reconciled periodically.
 */
class CityLedgerAccount extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'city_ledger_accounts';

    protected $fillable = [
        'establishment_id', 'partner_id', 'credit_limit', 'balance',
        'payment_terms_days', 'is_active',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'balance' => 'decimal:2',
        'payment_terms_days' => 'integer',
        'is_active' => 'boolean',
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

    /** True when outstanding balance exceeds the credit limit. */
    public function isOverLimit(): bool
    {
        return (float) $this->balance > (float) $this->credit_limit;
    }
}
