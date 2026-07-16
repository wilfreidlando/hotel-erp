<?php

declare(strict_types=1);

namespace App\Domain\Services\Models;

use App\Domain\Establishment\Models\Establishment;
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
 * Module 17 — Minibar consumption declaration.
 *
 * Declared by the housekeeper during room reset. Each declaration
 * lists the items missing vs the inventory reference list, calculates
 * the total, and (when posted) auto-credits the guest folio.
 */
class MinibarConsumption extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_POSTED = 'posted';
    public const STATUS_DISPUTED = 'disputed';

    protected $table = 'minibar_consumptions';

    protected $fillable = [
        'establishment_id', 'reservation_id', 'room_id', 'folio_id',
        'declared_by_user_id', 'declared_at', 'total_amount',
        'posted_to_folio_at', 'status',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'declared_at' => 'datetime',
        'posted_to_folio_at' => 'datetime',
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

    public function lines(): HasMany
    {
        return $this->hasMany(MinibarConsumptionLine::class, 'consumption_id');
    }

    public function recomputeTotal(): void
    {
        $total = (float) $this->lines()->sum('amount');
        $this->update(['total_amount' => $total]);
    }
}
