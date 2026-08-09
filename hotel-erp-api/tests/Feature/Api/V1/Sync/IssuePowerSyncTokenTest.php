<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Sync;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Smoke tests for `POST /api/v1/establishment/sync/token`.
 *
 * Verifies the contract documented in
 * `App\Http\Controllers\Api\V1\Sync\IssuePowerSyncTokenController`:
 *
 *   - The endpoint requires Sanctum authentication (no header = 401).
 *   - The endpoint returns a valid HS256 JWT in `data.token`.
 *   - The JWT's `establishment_id` claim matches the user's active
 *     membership (or the `X-Establishment-Id` header if present).
 *
 * The token verification intentionally does NOT pull in a JWT
 * library — we decode the payload inline with `base64_decode` so
 * the test passes whether or not `firebase/php-jwt` is installed
 * (the test env in CI may not have run `composer install` yet).
 */
final class IssuePowerSyncTokenTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function issue_token_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/establishment/sync/token');

        $response->assertStatus(401);
        $response->assertJsonStructure(['data', 'errors']);
    }

    #[Test]
    public function issue_token_returns_jwt_for_authenticated_user(): void
    {
        $user = User::factory()->create([
            'email' => 'sync-test@hotel-erp.local',
            'password' => Hash::make('test-password'),
        ]);

        $group = Group::factory()->create();
        $establishment = Establishment::factory()->create([
            'group_id' => $group->id,
            'name' => 'Test Establishment',
        ]);
        UserEstablishment::create([
            'user_id' => $user->id,
            'establishment_id' => $establishment->id,
            'active' => true,
            'left_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = $this->loginAndGetToken($user);
        $response = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson('/api/v1/establishment/sync/token');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['token', 'expires_at', 'establishment_id', 'audience'],
        ]);

        $jwt = $response->json('data.token');
        $this->assertIsString($jwt);
        $this->assertNotEmpty($jwt);
        $this->assertEquals(2, substr_count($jwt, '.'), 'JWT must have 3 dot-separated parts.');

        // Decode the payload (middle segment) and check the claims.
        $parts = explode('.', $jwt);
        $payload = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true);
        $this->assertIsArray($payload);
        $this->assertSame($user->id, $payload['sub'] ?? null);
        $this->assertSame($establishment->id, $payload['establishment_id'] ?? null);
        $this->assertSame('powersync', $payload['aud'] ?? null);
        $this->assertArrayHasKey('exp', $payload);
        $this->assertGreaterThan(time(), (int) $payload['exp']);
    }

    #[Test]
    public function issue_token_uses_x_establishment_id_header_when_present(): void
    {
        $user = User::factory()->create([
            'email' => 'sync-test2@hotel-erp.local',
            'password' => Hash::make('test-password'),
        ]);

        $group = Group::factory()->create();
        $estA = Establishment::factory()->create(['group_id' => $group->id, 'name' => 'Establishment A']);
        $estB = Establishment::factory()->create(['group_id' => $group->id, 'name' => 'Establishment B']);

        // User has access to BOTH establishments.
        UserEstablishment::create([
            'user_id' => $user->id,
            'establishment_id' => $estA->id,
            'active' => true,
            'left_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        UserEstablishment::create([
            'user_id' => $user->id,
            'establishment_id' => $estB->id,
            'active' => true,
            'left_at' => null,
            'created_at' => now()->addSecond(), // B is the most recent
            'updated_at' => now(),
        ]);

        $token = $this->loginAndGetToken($user);
        // Explicitly request estA via the header — the controller
        // should respect it.
        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token}",
            'X-Establishment-Id' => $estA->id,
        ])->postJson('/api/v1/establishment/sync/token');

        $response->assertStatus(200);
        $this->assertSame($estA->id, $response->json('data.establishment_id'));
    }

    /**
     * Helper: login as the given user and return the Sanctum bearer
     * token. Avoids going through the full MFA flow.
     */
    private function loginAndGetToken(User $user): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'test-password',
        ]);
        $response->assertStatus(200);
        return (string) $response->json('meta.token');
    }
}
