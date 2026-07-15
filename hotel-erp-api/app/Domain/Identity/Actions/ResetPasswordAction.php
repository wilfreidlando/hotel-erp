<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\ResetPasswordInput;
use App\Domain\Identity\Events\PasswordResetCompleted;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Consumes a one-time password-reset token and updates the
 * user's password.
 *
 *   - Validates the token (existence + 60-minute TTL).
 *   - Hashes and saves the new password.
 *   - Revokes all active sessions / Sanctum tokens.
 *   - Deletes the consumed token row.
 *   - Emits `PasswordResetCompleted`.
 *
 * Throws `ValidationException` on unknown / expired tokens (with
 * a stable error code so the UI can show a clear message).
 */
final class ResetPasswordAction extends BaseAction
{
    public const TOKEN_TTL_MINUTES = 60;

    public function execute(ResetPasswordInput $input): User
    {
        return $this->transaction(function () use ($input): User {
            $email = strtolower(trim($input->email));
            $tokenHash = hash('sha256', $input->raw_token);

            $row = DB::table('password_reset_tokens')
                ->where('email', $email)
                ->where('token', $tokenHash)
                ->first();

            if (! $row) {
                throw ValidationException::withMessages([
                    'token' => __('validation.exists', ['attribute' => 'token']),
                ]);
            }

            $createdAt = Carbon::parse($row->created_at);
            if ($createdAt->addMinutes(self::TOKEN_TTL_MINUTES)->isPast()) {
                DB::table('password_reset_tokens')
                    ->where('email', $email)
                    ->where('token', $tokenHash)
                    ->delete();

                throw ValidationException::withMessages([
                    'token' => 'Reset link has expired. Please request a new one.',
                ]);
            }

            $user = User::query()->where('email', $email)->first();
            if (! $user) {
                throw new RuntimeException('User not found for token.');
            }

            $user->update([
                'password' => Hash::make($input->new_password),
            ]);

            UserSession::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => Carbon::now(),
                    'revoked_reason' => 'password_reset',
                ]);

            $user->tokens()->delete();

            DB::table('password_reset_tokens')
                ->where('email', $email)
                ->delete();

            $this->emit(new PasswordResetCompleted(
                user: $user->refresh(),
            ));

            return $user;
        });
    }
}
