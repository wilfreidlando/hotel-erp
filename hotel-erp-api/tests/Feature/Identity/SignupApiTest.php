<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for the self-service signup endpoint
 * (Sprint 6B-1 — POST /api/v1/auth/signup).
 *
 * Covers the happy path + every documented failure mode:
 *   - successful tenant provisioning (Group + Establishment +
 *     User + legacy pivot + formal RBAC roles + trial Subscription
 *     + Sanctum token + session row)
 *   - email collision → 409 SIGNUP_EMAIL_TAKEN
 *   - weak password → 422 VALIDATION_FAILED
 *   - invalid country / currency / plan → 422 VALIDATION_FAILED
 *   - missing fields → 422
 *   - rate limiting → 429
 *
 * The test is hermetic: `RefreshDatabase` resets the schema, and
 * we seed the 3 public plans + the global roles inside `setUp()`.
 */
final class SignupApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed the 3 public plans (mirrors PlatformSeeder).
        $this->seedPublicPlans();

        // Seed the global roles (mirrors IdentitySeeder).
        $this->seedRoles();

        // Clear any pre-existing rate-limit buckets.
        RateLimiter::clear('signup:127.0.0.1');
    }

    // ─── Happy path ─────────────────────────────────────────────────────────

    #[Test]
    public function signup_provisions_a_complete_tenant_with_trial_subscription(): void
    {
        $payload = $this->validPayload();

        $response = $this->postJson('/api/v1/auth/signup', $payload);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'email',
                    'name',
                    'is_platform_admin',
                    'roles',
                    'establishments',
                ],
                'meta' => [
                    'token',
                    'session',
                    'tenant' => [
                        'group_id',
                        'establishment_id',
                        'subscription_id',
                        'plan_code',
                        'trial_ends_at',
                    ],
                ],
            ]);

        $json = $response->json();

        // 1) Group + Establishment were created
        $this->assertDatabaseHas('groups', [
            'id' => $json['meta']['tenant']['group_id'],
            'name' => 'Hôtel Sunrise Étoile',
        ]);
        $this->assertDatabaseHas('establishments', [
            'id' => $json['meta']['tenant']['establishment_id'],
            'group_id' => $json['meta']['tenant']['group_id'],
            'country_code' => 'FR',
            'currency' => 'EUR',
            'status' => 'active',
        ]);

        // 2) User was created with the correct email + verified
        $user = User::query()->where('email', 'owner@new-hotel.example')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->last_login_at);
        $this->assertFalse($user->is_platform_admin);
        $this->assertTrue(Hash::check('Good-pass-1234!', $user->password));

        // 3) Legacy pivot row
        $this->assertDatabaseHas('user_establishment', [
            'user_id' => $user->id,
            'establishment_id' => $json['meta']['tenant']['establishment_id'],
            'role' => 'owner',
            'active' => true,
        ]);

        // 4) Formal RBAC roles (group_admin + establishment_admin)
        $groupAdminId = Role::findBySlug(Role::SLUG_GROUP_ADMIN)?->id;
        $estAdminId = Role::findBySlug(Role::SLUG_ESTABLISHMENT_ADMIN)?->id;
        $this->assertNotNull($groupAdminId);
        $this->assertNotNull($estAdminId);

        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role_id' => $groupAdminId,
            'establishment_id' => $json['meta']['tenant']['establishment_id'],
            'revoked_at' => null,
        ]);
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role_id' => $estAdminId,
            'establishment_id' => $json['meta']['tenant']['establishment_id'],
            'revoked_at' => null,
        ]);

        // 5) Subscription in `trialing` status
        $subscription = Subscription::query()->findOrFail($json['meta']['tenant']['subscription_id']);
        $this->assertSame(Subscription::STATUS_TRIALING, $subscription->status);
        $this->assertSame(14, $subscription->trial_ends_at?->diffInDays($subscription->current_period_starts_at));
        $this->assertSame($json['meta']['tenant']['establishment_id'], $subscription->establishment_id);

        // 6) Token is a non-empty Sanctum bearer
        $this->assertNotEmpty($json['meta']['token']);
        $this->assertStringContainsString('|', $json['meta']['token']);
    }

    #[Test]
    public function signup_uses_default_currency_when_omitted(): void
    {
        $payload = $this->validPayload();
        unset($payload['currency']);

        $response = $this->postJson('/api/v1/auth/signup', $payload);

        $response->assertOk();
        $establishmentId = $response->json('meta.tenant.establishment_id');
        $this->assertDatabaseHas('establishments', [
            'id' => $establishmentId,
            'currency' => 'EUR', // country = FR → default = EUR
        ]);
    }

    #[Test]
    public function signup_uses_different_default_currency_for_us(): void
    {
        $payload = $this->validPayload(['country_code' => 'US', 'currency' => null]);

        $response = $this->postJson('/api/v1/auth/signup', $payload);

        $response->assertOk();
        $establishmentId = $response->json('meta.tenant.establishment_id');
        $this->assertDatabaseHas('establishments', [
            'id' => $establishmentId,
            'currency' => 'USD',
        ]);
    }

    // ─── Failure modes ──────────────────────────────────────────────────────

    #[Test]
    public function signup_returns_409_when_email_is_already_taken(): void
    {
        User::factory()->create(['email' => 'owner@new-hotel.example']);

        $response = $this->postJson('/api/v1/auth/signup', $this->validPayload());

        $response->assertStatus(409)
            ->assertJsonPath('errors.0.code', 'SIGNUP_EMAIL_TAKEN')
            ->assertJsonPath('errors.0.field', 'email');
    }

    #[Test]
    public function signup_returns_422_for_weak_password(): void
    {
        $payload = $this->validPayload(['password' => 'short']);

        $response = $this->postJson('/api/v1/auth/signup', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    #[Test]
    public function signup_returns_422_for_unknown_plan_code(): void
    {
        $response = $this->postJson('/api/v1/auth/signup', $this->validPayload(['plan_code' => 'phantom']));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['plan_code']);
    }

    #[Test]
    public function signup_returns_422_for_inactive_plan(): void
    {
        Plan::query()->where('code', 'starter')->update(['is_active' => false]);

        $response = $this->postJson('/api/v1/auth/signup', $this->validPayload());

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.code', 'SIGNUP_PLAN_INVALID')
            ->assertJsonPath('errors.0.field', 'plan_code');
    }

    #[Test]
    public function signup_returns_422_for_non_public_plan(): void
    {
        Plan::query()->where('code', 'starter')->update(['is_public' => false]);

        $response = $this->postJson('/api/v1/auth/signup', $this->validPayload());

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.code', 'SIGNUP_PLAN_INVALID');
    }

    #[Test]
    public function signup_returns_422_for_invalid_country_code(): void
    {
        $response = $this->postJson('/api/v1/auth/signup', $this->validPayload(['country_code' => 'ZZ']));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['country_code']);
    }

    #[Test]
    public function signup_returns_422_when_required_fields_are_missing(): void
    {
        $response = $this->postJson('/api/v1/auth/signup', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'email',
                'password',
                'name',
                'hotel_name',
                'country_code',
                'plan_code',
            ]);
    }

    #[Test]
    public function signup_is_rate_limited_per_ip(): void
    {
        // The `signup` throttle allows 10 hits per hour per IP.
        // 11 successive calls must trigger a 429.
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/signup', $this->validPayload([
                'email' => "owner+{$i}@new-hotel.example",
            ]))->assertOk();
        }

        $response = $this->postJson('/api/v1/auth/signup', $this->validPayload([
            'email' => 'owner+11@new-hotel.example',
        ]));
        $response->assertStatus(429);
    }

    // ─── RLS posture ────────────────────────────────────────────────────────

    #[Test]
    public function signup_runs_inside_a_transaction_with_bypass_rls(): void
    {
        // Smoke test: the action should commit cleanly even though
        // there is no tenant context at the start of the request.
        // (A regression here would surface as a QueryException
        // because the new tenant rows would be filtered by RLS.)
        $this->postJson('/api/v1/auth/signup', $this->validPayload())
            ->assertOk();

        $this->assertSame(1, Group::query()->count());
        $this->assertSame(1, Establishment::query()->count());
        $this->assertSame(1, User::query()->where('is_platform_admin', false)->count());
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'email' => 'owner@new-hotel.example',
            'password' => 'Good-pass-1234!',
            'name' => 'Hélène Martin',
            'hotel_name' => 'Hôtel Sunrise Étoile',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'plan_code' => 'starter',
            'locale' => 'fr',
        ], $overrides);
    }

    private function seedPublicPlans(): void
    {
        $plans = [
            ['code' => 'starter', 'name' => 'Starter', 'price' => 99.00, 'currency' => 'EUR', 'billing_period' => 'monthly', 'trial_days' => 14, 'sort_order' => 10, 'included_establishments' => 1, 'included_users' => 5, 'overage_policy' => 'block'],
            ['code' => 'professional', 'name' => 'Professional', 'price' => 349.00, 'currency' => 'EUR', 'billing_period' => 'monthly', 'trial_days' => 21, 'sort_order' => 20, 'included_establishments' => 5, 'included_users' => 25, 'overage_policy' => 'charge'],
            ['code' => 'enterprise', 'name' => 'Enterprise', 'price' => 4990.00, 'currency' => 'EUR', 'billing_period' => 'yearly', 'trial_days' => 30, 'sort_order' => 30, 'included_establishments' => 50, 'included_users' => 200, 'overage_policy' => 'charge'],
        ];
        foreach ($plans as $def) {
            Plan::updateOrCreate(['code' => $def['code']], array_merge($def, [
                'status' => 'active',
                'is_active' => true,
                'is_public' => true,
            ]));
        }
    }

    private function seedRoles(): void
    {
        $roles = [
            Role::SLUG_GROUP_ADMIN,
            Role::SLUG_ESTABLISHMENT_ADMIN,
            Role::SLUG_DIRECTOR,
            Role::SLUG_MANAGER,
            Role::SLUG_RECEPTIONIST,
        ];
        foreach ($roles as $slug) {
            Role::updateOrCreate(['slug' => $slug], [
                'name' => ucfirst(str_replace('_', ' ', $slug)),
                'is_system' => true,
            ]);
        }
    }
}
