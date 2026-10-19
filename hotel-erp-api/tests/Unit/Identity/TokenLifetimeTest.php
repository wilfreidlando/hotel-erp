<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Domain\Identity\Services\TokenLifetime;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * D-086 — Tests unitaires du service `TokenLifetime`.
 *
 * Le service est l'unique source de vérité pour la date d'expiration
 * des tokens Sanctum. Avant D-086, les tokens n'expiraient jamais
 * (`config/sanctum.php:expiration => null`), ce qui violait la
 * pratique de sécurité standard.
 */
final class TokenLifetimeTest extends TestCase
{
    #[Test]
    public function user_profile_returns_default_seven_days(): void
    {
        config(['sanctum.token_lifetime_user_days' => 7]);

        $expiresAt = TokenLifetime::expiresAtFor(TokenLifetime::PROFILE_USER);

        $this->assertSame(7, TokenLifetime::daysFor(TokenLifetime::PROFILE_USER));
        $this->assertTrue($expiresAt->isAfter(CarbonImmutable::now()->addDays(6)));
        $this->assertTrue($expiresAt->isBefore(CarbonImmutable::now()->addDays(8)));
    }

    #[Test]
    public function terminal_profile_returns_default_three_hundred_sixty_five_days(): void
    {
        config(['sanctum.token_lifetime_terminal_days' => 365]);

        $expiresAt = TokenLifetime::expiresAtFor(TokenLifetime::PROFILE_TERMINAL);

        $this->assertSame(365, TokenLifetime::daysFor(TokenLifetime::PROFILE_TERMINAL));
        $this->assertTrue($expiresAt->isAfter(CarbonImmutable::now()->addDays(364)));
    }

    #[Test]
    public function respects_environment_override(): void
    {
        config(['sanctum.token_lifetime_user_days' => 1]);

        $this->assertSame(1, TokenLifetime::daysFor(TokenLifetime::PROFILE_USER));
    }

    #[Test]
    public function falls_back_to_one_day_when_config_is_zero_or_negative(): void
    {
        config(['sanctum.token_lifetime_user_days' => 0]);

        $this->assertSame(1, TokenLifetime::daysFor(TokenLifetime::PROFILE_USER));
    }

    #[Test]
    public function throws_on_unknown_profile(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TokenLifetime::daysFor('bogus-profile');
    }

    #[Test]
    public function custom_now_is_respected(): void
    {
        $now = CarbonImmutable::parse('2026-01-15 10:00:00');

        $expiresAt = TokenLifetime::expiresAtFor(TokenLifetime::PROFILE_USER, $now);

        $this->assertSame('2026-01-22 10:00:00', $expiresAt->toIso8601String());
    }
}
