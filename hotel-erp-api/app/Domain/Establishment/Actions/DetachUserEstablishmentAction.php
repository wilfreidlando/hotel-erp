<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Detaches a user from an establishment (soft detach).
 *
 * The pivot row is preserved (audit trail) but `active` is flipped to
 * false and `left_at` is stamped with the current time. The user can
 * be re-attached later by `AttachUserEstablishmentAction`.
 */
final class DetachUserEstablishmentAction extends BaseAction
{
    public function execute(string $userId, string $establishmentId, string $actorId): UserEstablishment
    {
        return $this->transaction(function () use ($userId, $establishmentId): UserEstablishment {
            $membership = UserEstablishment::query()
                ->where('user_id', $userId)
                ->where('establishment_id', $establishmentId)
                ->firstOrFail();

            $membership->update([
                'active' => false,
                'left_at' => Carbon::now(),
            ]);

            return $membership->refresh();
        });
    }
}
