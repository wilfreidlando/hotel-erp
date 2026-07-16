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
 * Module 30 — Receivable (créance).
 *
 * Auto-created when an invoice becomes overdue. Tracks the reminder
 * workflow (Vol.1 §Module 30). May escalate to written_off after
 * manager validation.
 */
class Receivable extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    public const STATUS_IN_COLLECTION = 'in_collection';
    public const STATUS_ESCALATED = 'escalated';
    public const STATUS_WRITTEN_OFF = 'written_off';
    public const STATUS_SETTLED = 'settled';

    protected $table = 'receivables';

    protected $fillable = [
        'establishment_id', 'invoice_id', 'customer_name', 'amount',
        'currency', 'days_overdue', 'status', 'last_reminder_at',
        'reminder_count',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'days_overdue' => 'integer',
        'reminder_count' => 'integer',
        'last_reminder_at' => 'datetime',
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
