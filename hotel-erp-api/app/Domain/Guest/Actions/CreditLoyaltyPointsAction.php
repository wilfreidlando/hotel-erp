<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Models\LoyaltyPoint;
use App\Domain\Guest\Models\LoyaltyProgram;
use App\Domain\Reservation\Events\GuestCheckedIn;
use App\Domain\Support\BaseAction;
use Carbon\CarbonImmutable;

/**
 * Sprint C5 — credit loyalty points on check-in.
 *
 * Formula: points = round(total_amount_cents / 100 * points_per_euro)
 * where total_amount is the reservation total at check-in time.
 *
 * Idempotent on the reservation_id: we look up the existing
 * LoyaltyPoint row for that reservation, and if it already exists,
 * we return it without creating a duplicate.
 */
final class CreditLoyaltyPointsAction extends BaseAction
{
    public function execute(GuestCheckedIn $event): ?LoyaltyPoint
    {
        return $this->transaction(function () use ($event): ?LoyaltyPoint {
            $reservation = $event->reservation;

            // Idempotency on reservation_id — don't double-credit.
            $existing = LoyaltyPoint::query()
                ->where('reservation_id', $reservation->id)
                ->first();
            if ($existing !== null) {
                return $existing;
            }

            $program = LoyaltyProgram::query()
                ->where('establishment_id', $reservation->establishment_id)
                ->first();
            if ($program === null) {
                // No programme configured — skip silently.
                return null;
            }

            $totalCents = (int) $reservation->total_amount;
            $points = (int) round(($totalCents / 100) * (float) $program->points_per_euro);
            if ($points <= 0) {
                return null;
            }

            // Running balance = SUM(points_delta) for this guest + est.
            $balance = (int) LoyaltyPoint::query()
                ->where('guest_id', $reservation->guest_id)
                ->where('establishment_id', $reservation->establishment_id)
                ->sum('points_delta');

            return LoyaltyPoint::create([
                'establishment_id' => $reservation->establishment_id,
                'guest_id' => $reservation->guest_id,
                'reservation_id' => $reservation->id,
                'points_delta' => $points,
                'balance_after' => $balance + $points,
                'source' => LoyaltyPoint::SOURCE_STAY,
                'reason' => sprintf('Stay at %s (%d nights)', $reservation->reference, $reservation->nights),
                'expires_at' => CarbonImmutable::now()->addYear(),
            ]);
        });
    }
}