<?php

declare(strict_types=1);

namespace App\Domain\Reputation\Models;

use App\Domain\Reputation\Enums\ReviewSource;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * M27 — Guest review (internal NPS + external OTA aggregator).
 */
class Review extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'reviews';

    protected $fillable = [
        'establishment_id', 'guest_id', 'reservation_id',
        'source', 'language', 'score', 'comment',
        'posted_at', 'responded_at', 'responded_by_user_id',
        'response_text', 'external_id',
    ];

    protected $casts = [
        'source' => ReviewSource::class,
        'score' => 'integer',
        'posted_at' => 'datetime',
        'responded_at' => 'datetime',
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
        return $this->belongsTo(\App\Domain\Guest\Models\Guest::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Reservation\Models\Reservation::class);
    }

    public function isPromoter(): bool
    {
        return $this->score >= 9;
    }

    public function isPassive(): bool
    {
        return $this->score >= 7 && $this->score <= 8;
    }

    public function isDetractor(): bool
    {
        return $this->score <= 6;
    }
}