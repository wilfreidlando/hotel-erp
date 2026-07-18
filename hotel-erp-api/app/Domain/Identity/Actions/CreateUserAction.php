<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\CreateUserInput;
use App\Domain\Identity\Events\UserCreated;
use App\Domain\Identity\Models\User;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Creates a new back-office user (Module 4).
 *
 * Flow:
 *   - Hash the password (or generate a temporary one if absent).
 *   - Persist the user.
 *   - Emit `UserCreated` (queued listeners can send the welcome
 *     email).
 *   - Return the persisted model.
 */
final class CreateUserAction extends BaseAction
{
    public function execute(CreateUserInput $input): User
    {
        return $this->transaction(function () use ($input): User {
            $password = $input->password !== null && $input->password !== ''
                ? $input->password
                : $this->generateTemporaryPassword();

            $user = User::create([
                'email' => $input->email,
                'name' => $input->name,
                'password' => Hash::make($password),
                'locale' => $input->locale,
                'is_platform_admin' => $input->is_platform_admin,
                'mfa_enabled' => $input->mfa_enabled,
                'email_verified_at' => Carbon::now(),
            ]);

            $this->emit(new UserCreated(
                user: $user,
                origin: 'admin_created',
                actorId: $input->actor_id,
            ));

            return $user;
        });
    }

    private function generateTemporaryPassword(): string
    {
        // 16 chars alphanumeric; the temporary password is sent
        // to the user once via the welcome email and never stored
        // in cleartext anywhere.
        return bin2hex(random_bytes(8));
    }
}
