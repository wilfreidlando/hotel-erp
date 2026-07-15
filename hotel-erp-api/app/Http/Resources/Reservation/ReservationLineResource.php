<?php

declare(strict_types=1);

namespace App\Http\Resources\Reservation;

use App\Domain\Reservation\Models\ReservationLine;
use App\Http\Resources\ApiResource;

/**
 * @mixin ReservationLine
 */
final class ReservationLineResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var ReservationLine $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'reservation_id' => $this->reservation_id,
            'room_id' => $this->room_id,
            'room_category_id' => $this->room_category_id,
            'guest_full_name' => $this->guest_full_name,
            'adults' => $this->adults,
            'children' => $this->children,
            'infants' => $this->infants,
            'check_in_date' => $this->check_in_date?->toDateString(),
            'check_out_date' => $this->check_out_date?->toDateString(),
            'nights' => $this->nights,
            'nightly_rate' => $this->nightly_rate,
            'line_total' => $this->line_total,
            'currency' => $this->currency,
            'status' => $this->status,
            'hk_dirty' => $this->hk_dirty,
            'hk_completed_at' => $this->hk_completed_at?->toIso8601String(),
            'notes' => $this->notes,
            'created_offline' => $this->created_offline,
            'terminal_id' => $this->terminal_id,
            'synced_at' => $this->synced_at?->toIso8601String(),
            'lamport_seq' => $this->lamport_seq,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
