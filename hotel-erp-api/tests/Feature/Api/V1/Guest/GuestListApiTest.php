<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Guest;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Guest\Models\Guest;
use App\Domain\Identity\Models\User;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 27, lot lourd — M24-É20 : `GET establishment/guests`
 * n'existait pas. La fiche client détail (`guests/{id}`) était
 * orpheline (aucune liste ne menait vers elle).
 */
final class GuestListApiTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;
    private Establishment $establishmentA;
    private Establishment $establishmentB;

    protected function setUp(): void
    {
        parent::setUp();

        // Cf. GuestPreferenceIsolationTest — le scope `BelongsToTenant`
        // est désactivé par défaut dans `Tests\TestCase::setUp()`,
        // il faut le réactiver pour prouver l'isolation réelle.
        $this->app->instance('tenancy.disabled', false);

        $this->establishmentA = Establishment::factory()->withMember()->create();
        $this->userA = $this->establishmentA->members()->first()->user;
        $this->establishmentB = Establishment::factory()->create();

        foreach ([$this->establishmentA, $this->establishmentB] as $establishment) {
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
                'group_id' => $establishment->group_id,
                'status' => Subscription::STATUS_ACTIVE,
                'current_period_starts_at' => now(),
                'current_period_ends_at' => now()->addMonth(),
            ]);
        }
    }

    #[Test]
    public function it_lists_only_guests_of_the_current_establishment(): void
    {
        Guest::factory()->forEstablishment($this->establishmentA)->create(['last_name' => 'Amina']);
        Guest::factory()->forEstablishment($this->establishmentA)->create(['last_name' => 'Bello']);
        Guest::factory()->forEstablishment($this->establishmentB)->create(['last_name' => 'Foreign']);

        $response = $this->actingAs($this->userA)
            ->getJson('/api/v1/establishment/guests')
            ->assertOk();

        $names = collect($response->json('data'))->pluck('last_name')->all();
        $this->assertContains('Amina', $names);
        $this->assertContains('Bello', $names);
        $this->assertNotContains('Foreign', $names);
    }

    #[Test]
    public function it_paginates(): void
    {
        Guest::factory()->count(3)->forEstablishment($this->establishmentA)->create();

        $response = $this->actingAs($this->userA)
            ->getJson('/api/v1/establishment/guests?per_page=2')
            ->assertOk();

        $this->assertCount(2, $response->json('data'));
    }

    #[Test]
    public function it_filters_by_search_term(): void
    {
        Guest::factory()->forEstablishment($this->establishmentA)->create(['first_name' => 'Aïcha', 'last_name' => 'Njoya']);
        Guest::factory()->forEstablishment($this->establishmentA)->create(['first_name' => 'Paul', 'last_name' => 'Biya']);

        $response = $this->actingAs($this->userA)
            ->getJson('/api/v1/establishment/guests?search=Njoya')
            ->assertOk();

        $names = collect($response->json('data'))->pluck('last_name')->all();
        $this->assertSame(['Njoya'], $names);
    }

    #[Test]
    public function it_filters_by_blacklist_status(): void
    {
        $blacklisted = Guest::factory()->forEstablishment($this->establishmentA)->create(['last_name' => 'Signale']);
        $blacklisted->blacklists()->create([
            'establishment_id' => $this->establishmentA->id,
            'reason' => 'Dégradations répétées',
            'created_by' => $this->userA->id,
        ]);
        Guest::factory()->forEstablishment($this->establishmentA)->create(['last_name' => 'Ordinaire']);

        $response = $this->actingAs($this->userA)
            ->getJson('/api/v1/establishment/guests?blacklisted=1')
            ->assertOk();

        $names = collect($response->json('data'))->pluck('last_name')->all();
        $this->assertSame(['Signale'], $names);
    }
}
