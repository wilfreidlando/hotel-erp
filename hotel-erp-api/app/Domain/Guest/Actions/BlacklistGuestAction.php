<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Events\GuestBlacklisted;
use App\Domain\Guest\Models\Guest;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Blacklist a guest (Vol.1 §Module 24 — Parcours 4).
 *
 * Setting `blacklist_status = ACTIVE` triggers a hard-stop on every
 * subsequent reservation / check-in (enforced by the BookingPolicy).
 * The authorizing user must be a manager (Gate enforced at controller).
 */
final class BlacklistGuestAction extends BaseAction
{
    public function execute(string $guestId, string $reason, string $authorizingUserId): Guest
    {
        return $this->transaction(function () use ($guestId, $reason, $authorizingUserId): Guest {
            /** @var Guest $guest */
            $guest = Guest::findOrFail($guestId);
            if ($guest->isBlacklisted()) {
                // Idempotent — re-blacklisting just updates the reason + since.
            }

            $guest->update([
                'blacklist_status' => Guest::BLACKLIST_ACTIVE,
                'blacklist_reason' => $reason,
                'blacklist_since' => Carbon::now(),
                'blacklist_authorized_by' => $authorizingUserId,
            ]);

            $this->emit(new GuestBlacklisted($guest, $reason, $authorizingUserId));

            return $guest->fresh();
        });
    }
}
