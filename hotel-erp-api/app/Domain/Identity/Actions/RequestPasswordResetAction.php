<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\RequestPasswordResetInput;
use App\Domain\Identity\Events\PasswordResetRequested;
use App\Domain\Identity\Models\User;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Generates a one-time password-reset token and stores its hash
 * in `password_reset_tokens`. Always returns true to the caller
 * to avoid account enumeration.
 *
 * If the email is not associated with a user, the action still
 * returns true without emitting any event (no token row is
 * written, no email is sent).
 */
final class RequestPasswordResetAction extends BaseAction
{
    public function execute(RequestPasswordResetInput $input): bool
    {
        $email = strtolower(trim($input->email));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            return true;
        }

        $rawToken = $this->generateToken();
        $tokenHash = hash('sha256', $rawToken);

        $this->transaction(function () use ($user, $email, $tokenHash): void {
            // Replace any existing tokens for the email — only
            // the latest request is valid.
            DB::table('password_reset_tokens')
                ->where('email', $email)
                ->delete();

            DB::table('password_reset_tokens')->insert([
                'email' => $email,
                'token' => $tokenHash,
                'created_at' => now(),
            ]);
        });

        $resetUrl = $this->buildResetUrl($rawToken, $input->locale);

        $this->emit(new PasswordResetRequested(
            user: $user,
            rawToken: $rawToken,
            resetUrl: $resetUrl,
            locale: $input->locale,
        ));

        return true;
    }

    private function generateToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private function buildResetUrl(string $rawToken, string $locale): string
    {
        $base = rtrim((string) config('app.frontend_url', config('app.url')), '/');

        return $base . '/' . $locale . '/reset-password?token=' . urlencode($rawToken);
    }
}
