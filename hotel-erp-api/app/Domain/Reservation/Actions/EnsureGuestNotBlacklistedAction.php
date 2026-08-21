<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Guest\Models\Guest;
use App\Domain\Reservation\Exceptions\BlacklistedGuestException;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Module 9 — M9-26/M9-27 : « Le statut liste noire du client est
 * vérifié automatiquement à la création de toute réservation [...]
 * Une alerte bloquante est présentée avant toute confirmation. La
 * réservation d'un client en liste noire exige une validation
 * managériale explicite, tracée ».
 *
 * Called by {@see CreateReservationAction} before any write (row
 * creation, Lamport allocation) so a refusal never leaves a partial
 * reservation behind.
 *
 * Three outcomes:
 *   - No `guest_id` on the input (walk-in without a CRM profile), or
 *     a guest that is not blacklisted → no-op, returns `null`.
 *   - The guest is blacklisted AND no waiver reason is supplied →
 *     throws {@see BlacklistedGuestException} (mapped to
 *     `ErrorCode::BLACKLISTED_GUEST`, HTTP 422).
 *   - The guest is blacklisted AND a waiver reason IS supplied →
 *     returns the derogation trace
 *     (`blacklist_waived_by_user_id`/`blacklist_waiver_reason`/
 *     `blacklist_waived_at`) for the caller to persist on the
 *     reservation row being created.
 *
 * Unlike the symmetric check-in case
 * ({@see EnsureCheckInGuaranteeAction}), the reservation does not
 * exist yet when this Action runs — there is nothing to `update()`
 * and no aggregate to attach a domain event to. The trace is
 * therefore returned as a plain array for {@see CreateReservationAction}
 * to merge into `Reservation::create([...])`, and the caller emits
 * the domain event itself once the row exists. This Action stays
 * pure: no write, no event — a query and a decision.
 *
 * Who is ALLOWED to supply a waiver reason is enforced upstream, in
 * `CreateReservationRequest::authorize()` (role check against the
 * establishment — chef de réception ou directeur, same gate as
 * `CheckInRequest::authorize()` for M9-13). This Action does not
 * re-check roles: by the time it runs, the request has already been
 * authorized.
 *
 * `Guest::find()` is scoped by {@see \App\Support\Tenancy\BelongsToTenant}
 * to the current establishment (M9-28 — the blacklist's scope is the
 * establishment, never the platform): a `guest_id` belonging to
 * another establishment resolves to `null` here, exactly as an
 * unknown id would, and is therefore treated as "no guest to check"
 * rather than leaking a cross-establishment blacklist flag.
 */
final class EnsureGuestNotBlacklistedAction extends BaseAction
{
    /**
     * @return array{waived_by_user_id: string, reason: string, waived_at: Carbon}|null
     */
    public function execute(
        ?string $guestId,
        string $actorId,
        ?string $waiverReason = null,
    ): ?array {
        if ($guestId === null) {
            return null;
        }

        $guest = Guest::query()->find($guestId);

        if ($guest === null || ! $guest->isBlacklisted()) {
            return null;
        }

        $reason = is_string($waiverReason) ? trim($waiverReason) : '';

        if ($reason === '') {
            throw new BlacklistedGuestException(
                guestId: $guestId,
                message: sprintf(
                    "Guest '%s' is on the establishment's blacklist and the reservation requires a "
                    .'traced managerial waiver (blacklist_waiver_reason), provided by a chef de '
                    .'réception or a director, before it can proceed.',
                    $guestId,
                ),
            );
        }

        return [
            'waived_by_user_id' => $actorId,
            'reason' => $reason,
            'waived_at' => now(),
        ];
    }
}
