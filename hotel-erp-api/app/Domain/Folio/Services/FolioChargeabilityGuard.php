<?php

declare(strict_types=1);

namespace App\Domain\Folio\Services;

use App\Domain\Configuration\Models\GuaranteePolicy;
use App\Domain\Folio\Enums\FolioStatus;
use App\Domain\Folio\Exceptions\FolioNotChargeableException;
use App\Domain\Folio\Models\Folio;
use App\Domain\Reservation\Enums\ReservationStatus;

/**
 * Guard for charging against a folio — M19-É3 + M20-É5.
 *
 * Before any charge is accepted (ROOM_CHARGE POS settle, Room Service
 * order posting, Minibar consumption, Spa booking, Laundry), the
 * SettlementService / PostChargeAction / PostServiceOrderToFolioListener
 * must consult this guard. The guard raises
 * `FolioNotChargeableException` (HTTP 422) when the folio is in a
 * state that does not authorise a charge.
 *
 * Three checks (in this order):
 *   1. Folio status is `OPEN` (M31-7 immutability for closed folios).
 *   2. The folio is bound to a reservation in an open state
 *      (`confirmed`, `checked_in`). A folio without a reservation is
 *      flagged — typically a data-entry error.
 *   3. The bound reservation carries an active guarantee at the time
 *      of the charge. "Active" means the policy is effective for
 *      today's date AND the reservation has not reached its
 *      `guarantee_expires_at` cutoff.
 *
 * The guard is conservative — when in doubt, it refuses. Revenue is
 * never silently lost; the operator gets a clear error to fix the
 * configuration.
 */
final class FolioChargeabilityGuard
{
    /**
     * @throws FolioNotChargeableException
     */
    public function assertChargeable(Folio $folio, ?string $atIso8601 = null): void
    {
        // 1. The folio must be OPEN.
        if ($folio->status !== FolioStatus::OPEN) {
            throw FolioNotChargeableException::notOpen(
                (string) $folio->id,
                $folio->status->value,
            );
        }

        // 2. The folio must be bound to an active reservation.
        $reservation = $folio->reservation;
        if ($reservation === null) {
            throw FolioNotChargeableException::noActiveReservation((string) $folio->id);
        }

        $activeStatuses = [
            ReservationStatus::CONFIRMED->value,
            ReservationStatus::CHECKED_IN->value,
        ];
        if (! in_array($reservation->status->value, $activeStatuses, true)) {
            throw FolioNotChargeableException::noActiveReservation((string) $folio->id);
        }

        // 3. The reservation must carry an active guarantee.
        //
        // V1 schema: `reservations.guarantee_type` (string enum) +
        // `reservations.guarantee_reference` (string). The full
        // `guarantee_policy_id` / `guarantee_expires_at` columns will
        // land in the M6-É25 follow-up series. For now, the guard
        // enforces the simpler "guarantee_taken_at is not null AND
        // guarantee_waived_at is null" rule, which catches the two
        // situations that actually broke revenue in the audit:
        //   - the operator forgot to take a guarantee at check-in
        //   - the operator waived the guarantee after the fact
        if ($reservation->guarantee_taken_at === null) {
            throw FolioNotChargeableException::noGuarantee((string) $folio->id);
        }
        if ($reservation->guarantee_waived_at !== null) {
            throw FolioNotChargeableException::guaranteeExpired(
                (string) $folio->id,
                $reservation->guarantee_waived_at->toIso8601String(),
            );
        }

        // Reference data check: when a GuaranteePolicy is bound to the
        // folio via the `guarantee_policy_id` column (M6-É25 follow-up),
        // validate its effective window. Today this column is nullable
        // and the V1 schema carries no policy FK on reservations —
        // the check is best-effort.
        $policyId = $folio->guarantee_policy_id ?? null;
        if ($policyId !== null) {
            /** @var GuaranteePolicy|null $policy */
            $policy = GuaranteePolicy::query()
                ->where('id', $policyId)
                ->where('is_active', true)
                ->first();
            if ($policy === null) {
                throw FolioNotChargeableException::noGuarantee((string) $folio->id);
            }

            $now = $atIso8601 ? new \DateTimeImmutable($atIso8601) : new \DateTimeImmutable();
            if ($policy->effective_from !== null && $policy->effective_from > $now) {
                throw FolioNotChargeableException::guaranteeExpired(
                    (string) $folio->id,
                    $policy->effective_from->toIso8601String(),
                );
            }
            if ($policy->effective_until !== null && $policy->effective_until < $now) {
                throw FolioNotChargeableException::guaranteeExpired(
                    (string) $folio->id,
                    $policy->effective_until->toIso8601String(),
                );
            }
        }
    }
}
