<?php

declare(strict_types=1);

namespace App\Domain\Guest\Models;

use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 24 — Guest preference (Vol.1 §Module 25).
 *
 * Categories:
 *   PILLOW, BEDDING, ROOM_TEMPERATURE, SMOKING, DIETARY,
 *   ACCESSIBILITY, FLOOR, TRANSPORT, COMMUNICATION, OTHER
 */
class GuestPreference extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    public const CATEGORY_PILLOW = 'PILLOW';
    public const CATEGORY_BEDDING = 'BEDDING';
    public const CATEGORY_ROOM_TEMPERATURE = 'ROOM_TEMPERATURE';
    public const CATEGORY_SMOKING = 'SMOKING';
    public const CATEGORY_DIETARY = 'DIETARY';
    public const CATEGORY_ACCESSIBILITY = 'ACCESSIBILITY';
    public const CATEGORY_FLOOR = 'FLOOR';
    public const CATEGORY_TRANSPORT = 'TRANSPORT';
    public const CATEGORY_COMMUNICATION = 'COMMUNICATION';
    public const CATEGORY_OTHER = 'OTHER';

    public const ORIGIN_DECLARED = 'DECLARED';
    public const ORIGIN_OBSERVED = 'OBSERVED';
    public const ORIGIN_INFERRED = 'INFERRED';

    protected $table = 'guest_preferences';

    protected $fillable = [
        'guest_id', 'establishment_id', 'category', 'key', 'value',
        'origin', 'confidence_score', 'recorded_by_user_id',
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
}
