<?php

declare(strict_types=1);

namespace App\Domain\Guest\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 24 — Segment (Vol.1 §Module 38 — Marketing Automation).
 *
 * Criteria-based grouping of guests. The `criteria` JSON column holds
 * the rule tree (e.g. `[{field: "vip_status", op: "=", value: "GOLD"}]`).
 * The member_count_cache is refreshed by a nightly job.
 */
class Segment extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'segments';

    protected $fillable = [
        'establishment_id', 'name', 'description', 'criteria',
        'member_count_cache', 'last_computed_at',
    ];

    protected $casts = [
        'criteria' => 'array',
        'member_count_cache' => 'integer',
        'last_computed_at' => 'datetime',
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
}
