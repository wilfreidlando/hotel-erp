<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Events\GuestCorrespondenceSplit;
use App\Domain\Guest\Models\GuestCorrespondence;
use App\Domain\Guest\Models\GuestCorrespondenceCluster;
use App\Domain\Support\BaseAction;

/**
 * Module 24 — dé-fusion : retire une fiche d'un cluster de
 * correspondance, « toujours possible et tracée » (D-035 §4).
 *
 * S'il ne reste plus qu'un seul membre après le retrait, le cluster
 * ne désigne plus de correspondance réelle — il est marqué REJECTED
 * (jamais supprimé, P8) plutôt que laissé CONFIRMED avec une seule
 * fiche.
 */
final class SplitGuestCorrespondenceAction extends BaseAction
{
    public function execute(GuestCorrespondence $member, string $actorId, string $reason): void
    {
        $this->transaction(function () use ($member, $actorId, $reason): void {
            $cluster = $member->cluster()->lockForUpdate()->first();
            $clusterId = $member->cluster_id;
            $guestId = $member->guest_id;

            $member->delete();

            $remaining = GuestCorrespondence::query()->where('cluster_id', $clusterId)->count();
            if ($remaining < 2 && $cluster !== null) {
                $cluster->update(['status' => GuestCorrespondenceCluster::STATUS_REJECTED]);
            }

            $this->emit(new GuestCorrespondenceSplit($clusterId, $guestId, $actorId, $reason));
        });
    }
}
