<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Models\Terminal;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Issues a short-lived JWT for a terminal to authenticate with
 * PowerSync. The claims (establishment_id, terminal_id) feed the
 * PowerSync sync rules — same isolation rule as the API's RLS.
 *
 * Throws `TerminalInactiveException` if the terminal is not in
 * the active state.
 */
final class IssuePowerSyncTokenAction extends BaseAction
{
    /**
     * @return array{token: string, expires_at: \DateTimeInterface, powersync_url: string, establishment_id: string, terminal_id: string}
     */
    public function execute(Terminal $terminal): array
    {
        if (! $terminal->isActive()) {
            throw new TerminalInactiveException($terminal->id);
        }

        $ttl = (int) config('powersync.jwt_ttl_seconds', 3600);
        $now = time();

        $claims = [
            'iss' => config('app.url'),
            'aud' => config('powersync.audience'),
            'sub' => $terminal->id,
            'iat' => $now,
            'exp' => $now + $ttl,
            'establishment_id' => $terminal->establishment_id,
            'terminal_id' => $terminal->id,
        ];

        // `kid` doit matcher `client_auth.jwks.keys[].kid` du service
        // PowerSync (docker/powersync/service.yaml) — sans lui, le
        // service rejette le token (PSYNC_S2101). Même défaut trouvé et
        // corrigé côté IssuePowerSyncTokenController le 18 août 2026.
        $jwt = \Firebase\JWT\JWT::encode(
            $claims,
            config('powersync.jwt_secret'),
            'HS256',
            config('powersync.jwt_kid'),
        );

        $terminal->update(['last_seen_at' => now()]);

        return [
            'token' => $jwt,
            'expires_at' => (new \DateTimeImmutable())->setTimestamp($now + $ttl),
            'powersync_url' => config('powersync.url'),
            'establishment_id' => $terminal->establishment_id,
            'terminal_id' => $terminal->id,
        ];
    }
}

final class TerminalInactiveException extends RuntimeException
{
    public function __construct(public readonly string $terminalId)
    {
        parent::__construct("Terminal {$terminalId} is not active.");
    }
}
