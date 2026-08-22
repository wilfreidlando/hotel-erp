<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Events\GuestCorrespondenceConfirmed;
use App\Domain\Guest\Exceptions\InvalidCorrespondenceStatusException;
use App\Domain\Guest\Models\GuestCorrespondenceCluster;
use App\Domain\Support\BaseAction;

/**
 * Module 24 — un humain valide un cluster proposé (D-035 §1/§3).
 * Seul un cluster PROPOSED peut être confirmé — un cluster déjà
 * confirmé ou rejeté ne se re-valide pas silencieusement.
 */
final class ValidateGuestCorrespondenceAction extends BaseAction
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
                'status' => GuestCorrespondenceCluster::STATUS_CONFIRMED,
                'validated_by_user_id' => $actorId,
                'validated_at' => now(),
            ]);

            $fresh = $cluster->fresh();
            $this->emit(new GuestCorrespondenceConfirmed($fresh, $actorId));

            return $fresh;
        });
    }
}
