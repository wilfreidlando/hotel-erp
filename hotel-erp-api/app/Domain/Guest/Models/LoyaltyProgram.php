<?php

declare(strict_types=1);

namespace App\Domain\Guest\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 26 — Loyalty programme configuration per establishment.
 * One row per establishment. Tier thresholds are editable from the
 * back-office; benefits_json is a free-form JSON map keyed by tier
 * code (BRONZE, SILVER, GOLD, PLATINUM, DIAMOND).
 */
class LoyaltyProgram extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'loyalty_programs';

    protected $fillable = [
        'establishment_id', 'name', 'points_per_euro',
        'tier_bronze_min', 'tier_silver_min', 'tier_gold_min',
        'tier_platinum_min', 'tier_diamond_min', 'benefits_json',
    ];

    protected $casts = [
        'points_per_euro' => 'decimal:4',
        'tier_bronze_min' => 'integer',
        'tier_silver_min' => 'integer',
        'tier_gold_min' => 'integer',
        'tier_platinum_min' => 'integer',
        'tier_diamond_min' => 'integer',
        'benefits_json' => 'array',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    /**
     * Compute the current tier for a given points balance.
     */
    public function tierFor(int $points): string
    {
        return match (true) {
            $points >= $this->tier_diamond_min => 'DIAMOND',
            $points >= $this->tier_platinum_min => 'PLATINUM',
            $points >= $this->tier_gold_min => 'GOLD',
            $points >= $this->tier_silver_min => 'SILVER',
            default => 'BRONZE',
        };
    }
}