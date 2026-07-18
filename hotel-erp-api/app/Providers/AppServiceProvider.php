<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Lamport\LamportClock;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Redis\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\ServiceProvider;

/**
 * Composition root for the API service provider (cross-cutting).
 *
 * Domain-specific bindings live in their own provider per bounded
 * context (e.g. `EstablishmentServiceProvider`, in Phase 0.B).
 *
 * Responsibilities here:
 *   - Register the {@see \App\Support\Tenancy\Contracts\TenancyContext}
 *     binding (done in {@see DomainServiceProvider}).
 *   - Lazy singleton for {@see LamportClock} (ADR-0004).
 */
final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LamportClock::class, function ($app): LamportClock {
            return new LamportClock(
                redisPrefix: (string) config('lamport.prefix', 'lamport:counter'),
                db: $app->make(ConnectionInterface::class),
                redis: $app->make(Connection::class),
            );
        });

        // TenancyContext is bound as a singleton in DomainServiceProvider
        // (it must be reset between async jobs / Octane requests, so the
        // shared kernel owns the lifecycle).
    }

    public function boot(): void
    {
        // Rate limiters for public endpoints. Keyed by IP so
        // attackers can't bypass with a single spoofed email.
        $this->configureRateLimiters();

        // No domain models are wired here in Phase 0.A. The audit
        // observer registration is in DomainServiceProvider so that
        // the cross-cutting team can curate the AUDITED_MODELS list
        // when adding new domains.
    }

    private function configureRateLimiters(): void
    {
        // Self-service signup — generous enough that a hotelier
        // can retype the form after a typo, strict enough that a
        // scripted attacker can't farm accounts. 10 attempts / hour
        // per IP is the sweet spot (the password validator also
        // rejects weak passwords before we even hit the action).
        RateLimiter::for('signup', function (Request $request): array {
            return [Limit::perHour(10)->by($request->ip())];
        });
    }
}
