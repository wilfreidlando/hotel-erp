<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Refreshes a Sanctum token for the authenticated user.
 *
 *   - The current token (when supplied) is revoked.
 *   - A fresh token is issued.
 *   - The corresponding `user_sessions` row is updated.
 *
 * This is the "rotate the bearer" pattern — defense in depth
 * against token leakage. The caller must already be authenticated.
 */
final class RefreshAuthTokenAction extends BaseAction
{
    /**
     * @return array{token: string, user: User}
     */
    public function execute(User $user, ?string $currentTokenId = null, ?string $deviceName = null): array
    {
        return $this->transaction(function () use ($user, $currentTokenId, $deviceName): array {
            if ($currentTokenId !== null) {
                $user->tokens()->where('id', $currentTokenId)->delete();
            }

            $tokenName = $deviceName !== null && $deviceName !== ''
                ? 'web:' . $deviceName
                : 'web';

            $accessToken = $user->createToken(
                $tokenName,
                ['*'],
                \App\Domain\Identity\Services\TokenLifetime::expiresAtFor(
                    \App\Domain\Identity\Services\TokenLifetime::PROFILE_USER,
                ),
            );
            $plain = $accessToken->plainTextToken;

            $user->update([
                'last_login_at' => Carbon::now(),
            ]);

            return [
                'token' => $plain,
                'user' => $user->refresh()->loadMissing(['userRoles.role', 'establishments']),
            ];
        });
    }
}
