<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Calcule la date d'expiration d'un token Sanctum selon son contexte
 * d'émission. Le TTL n'est plus jamais `null` (cf. D-086, audit
 * session 26 août 2026 — Sanctum `expiration` était `null`, les
 * configs custom `token_lifetime_user_days` et
 * `token_lifetime_terminal_days` étaient déclarées mais jamais
 * consommées).
 *
 * Deux profils :
 *   - `user` (login web/app) — 7 jours par défaut, configurable via
 *     `SANCTUM_TOKEN_LIFETIME_USER_DAYS`
 *   - `terminal` (PowerSync, borne, kiosque) — 365 jours par défaut,
 *     configurable via `SANCTUM_TOKEN_LIFETIME_TERMINAL_DAYS`
 *
 * C'est le seul point de décision. Les 3 sites qui créent des tokens
 * (`LoginAction`, `MfaLoginChallengeAction`, `RefreshAuthTokenAction`)
 * doivent appeler {@see expiresAtFor()} au lieu d'écrire
 * `createToken($name)` à vide.
 */
final class TokenLifetime
{
    public const PROFILE_USER = 'user';
    public const PROFILE_TERMINAL = 'terminal';

    /**
     * Calcule l'expiration d'un token selon le profil demandé.
     *
     * @param  string  $profile  `PROFILE_USER` ou `PROFILE_TERMINAL`.
     * @param  CarbonInterface|null  $now  Override pour les tests (déterministe).
     */
    public static function expiresAtFor(string $profile, ?CarbonInterface $now = null): CarbonImmutable
    {
        /** @var CarbonImmutable $base */
        $base = $now ?? CarbonImmutable::now();
        $days = self::daysFor($profile);

        return $base->addDays($days);
    }

    /**
     * TTL en jours pour un profil donné.
     */
    public static function daysFor(string $profile): int
    {
        $key = match ($profile) {
            self::PROFILE_TERMINAL => 'token_lifetime_terminal_days',
            self::PROFILE_USER => 'token_lifetime_user_days',
            default => throw new \InvalidArgumentException(
                sprintf('Unknown token lifetime profile: %s', $profile),
            ),
        };

        $raw = config("sanctum.{$key}");
        $value = is_numeric($raw) ? (int) $raw : 0;

        // Garde-fou : jamais 0 (immédiatement expiré) ni négatif.
        // On retombe sur 1 jour plutôt que d'échouer le login.
        return $value > 0 ? $value : 1;
    }
}
