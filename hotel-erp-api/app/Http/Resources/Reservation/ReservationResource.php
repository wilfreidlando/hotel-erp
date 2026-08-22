<?php

declare(strict_types=1);

namespace App\Http\Resources\Reservation;

use App\Domain\Reservation\Models\Reservation;
use App\Http\Resources\ApiResource;

/**
 * @mixin Reservation
 */
final class ReservationResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Reservation $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'parent_reservation_id' => $this->parent_reservation_id,
            'is_master' => $this->is_master,
            'reference' => $this->reference,
            'source' => $this->source,
            'channel' => $this->channel,
            'guest_id' => $this->guest_id,
            'guest_full_name' => $this->guest_full_name,
            'guest_email' => $this->guest_email,
            'guest_phone' => $this->guest_phone,
            'guest_locale' => $this->guest_locale,
            'guest_country_code' => $this->guest_country_code,
            'check_in_date' => $this->check_in_date?->toDateString(),
            'check_out_date' => $this->check_out_date?->toDateString(),
            'nights' => $this->nights,
            'adults' => $this->adults,
            'children' => $this->children,
            'infants' => $this->infants,
            // Chantier 2 (22 août 2026) — le type frontend (`Reservation.room_id`,
            // `packages/domain-types/src/reservation.ts`) déclare ce
            // champ depuis toujours ; cette Resource ne l'a jamais
            // renvoyé. Conséquence vivante : `reservation-list-page.tsx`
            // conditionne le bouton « Changer de chambre » sur
            // `!!r.room_id`, toujours faux — le bouton n'apparaissait
            // jamais, pour aucune réservation. Dérivé de la ligne
            // occupée (une réservation maître a une chambre à la fois
            // en pratique aujourd'hui — voir `CheckInOutController`).
            'room_id' => $this->relationLoaded('lines')
                ? $this->lines->first(fn ($line) => $line->room_id !== null)?->room_id
                : null,
            'room_category_id' => $this->room_category_id,
            'rate_plan_id' => $this->rate_plan_id,
            'total_amount' => $this->total_amount,
            'tax_amount' => $this->tax_amount,
            'currency' => $this->currency,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'guarantee_type' => $this->guarantee_type,
            'guarantee_reference' => $this->guarantee_reference,
            'guarantee_taken_at' => $this->guarantee_taken_at?->toIso8601String(),
            'special_requests' => $this->special_requests,
            'metadata' => $this->metadata,
            'created_by_user_id' => $this->created_by_user_id,
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'confirmed_by_user_id' => $this->confirmed_by_user_id,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancelled_by_user_id' => $this->cancelled_by_user_id,
            'cancellation_reason' => $this->cancellation_reason,
            'created_offline' => $this->created_offline,
            'terminal_id' => $this->terminal_id,
            'synced_at' => $this->synced_at?->toIso8601String(),
            'lamport_seq' => $this->lamport_seq,
            'idempotency_key' => $this->idempotency_key,
            'lines' => ReservationLineResource::collection($this->whenLoaded('lines')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
