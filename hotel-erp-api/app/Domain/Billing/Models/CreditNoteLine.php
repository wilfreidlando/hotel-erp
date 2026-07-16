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
 * Module 30 — Credit note line (snapshot of the refunded item).
 */
class CreditNoteLine extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'credit_note_lines';

    protected $fillable = [
        'credit_note_id', 'invoice_line_id', 'description',
        'quantity', 'amount', 'tax_amount',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function creditNote(): BelongsTo
    {
        return $this->belongsTo(CreditNote::class, 'credit_note_id');
    }
}
