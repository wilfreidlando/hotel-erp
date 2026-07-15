<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\AttachUserEstablishmentInput;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Attaches a user to an establishment (idempotent).
 *
 * If the pivot row already exists:
 *   - Updates the role / department / active flag.
 *   - If the membership had been deactivated (`left_at` set), resets
 *     `left_at` to null and `joined_at` to now() — re-engages the user.
 *
 * Returns the up-to-date pivot model.
 */
final class AttachUserEstablishmentAction extends BaseAction
{
    public function execute(AttachUserEstablishmentInput $input): UserEstablishment
    {
        return $this->transaction(function () use ($input): UserEstablishment {
            $existing = UserEstablishment::query()
                ->where('user_id', $input->user_id)
                ->where('establishment_id', $input->establishment_id)
                ->first();

            if ($existing) {
                $existing->update([
                    'role' => $input->role,
                    'department_id' => $input->department_id,
                    'active' => $input->active,
                    'left_at' => $input->active ? null : Carbon::now(),
                ]);

                return $existing->refresh();
            }

            return UserEstablishment::create([
                'user_id' => $input->user_id,
                'establishment_id' => $input->establishment_id,
                'role' => $input->role,
                'department_id' => $input->department_id,
                'active' => $input->active,
                'joined_at' => Carbon::now(),
                'left_at' => null,
            ]);
        });
    }
}
