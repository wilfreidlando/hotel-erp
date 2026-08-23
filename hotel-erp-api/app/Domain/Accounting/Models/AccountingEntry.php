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
 * M32 — One line of a double-entry posting.
 *
 * Chantier 10 (23 août 2026) — this model did not exist as a class,
 * despite being referenced (as a real, non-comment type) by
 * `GenerateInvoiceAccountingAction`, `PostAccountingEntryAction`,
 * `LettrageAction`, `AccountingController`, and the `entries()`
 * relations on `AccountingJournal`/`ChartOfAccount`. Every one of
 * those call sites has fataled with "Class not found" since it was
 * written — the entire déversement comptable, including the
 * facturation leg that was supposedly already working, was dead
 * code. Matches `database/migrations/2026_07_31_000017_create_journal_and_entries.php`
 * exactly — no column invented, no fiscal rule decided here.
 *
 * Always created unvalidated (`validated = false`); a separate
 * validation step (M32-6/M32-7, immutability once validated) is not
 * built by this action — out of this chantier's scope.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $journal_id
 * @property string $account_id
 * @property int $debit_cents
 * @property int $credit_cents
 * @property \Illuminate\Support\Carbon $entry_date
 * @property string|null $document_ref
 * @property string $label
 * @property bool $validated
 * @property string|null $validated_by_user_id
 * @property \Illuminate\Support\Carbon|null $validated_at
 * @property string|null $reverses_entry_id
 * @property string|null $source_module
 * @property string|null $source_id
 * @property int $fiscal_year
 * @property int $fiscal_month
 */
class AccountingEntry extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'accounting_entries';

    protected $fillable = [
        'establishment_id', 'journal_id', 'account_id',
        'debit_cents', 'credit_cents', 'entry_date', 'document_ref', 'label',
        'validated', 'validated_by_user_id', 'validated_at',
        'reverses_entry_id', 'source_module', 'source_id',
        'fiscal_year', 'fiscal_month', 'lamport_seq',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'debit_cents' => 'integer',
        'credit_cents' => 'integer',
        'validated' => 'boolean',
        'validated_at' => 'datetime',
        'fiscal_year' => 'integer',
        'fiscal_month' => 'integer',
        'lamport_seq' => 'integer',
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
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class);
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(AccountingJournal::class, 'journal_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'account_id');
    }

    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_entry_id');
    }
}
