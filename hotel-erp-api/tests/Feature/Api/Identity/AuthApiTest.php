<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Identity;

use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Smoke tests for the authentication envelope.
 *
 * Covers the contract documented in ADR-0005 + the exception
 * handler in {@see bootstrap/app.php}:
 *
 *   - POST /api/v1/auth/login (bad password) → 422 with errors[].code
 *   - POST /api/v1/auth/login (unknown email) → 422 (no enumeration)
 *   - POST /api/v1/auth/login (good creds)   → 200 with user + token
 *   - GET  /api/v1/users  (no Authorization) → 401 with errors[0].code
 *   - GET  /api/v1/users  (bogus token)      → 401
 *
 * These are intentionally lightweight — the LoginAction has its own
 * unit tests. Here we verify the HTTP layer renders the right
 * status + envelope.
 */
final class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function login_with_bad_password_returns_422_with_validation_error(): void
    {
        User::factory()->create([
            'email' => 'admin@hotel-erp.local',
            'password' => Hash::make('admin'),
            'is_platform_admin' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@hotel-erp.local',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure([
            'data',
            'errors' => [['code', 'message', 'field']],
            'meta',
        ]);
        $this->assertNull($response->json('data'));
        $this->assertSame('VALIDATION_FAILED', $response->json('errors.0.code'));
        $this->assertSame('email', $response->json('errors.0.field'));
    }

    #[Test]
    public function login_with_unknown_email_returns_same_422_as_bad_password(): void
    {
        // Account-enumeration protection: an unknown email must return
        // the exact same envelope as a known email + bad password.
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'unknown@hotel-erp.local',
            'password' => 'whatever',
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['data', 'errors', 'meta']);
        $this->assertSame('VALIDATION_FAILED', $response->json('errors.0.code'));
    }

    #[Test]
    public function protected_route_without_token_returns_401_with_stable_error_code(): void
    {
        $response = $this->getJson('/api/v1/users');

        $response->assertStatus(401);
        $response->assertJsonStructure(['data', 'errors' => [['code', 'message']], 'meta']);
        $this->assertNull($response->json('data'));

        // The exception handler in bootstrap/app.php maps
        // AuthenticationException to the UNAUTHENTICATED code —
        // never to a localized message or a redirect to a `login`
        // named route.
        $code = $response->json('errors.0.code');
        $this->assertIsString($code);
        $this->assertNotEmpty($code);
    }

    #[Test]
    public function protected_route_with_bogus_token_returns_401(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer not-a-real-token',
        ])->getJson('/api/v1/users');

        $response->assertStatus(401);
        $response->assertJsonStructure(['data', 'errors', 'meta']);
    }

    #[Test]
    public function login_with_good_credentials_returns_200_with_user_and_token(): void
    {
        User::factory()->create([
            'email' => 'admin@hotel-erp.local',
            'password' => Hash::make('admin'),
            'is_platform_admin' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@hotel-erp.local',
            'password' => 'admin',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'email',
            ],
            'meta' => ['token', 'session'],
        ]);
        $this->assertNotEmpty($response->json('meta.token'));
    }
}
