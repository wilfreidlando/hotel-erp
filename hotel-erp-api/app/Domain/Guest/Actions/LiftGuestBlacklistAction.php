<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Events\GuestBlacklistLifted;
use App\Domain\Guest\Models\Guest;
use App\Domain\Support\BaseAction;

/**
 * Lift a guest's active blacklist entry (Vol.1 §Module 24 — Parcours 4).
 *
 * Chantier 24 — M24-É12 : registre durable. L'entrée `guest_blacklists`
 * n'est jamais supprimée — elle est marquée levée (`lifted_at`,
 * `lifted_by_user_id`, `lift_reason`). Un guest sans épisode actif est
 * un no-op silencieux (idempotent, symétrique à
 * {@see BlacklistGuestAction}).
 */
final class LiftGuestBlacklistAction extends BaseAction
{
    public function execute(string $guestId, string $reason, string $actorId): Guest
    {
        return $this->transaction(function () use ($guestId, $reason, $actorId): Guest {
            /** @var Guest $guest */
            $guest = Guest::findOrFail($guestId);

            $updated = $guest->blacklists()->whereNull('lifted_at')->update([
                'lifted_at' => now(),
                'lifted_by_user_id' => $actorId,
                'lift_reason' => $reason,
            ]);

            if ($updated > 0) {
                $this->emit(new GuestBlacklistLifted($guest, $reason, $actorId));
            }

            return $guest->fresh();
        });
    }
}
