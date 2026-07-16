<?php

declare(strict_types=1);

namespace App\Domain\Guest\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Module 24 — Per-establishment guest profile (computed aggregates).
 *
 * Refreshed by a cron after each stay-completion:
 *   - stays_count, total_revenue, avg_stay_value, avg_los_nights
 *   - preferred_room_category_id, preferred_language
 *   - ML scores (propensity_rebook, propensity_upsell)
 */
class GuestEstablishmentProfile extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'guest_establishment_profiles';

    protected $fillable = [
        'guest_id', 'establishment_id',
        'stays_count', 'total_revenue', 'avg_stay_value', 'avg_los_nights',
        'preferred_room_category_id', 'preferred_language',
        'propensity_rebook', 'propensity_upsell', 'last_stay_at',
    ];

    protected $casts = [
        'stays_count' => 'integer',
        'total_revenue' => 'decimal:2',
        'avg_stay_value' => 'decimal:2',
        'avg_los_nights' => 'decimal:2',
        'propensity_rebook' => 'decimal:4',
        'propensity_upsell' => 'decimal:4',
        'last_stay_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }
}
