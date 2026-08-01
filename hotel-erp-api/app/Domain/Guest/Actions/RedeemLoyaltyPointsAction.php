<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Models\LoyaltyPoint;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Sprint C5 — redeem points against a benefit (DISCOUNT, UPGRADE,
 * FREE_NIGHT). Atomically:
 *   1. Verify the guest has enough balance (and the points are not
 *      expired).
 *   2. Insert a negative LoyaltyPoint row with source=REDEMPTION.
 *
 * The concrete benefit (discount amount, upgrade type, etc.) is
 * applied at the call site (e.g. the folio discount, the room
 * upgrade); this action only handles the points accounting.
 */
final class RedeemLoyaltyPointsAction extends BaseAction
{
    public function execute(string $establishmentId, string $guestId, int $points, string $reason): LoyaltyPoint
    {
        return $this->transaction(function () use ($establishmentId, $guestId, $points, $reason): LoyaltyPoint {
            if ($points <= 0) {
                throw new RuntimeException('Redemption amount must be positive.');
            }

            $now = now();
            $balance = (int) LoyaltyPoint::query()
                ->where('guest_id', $guestId)
                ->where('establishment_id', $establishmentId)
                ->where(function ($q) use ($now) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
                })
                ->sum('points_delta');

            if ($balance < $points) {
                throw new RuntimeException(sprintf(
                    'Insufficient loyalty balance: have %d, requested %d.',
                    $balance,
                    $points,
                ));
            }

            return LoyaltyPoint::create([
                'establishment_id' => $establishmentId,
                'guest_id' => $guestId,
                'reservation_id' => null,
                'points_delta' => -$points,
                'balance_after' => $balance - $points,
                'source' => LoyaltyPoint::SOURCE_REDEMPTION,
                'reason' => $reason,
                'expires_at' => null,
            ]);
        });
    }
}