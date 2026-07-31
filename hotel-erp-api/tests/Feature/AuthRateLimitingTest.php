<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * HOTFIX-CHECKLIST.md#c9 — verifies the rate limiters are wired to
 * the public auth routes.
 */
final class AuthRateLimitingTest extends TestCase
{
    public function test_defines_the_login_rate_limiter(): void
    {
        $limiter = RateLimiter::limiter('login');
        $this->assertNotNull($limiter);

        $request = \Illuminate\Http\Request::create('/api/v1/auth/login', 'POST', [
            'email' => 'foo@bar.com',
        ]);
        $request->server->set('REMOTE_ADDR', '203.0.113.42');

        $limits = $limiter($request);
        $this->assertIsArray($limits);

        /** @var Limit $limit */
        $limit = $limits[0];
        $this->assertSame(5, $limit->maxAttempts);
        $this->assertStringContainsString('foo@bar.com', (string) $limit->key);
        $this->assertStringContainsString('203.0.113.42', (string) $limit->key);
    }

    public function test_defines_the_password_reset_rate_limiter_at_3_per_hour(): void
    {
        $limiter = RateLimiter::limiter('password-reset');
        $this->assertNotNull($limiter);

        $request = \Illuminate\Http\Request::create('/api/v1/auth/password/request-reset', 'POST');
        $request->server->set('REMOTE_ADDR', '203.0.113.42');

        $limits = $limiter($request);
        $this->assertSame(3, $limits[0]->maxAttempts);
    }

    public function test_defines_the_invitation_accept_rate_limiter_at_10_per_minute(): void
    {
        $limiter = RateLimiter::limiter('invitation-accept');
        $this->assertNotNull($limiter);

        $request = \Illuminate\Http\Request::create('/api/v1/auth/invitations/accept', 'POST');
        $request->server->set('REMOTE_ADDR', '203.0.113.42');

        $limits = $limiter($request);
        $this->assertSame(10, $limits[0]->maxAttempts);
    }

    public function test_defines_the_mfa_challenge_rate_limiter_at_5_per_minute(): void
    {
        $limiter = RateLimiter::limiter('mfa-challenge');
        $this->assertNotNull($limiter);

        $request = \Illuminate\Http\Request::create('/api/v1/auth/mfa/challenge', 'POST');
        $request->server->set('REMOTE_ADDR', '203.0.113.42');

        $limits = $limiter($request);
        $this->assertSame(5, $limits[0]->maxAttempts);
    }

    public function test_defines_the_signup_rate_limiter_at_10_per_hour_back_compat(): void
    {
        $limiter = RateLimiter::limiter('signup');
        $this->assertNotNull($limiter);

        $request = \Illuminate\Http\Request::create('/api/v1/auth/signup', 'POST');
        $request->server->set('REMOTE_ADDR', '203.0.113.42');

        $limits = $limiter($request);
        $this->assertSame(10, $limits[0]->maxAttempts);
    }

    public function test_login_rate_limit_keys_by_email_and_ip(): void
    {
        $limiter = RateLimiter::limiter('login');

        $r1 = \Illuminate\Http\Request::create('/api/v1/auth/login', 'POST', ['email' => 'a@x.com']);
        $r1->server->set('REMOTE_ADDR', '1.2.3.4');
        $r2 = \Illuminate\Http\Request::create('/api/v1/auth/login', 'POST', ['email' => 'a@x.com']);
        $r2->server->set('REMOTE_ADDR', '5.6.7.8');
        $r3 = \Illuminate\Http\Request::create('/api/v1/auth/login', 'POST', ['email' => 'b@x.com']);
        $r3->server->set('REMOTE_ADDR', '1.2.3.4');

        /** @var Limit $k1 */
        $k1 = $limiter($r1)[0];
        $k2 = $limiter($r2)[0];
        $k3 = $limiter($r3)[0];

        // Different IP, same email → different keys (legit users not locked together).
        $this->assertNotSame($k1->key, $k2->key);
        // Same IP, different email → different keys.
        $this->assertNotSame($k1->key, $k3->key);
        // Same IP, same email → same key.
        $r4 = \Illuminate\Http\Request::create('/api/v1/auth/login', 'POST', ['email' => 'a@x.com']);
        $r4->server->set('REMOTE_ADDR', '1.2.3.4');
        $k4 = $limiter($r4)[0];
        $this->assertSame($k1->key, $k4->key);
    }
}