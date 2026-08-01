<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Models;

use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M32 — Lettering (lettrage in French).
 *
 * Pairs a debit entry with a credit entry on the same account.
 * Used to flag which balances have been "settled" against an
 * invoice or payment. `partial = true` means the pairing is for a
 * portion of the entry's amount; `residual_cents` then records the
 * un-matched remainder.
 */
class AccountingLettering extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'accounting_letterings';

    protected $fillable = [
        'establishment_id', 'account_id', 'entry_id',
        'matched_at', 'partial', 'residual_cents', 'note',
    ];

    protected $casts = [
        'matched_at' => 'datetime',
        'partial' => 'boolean',
        'residual_cents' => 'integer',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'account_id');
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(AccountingEntry::class, 'entry_id');
    }
}