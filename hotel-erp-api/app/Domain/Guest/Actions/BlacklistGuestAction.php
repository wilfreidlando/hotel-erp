<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Events\GuestBlacklisted;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestBlacklist;
use App\Domain\Support\BaseAction;

/**
 * Blacklist a guest (Vol.1 §Module 24 — Parcours 4).
 *
 * Creates an entry in `guest_blacklists` scoped to the current
 * establishment. Subsequent reservation/check-in triggers a hard-stop
 * enforced by BookingPolicy. The authorizing user must be a manager
 * (Gate enforced at controller).
 */
final class BlacklistGuestAction extends BaseAction
{
    public function execute(string $guestId, string $reason, string $authorizingUserId): Guest
    {
        return $this->transaction(function () use ($guestId, $reason, $authorizingUserId): Guest {
            /** @var Guest $guest */
            $guest = Guest::findOrFail($guestId);

            GuestBlacklist::updateOrCreate(
                [
                    'guest_id' => $guest->id,
                    'establishment_id' => $guest->establishment_id,
                ],
                [
                    'reason' => $reason,
                    'created_by' => $authorizingUserId,
                ],
            );

            $this->emit(new GuestBlacklisted($guest, $reason, $authorizingUserId));

            return $guest->fresh();
        });
    }
}
