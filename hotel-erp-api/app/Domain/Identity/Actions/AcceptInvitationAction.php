<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\AcceptInvitationInput;
use App\Domain\Identity\Events\UserCreated;
use App\Domain\Identity\Events\UserInvitationAccepted;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Accepts a pending invitation.
 *
 *   - Looks up the invitation by SHA-256(token).
 *   - Validates it is still pending (not expired / revoked /
 *     already accepted).
 *   - Creates the User (or attaches to the existing one if the
 *     email matches).
 *   - Marks the invitation `accepted_at`.
 *   - Persists a `user_roles` row.
 *   - Emits `UserInvitationAccepted`.
 *
 * Throws `RuntimeException` on:
 *   - unknown / expired / revoked / already-accepted token
 *   - missing role or establishment
 */
final class AcceptInvitationAction extends BaseAction
{
    public function execute(AcceptInvitationInput $input): array
    {
        return $this->transaction(function () use ($input): array {
            $tokenHash = hash('sha256', $input->raw_token);

            $invitation = UserInvitation::query()
                ->where('token_hash', $tokenHash)
                ->first();

            if (! $invitation) {
                throw new RuntimeException('Invalid invitation token.');
            }

            if (! $invitation->isPending()) {
                if ($invitation->isAccepted()) {
                    throw new RuntimeException('Invitation has already been accepted.');
                }
                if ($invitation->isRevoked()) {
                    throw new RuntimeException('Invitation has been revoked.');
                }
                throw new RuntimeException('Invitation has expired.');
            }

            $role = Role::query()->find($invitation->role_id);
            if (! $role) {
                throw new RuntimeException('Invitation role no longer exists.');
            }

            // Find or create the user.
            $user = User::query()
                ->withTrashed()
                ->where('email', $invitation->email)
                ->first();

            if ($user && $user->trashed()) {
                $user->restore();
            }

            if (! $user) {
                $user = User::create([
                    'email' => $invitation->email,
                    'name' => $input->name !== '' ? $input->name : ($invitation->name ?? 'New user'),
                    'password' => Hash::make($input->password),
                    'locale' => $input->locale ?? $invitation->locale,
                    'email_verified_at' => Carbon::now(),
                ]);

                $this->emit(new UserCreated(
                    user: $user,
                    origin: 'invitation_accepted',
                    actorId: $user->id,
                ));
            } else {
                // Re-attaching: refresh password (the invitee
                // chose a new one), update locale if supplied.
                $user->update([
                    'password' => Hash::make($input->password),
                    'locale' => $input->locale ?? $invitation->locale,
                ]);
            }

            // Mark invitation accepted.
            $invitation->update([
                'accepted_at' => Carbon::now(),
                'accepted_by_user_id' => $user->id,
            ]);

            // Persist the role assignment (idempotent).
            $userRole = UserRole::query()
                ->where('user_id', $user->id)
                ->where('role_id', $invitation->role_id)
                ->where('establishment_id', $invitation->establishment_id)
                ->first();

            if (! $userRole) {
                $userRole = UserRole::create([
                    'user_id' => $user->id,
                    'role_id' => $invitation->role_id,
                    'establishment_id' => $invitation->establishment_id,
                    'granted_by' => $invitation->invited_by,
                    'granted_at' => Carbon::now(),
                ]);
            } else {
                $userRole->update([
                    'revoked_at' => null,
                    'revoked_by' => null,
                    'revoked_reason' => null,
                    'granted_by' => $invitation->invited_by,
                    'granted_at' => Carbon::now(),
                ]);
            }

            $this->emit(new UserInvitationAccepted(
                invitation: $invitation->refresh(),
                user: $user->refresh(),
                userRole: $userRole->refresh(),
            ));

            return [
                'user' => $user,
                'invitation' => $invitation,
                'user_role' => $userRole,
            ];
        });
    }
}
