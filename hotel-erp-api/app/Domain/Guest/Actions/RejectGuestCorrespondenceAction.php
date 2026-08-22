<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Events\GuestCorrespondenceRejected;
use App\Domain\Guest\Exceptions\InvalidCorrespondenceStatusException;
use App\Domain\Guest\Models\GuestCorrespondenceCluster;
use App\Domain\Support\BaseAction;

/**
 * Module 24 — un humain rejette un cluster proposé : ces fiches ne
 * sont pas la même personne (D-035 §1). Le cluster et ses membres
 * restent en base, marqués REJECTED — jamais supprimés (P8).
 */
final class RejectGuestCorrespondenceAction extends BaseAction
{
    public function execute(GuestCorrespondenceCluster $cluster, string $actorId): GuestCorrespondenceCluster
    {
        return $this->transaction(function () use ($cluster, $actorId): GuestCorrespondenceCluster {
            if ($cluster->status !== GuestCorrespondenceCluster::STATUS_PROPOSED) {
                throw new InvalidCorrespondenceStatusException(
                    $cluster->id,
                    $cluster->status,
                    GuestCorrespondenceCluster::STATUS_PROPOSED,
                );
            }

            $cluster->update([
                'status' => GuestCorrespondenceCluster::STATUS_REJECTED,
                'validated_by_user_id' => $actorId,
                'validated_at' => now(),
            ]);

            $fresh = $cluster->fresh();
            $this->emit(new GuestCorrespondenceRejected($fresh, $actorId));

            return $fresh;
        });
    }
}
