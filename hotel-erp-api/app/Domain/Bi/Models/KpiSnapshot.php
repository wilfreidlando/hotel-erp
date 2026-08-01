<?php

declare(strict_types=1);

namespace App\Domain\Bi\Models;

use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M40 — Daily KPI snapshot.
 *
 * One row per establishment per day, computed by the daily cron
 * (Vol.1 §Module 40). The BI dashboard reads from this table for
 * historical trends (30/90/365-day windows).
 */
class KpiSnapshot extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'kpi_snapshots';

    protected $fillable = [
        'establishment_id', 'snapshot_date',
        'occupancy_rate', 'rooms_sold', 'rooms_available',
        'total_revenue_cents', 'room_revenue_cents', 'fb_revenue_cents', 'other_revenue_cents',
        'total_reservations', 'check_ins', 'check_outs', 'no_shows', 'cancellations',
        'adr_cents', 'revpar_cents', 'occupancy_pct',
    ];

    protected $casts = [
        'snapshot_date' => 'date',
        'occupancy_rate' => 'decimal:2',
        'rooms_sold' => 'integer',
        'rooms_available' => 'integer',
        'total_revenue_cents' => 'integer',
        'room_revenue_cents' => 'integer',
        'fb_revenue_cents' => 'integer',
        'other_revenue_cents' => 'integer',
        'total_reservations' => 'integer',
        'check_ins' => 'integer',
        'check_outs' => 'integer',
        'no_shows' => 'integer',
        'cancellations' => 'integer',
        'adr_cents' => 'decimal:2',
        'revpar_cents' => 'decimal:2',
        'occupancy_pct' => 'decimal:2',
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
}