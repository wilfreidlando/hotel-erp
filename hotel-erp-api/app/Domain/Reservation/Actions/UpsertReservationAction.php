<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Actions\Inputs\SyncReservationInput;
use App\Domain\Reservation\Exceptions\ReservationConflictException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;

/**
 * Module 9 — PowerSync sync action for reservations.
 *
 * Mirrors the pattern used by {@see \App\Domain\Room\Actions\ChangeRoomStatusAction}:
 *   1. If `id` is provided and a row exists, apply LWW. If the
 *      incoming Lamport seq is older than the server's, raise
 *      {@see ReservationConflictException} (the caller decides
 *      whether to surface 409 or to silently skip).
 *   2. Otherwise create a new reservation with the provided id
 *      (clients generate UUID v7 offline per ADR-0003).
 *
 * Idempotency key wins over id when present: same key on the same
 * tenant → return the previously-created row.
 */
final class UpsertReservationAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(SyncReservationInput $input): Reservation
    {
        return $this->transaction(function () use ($input): Reservation {
            // Idempotency short-circuit.
            if ($input->idempotency_key !== null) {
                $existing = Reservation::query()
                    ->where('idempotency_key', $input->idempotency_key)
                    ->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            $existing = null;
            if ($input->id !== null) {
                $existing = Reservation::query()->find($input->id);
            }

            if ($existing !== null) {
                $incoming = [
                    'lamport_seq' => $input->lamport_seq,
                    'updated_at' => ($input->synced_at ?? \Carbon\Carbon::now())->toDateTimeString(),
                ];

                if (! $existing->isNewerThan($incoming)) {
                    throw new ReservationConflictException(
                        reservation: $existing,
                        incomingLamportSeq: $input->lamport_seq,
                    );
                }

                $newLamport = $this->lamportClock->next($existing->establishment_id, 'reservations');
                $existing->update([
                    'reference' => $input->reference,
                    'source' => $input->source,
                    'channel' => $input->channel,
                    'guest_full_name' => $input->guest_full_name,
                    'guest_email' => $input->guest_email,
                    'guest_phone' => $input->guest_phone,
                    'guest_locale' => $input->guest_locale,
                    'guest_country_code' => $input->guest_country_code,
                    'check_in_date' => $input->check_in_date,
                    'check_out_date' => $input->check_out_date,
                    'nights' => max(1, (int) $input->check_in_date->diffInDays($input->check_out_date)),
                    'adults' => $input->adults,
                    'children' => $input->children,
                    'infants' => $input->infants,
                    'room_category_id' => $input->room_category_id,
                    'rate_plan_id' => $input->rate_plan_id,
                    'currency' => $input->currency,
                    'status' => $input->status,
                    'special_requests' => $input->special_requests,
                    'metadata' => $input->metadata,
                    'terminal_id' => $input->terminal_id,
                    'synced_at' => now(),
                    'lamport_seq' => max($newLamport, $input->lamport_seq),
                ]);

                return $existing->fresh('lines');
            }

            $establishmentId = app(\App\Support\Tenancy\Contracts\TenancyContext::class)
                ->currentEstablishmentId();

            if ($establishmentId === null) {
                throw new \DomainException(
                    'Cannot create a reservation without an active TenancyContext establishment_id.'
                );
            }

            $lamportSeq = $this->lamportClock->next($establishmentId, 'reservations');

            $reservation = Reservation::create([
                'id' => $input->id, // may be null → model generates a UUID v7
                'establishment_id' => $establishmentId,
                'is_master' => true,
                'reference' => $input->reference,
                'source' => $input->source,
                'channel' => $input->channel,
                'guest_id' => $input->guest_id,
                'guest_full_name' => $input->guest_full_name,
                'guest_email' => $input->guest_email,
                'guest_phone' => $input->guest_phone,
                'guest_locale' => $input->guest_locale,
                'guest_country_code' => $input->guest_country_code,
                'check_in_date' => $input->check_in_date,
                'check_out_date' => $input->check_out_date,
                'nights' => max(1, (int) $input->check_in_date->diffInDays($input->check_out_date)),
                'adults' => $input->adults,
                'children' => $input->children,
                'infants' => $input->infants,
                'room_category_id' => $input->room_category_id,
                'rate_plan_id' => $input->rate_plan_id,
                'currency' => $input->currency,
                'status' => ReservationStatus::tryFrom($input->status) ?? ReservationStatus::DRAFT,
                'special_requests' => $input->special_requests,
                'metadata' => $input->metadata,
                'created_offline' => $input->created_offline,
                'terminal_id' => $input->terminal_id,
                'synced_at' => now(),
                'lamport_seq' => max($lamportSeq, $input->lamport_seq),
                'idempotency_key' => $input->idempotency_key,
                'total_amount' => 0,
                'tax_amount' => 0,
            ]);

            return $reservation->fresh('lines');
        });
    }
}
