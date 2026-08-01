<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Bi\Models\KpiSnapshot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KpiSnapshot
 */
final class KpiSnapshotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'snapshot_date' => $this->snapshot_date?->toDateString(),
            'occupancy_pct' => (float) $this->occupancy_pct,
            'rooms_sold' => $this->rooms_sold,
            'rooms_available' => $this->rooms_available,
            'total_revenue_cents' => $this->total_revenue_cents,
            'room_revenue_cents' => $this->room_revenue_cents,
            'fb_revenue_cents' => $this->fb_revenue_cents,
            'other_revenue_cents' => $this->other_revenue_cents,
            'total_reservations' => $this->total_reservations,
            'check_ins' => $this->check_ins,
            'check_outs' => $this->check_outs,
            'no_shows' => $this->no_shows,
            'cancellations' => $this->cancellations,
            'adr_cents' => (float) $this->adr_cents,
            'revpar_cents' => (float) $this->revpar_cents,
        ];
    }
}