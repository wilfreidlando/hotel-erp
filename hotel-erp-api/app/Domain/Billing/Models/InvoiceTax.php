<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 30 — Invoice tax line (aggregated by tax code).
 *
 * One row per (invoice, tax_code). Computed at issue time from the
 * `tax_breakdown` of each invoice line. Stored as a snapshot so the
 * printed invoice is reproducible.
 */
class InvoiceTax extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'invoice_taxes';

    protected $fillable = [
        'invoice_id', 'tax_id', 'tax_code', 'tax_label',
        'rate', 'base', 'amount', 'is_inclusive',
    ];

    protected $casts = [
        'rate' => 'decimal:4',
        'base' => 'decimal:2',
        'amount' => 'decimal:2',
        'is_inclusive' => 'boolean',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
