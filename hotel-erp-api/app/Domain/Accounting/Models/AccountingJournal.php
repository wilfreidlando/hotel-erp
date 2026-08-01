<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Models;

use App\Domain\Accounting\Enums\JournalType;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * M32 — Accounting journal.
 *
 * One row per journal (VE / AC / BA / CA / OD). The journal
 * classifies entries — every accounting line lands in one journal
 * with a debit + credit side.
 */
class AccountingJournal extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'accounting_journals';

    protected $fillable = [
        'establishment_id', 'code', 'label', 'type',
    ];

    protected $casts = [
        'type' => JournalType::class,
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

    public function entries(): HasMany
    {
        return $this->hasMany(AccountingEntry::class);
    }
}