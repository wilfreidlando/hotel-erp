<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for the auth API (Module 4 — /auth/*).
 *
 * Covers the public and authenticated endpoints of the AuthController.
 * Also covers the cross-cutting 401 envelope contract for any
 * `auth:sanctum`-protected endpoint (see GET /users below).
 */
final class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'email' => 'auth@example.com',
            'password' => 'Good-pass-1234!',
        ]);
    }

    // ─── POST /auth/login ──────────────────────────────────────────────────

    #[Test]
    public function login_returns_token_on_valid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'auth@example.com',
            'password' => 'Good-pass-1234!',
            'device_name' => 'phpunit',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => ['id', 'email', 'name'],
                'meta' => ['token', 'session'],
            ]);

        $token = $response->json('meta.token');
        $this->assertNotEmpty($token);
        // Sanctum token format is "<personal_access_tokens.id>|<hash>" —
        // not the user's id. We just verify it's a non-empty string.
    }

    #[Test]
    public function login_returns_422_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'auth@example.com',
            'password' => 'WRONG',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    #[Test]
    public function login_returns_422_with_unknown_email(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'nobody@example.com',
            'password' => 'whatever',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    #[Test]
    public function login_validates_required_fields(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    // ─── POST /auth/logout ─────────────────────────────────────────────────

    #[Test]
    public function logout_requires_authentication(): void
    {
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
    }

    #[Test]
    public function logout_revokes_current_token(): void
    {
        $token = $this->user->createToken('phpunit')->plainTextToken;
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $response->assertOk()->assertJsonPath('data.revoked', true);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    // ─── GET /auth/me ──────────────────────────────────────────────────────

    #[Test]
    public function me_returns_authenticated_user(): void
    {
        $token = $this->user->createToken('phpunit')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');

        $response->assertOk()
            ->assertJsonPath('data.id', $this->user->id)
            ->assertJsonPath('data.email', 'auth@example.com');
    }

    #[Test]
    public function me_requires_authentication(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    // ─── POST /auth/refresh ────────────────────────────────────────────────

    #[Test]
    public function refresh_returns_a_new_token(): void
    {
        $token = $this->user->createToken('phpunit')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/refresh');

        $response->assertOk()
            ->assertJsonStructure(['data' => ['id'], 'meta' => ['token']]);
    }

    // ─── POST /auth/password/request-reset ─────────────────────────────────

    #[Test]
    public function request_password_reset_returns_200_for_unknown_email(): void
    {
        $response = $this->postJson('/api/v1/auth/password/request-reset', [
            'email' => 'nobody@example.com',
        ]);

        $response->assertOk()->assertJsonPath('data.sent', true);
    }

    #[Test]
    public function request_password_reset_returns_200_for_known_email(): void
    {
        $response = $this->postJson('/api/v1/auth/password/request-reset', [
            'email' => 'auth@example.com',
        ]);

        $response->assertOk()->assertJsonPath('data.sent', true);
    }

    #[Test]
    public function request_password_reset_validates_email(): void
    {
        $this->postJson('/api/v1/auth/password/request-reset', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    // ─── 401 envelope contract (any auth:sanctum-protected endpoint) ───────
    //
    // Regression: the global render handler in bootstrap/app.php used to
    // fall through to the generic 500 branch for Illuminate\Auth\AuthenticationException,
    // producing a 500 with code INTERNAL_ERROR and a leaked
    // "Route [login] not defined." message in debug mode. After the fix,
    // the response is 401 with a stable UNAUTHENTICATED code and the
    // standard envelope (data:null, errors:[{code, message}], meta.request_id).

    #[Test]
    public function users_index_returns_401_with_stable_envelope_when_no_auth_header(): void
    {
        $response = $this->getJson('/api/v1/users');

        $response->assertStatus(401)
            ->assertJsonPath('data', null)
            ->assertJsonPath('errors.0.code', 'UNAUTHENTICATED')
            ->assertJsonStructure([
                'data',
                'errors' => [['code', 'message']],
                'meta' => ['request_id'],
            ]);
    }

    #[Test]
    public function users_index_returns_401_with_stable_envelope_when_token_is_invalid(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer this-is-not-a-real-token')
            ->getJson('/api/v1/users');

        $response->assertStatus(401)
            ->assertJsonPath('data', null)
            ->assertJsonPath('errors.0.code', 'UNAUTHENTICATED')
            ->assertJsonStructure([
                'data',
                'errors' => [['code', 'message']],
                'meta' => ['request_id'],
            ]);
    }

    #[Test]
    public function users_index_returns_200_when_authenticated_via_login_token(): void
    {
        // Login with right credentials → 200, returns Sanctum token.
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'auth@example.com',
            'password' => 'Good-pass-1234!',
            'device_name' => 'phpunit',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('data.email', 'auth@example.com')
            ->assertJsonStructure([
                'data' => ['id', 'email', 'name'],
                'meta' => ['token', 'session'],
            ]);

        $token = (string) $loginResponse->json('meta.token');
        $this->assertNotEmpty($token, 'login must return a Sanctum token');

        // Use that token to call an auth-protected endpoint.
        $protectedResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/users');

        $protectedResponse->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'email', 'name']],
                'meta' => ['request_id'],
            ]);
    }

    #[Test]
    public function login_with_wrong_credentials_returns_422_validation_error(): void
    {
        // The FormRequest enforces `email:rfc` and `password` rules.
        // Wrong password for an existing email still hits the action which
        // returns a domain 401, but a non-rfc email fails earlier with 422.
        $this->postJson('/api/v1/auth/login', [
            'email' => 'not-an-email',
            'password' => 'whatever',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.0.code', 'VALIDATION_FAILED');
    }
}
