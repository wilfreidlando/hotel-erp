<?php

declare(strict_types=1);

namespace App\Providers;

use App\Console\Commands\RenewDueSubscriptionsCommand;
use App\Console\Commands\RunNightAudit;
use App\Support\Lamport\LamportClock;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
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
 *   - Console schedule (night audit, retry queues, etc.).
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

        // Register the console schedule.
        $this->registerSchedule();

        // No domain models are wired here in Phase 0.A. The audit
        // observer registration is in DomainServiceProvider so that
        // the cross-cutting team can curate the AUDITED_MODELS list
        // when adding new domains.
    }

    /**
     * Register scheduled tasks. Hotel-local time defaults to the
     * APP_TIMEZONE env (typically 'Europe/Paris' for FR establishments);
     * the command internally uses CarbonImmutable::today() against that
     * timezone so multi-timezone chains behave correctly.
     */
    private function registerSchedule(): void
    {
        $this->app->booted(function (): void {
            /** @var Schedule $schedule */
            $schedule = $this->app->make(Schedule::class);

            // Sprint M2 — Night audit.
            // Runs once per day at 02:00 to post the room charge of the
            // previous night for every CHECKED_IN reservation. The action
            // is idempotent on (reservation_line_id, date) so re-running
            // is safe. withoutOverlapping ensures a single execution even
            // if the previous run is still in flight.
            $schedule->command(RunNightAudit::class)
                ->dailyAt('02:00')
                ->name('night-audit')
                ->withoutOverlapping(60) // 60-min lock to prevent concurrent runs
                ->onOneServer()
                ->runInBackground();

            // Chantier 15 (lot 6) — renouvellement des souscriptions
            // SaaS et génération de la facture récurrente (M7). Toutes
            // les heures plutôt qu'une fois par jour : si une
            // exécution est manquée (déploiement, panne), le retard
            // de facturation reste borné à une heure au lieu d'un
            // jour — la commande elle-même rattrape tout retard plus
            // long sans double facturation (idempotence par période).
            $schedule->command(RenewDueSubscriptionsCommand::class)
                ->hourly()
                ->name('subscriptions-renew-due')
                ->withoutOverlapping(30)
                ->onOneServer()
                ->runInBackground();
        });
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

        // HOTFIX-CHECKLIST.md#c9 — login attempts.
        // Keyed by (email, IP) so a brute-force from one IP can't lock
        // out a legit user from another IP, but a credential-stuffing
        // attack from a botnet is throttled per email.
        // 5/min is the industry standard (OWASP Authentication Best
        // Practices §4.2 — Account Lockout).
        RateLimiter::for('login', function (Request $request): array {
            $email = (string) $request->input('email', '');
            $key = $email !== '' ? $email . '|' . $request->ip() : $request->ip();
            return [Limit::perMinute(5)->by($key)];
        });

        // Password reset — abuse vector for email bombing and account
        // enumeration. 3/hour per IP is enough for legitimate users
        // who clicked the wrong link.
        RateLimiter::for('password-reset', function (Request $request): array {
            return [Limit::perHour(3)->by($request->ip())];
        });

        // Invitation acceptance — protected because the token is in
        // the URL. A leaked link can be brute-forced at the route
        // level; 10/min per IP gives legitimate users a buffer.
        RateLimiter::for('invitation-accept', function (Request $request): array {
            return [Limit::perMinute(10)->by($request->ip())];
        });

        // MFA challenge — same as login, prevents brute-force on
        // the 6-digit TOTP. TOTP itself has rate limiting built in
        // (RFC 6238 §5.2 — drifting window) but we add a coarse
        // layer at the HTTP boundary too.
        RateLimiter::for('mfa-challenge', function (Request $request): array {
            return [Limit::perMinute(5)->by($request->ip())];
        });
    }
}
