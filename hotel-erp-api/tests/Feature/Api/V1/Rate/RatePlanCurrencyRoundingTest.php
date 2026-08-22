<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Rate;

use App\Domain\Configuration\Models\Currency;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 3 — M8-18/D-032 : « un prix saisi par un humain — tarif,
 * supplément — est un multiple de 25 en franc CFA, contrôlé à la
 * saisie ».
 */
final class RatePlanCurrencyRoundingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Establishment $establishment;
    private RoomCategory $roomCategory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionCatalogSeeder::class);
        $this->establishment = Establishment::factory()->withMember()->create();
        $this->user = $this->establishment->members()->first()->user;
        $this->roomCategory = RoomCategory::factory()->create(['establishment_id' => $this->establishment->id]);

        Currency::factory()->xaf()->create(['establishment_id' => $this->establishment->id]);

        $plan = Plan::create([
            'code' => 'test-plan-' . \Illuminate\Support\Str::random(12),
            'name' => 'Plan de test',
            'status' => Plan::STATUS_ACTIVE,
            'billing_period' => Plan::PERIOD_MONTHLY,
            'price' => 65_000,
            'currency' => 'XAF',
            'included_notifications_per_period' => 0,
            'included_storage_bytes' => 0,
            'included_users' => 10,
            'included_establishments' => 10,
            'overage_policy' => Plan::OVERAGE_BLOCK,
            'overage_unit_price' => 0,
            'features' => [],
            'trial_days' => 0,
        ]);
        Subscription::withoutGroupScope()->create([
            'plan_id' => $plan->id,
            'group_id' => $this->establishment->group_id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonth(),
        ]);
    }

    private function payload(int $baseRate): array
    {
        return [
            'code' => 'BAR',
            'name' => 'Best Available Rate',
            'type' => 'BAR',
            'base_rate' => $baseRate,
            'currency' => 'XAF',
            'valid_from' => now()->toDateString(),
            'room_category_ids' => [$this->roomCategory->id],
        ];
    }

    #[Test]
    public function rejects_a_xaf_rate_not_a_multiple_of_25(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/rate-plans', $this->payload(12313));

        $response->assertStatus(422)->assertJsonPath('errors.0.field', 'base_rate');
    }

    #[Test]
    public function accepts_a_xaf_rate_that_is_a_multiple_of_25(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/establishment/rate-plans', $this->payload(12325));

        $response->assertStatus(201);
    }
}
