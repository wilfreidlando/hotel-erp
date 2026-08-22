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

            // Ne réutilise que l'épisode ACTIF (non levé) s'il existe —
            // un épisode déjà levé garde son historique propre
            // (reason/lifted_at/lift_reason d'origine) et n'est jamais
            // réécrit ; un nouveau signalement ouvre un nouvel épisode.
            $active = GuestBlacklist::query()
                ->where('guest_id', $guest->id)
                ->where('establishment_id', $guest->establishment_id)
                ->whereNull('lifted_at')
                ->first();

            if ($active !== null) {
                $active->update(['reason' => $reason, 'created_by' => $authorizingUserId]);
            } else {
                GuestBlacklist::create([
                    'guest_id' => $guest->id,
                    'establishment_id' => $guest->establishment_id,
                    'reason' => $reason,
                    'created_by' => $authorizingUserId,
                ]);
            }

            $this->emit(new GuestBlacklisted($guest, $reason, $authorizingUserId));

            return $guest->fresh();
        });
    }
}
