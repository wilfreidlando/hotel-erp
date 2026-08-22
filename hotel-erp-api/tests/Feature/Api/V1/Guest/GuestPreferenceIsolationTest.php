<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Guest;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestPreference;
use App\Domain\Identity\Models\User;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 24 — M24-É10 : la fiche préférences d'un client
 * (`.../guests/{id}/preferences`) doit être strictement cloisonnée
 * par établissement, comme `guests` lui-même (M24-É1, chantier 1).
 *
 * Avant ce chantier : `GuestPreference` n'avait pas `BelongsToTenant`
 * et le contrôleur ne vérifiait jamais que `guest_id` appartenait à
 * l'établissement courant — un utilisateur de l'établissement A
 * pouvait lire/écrire/supprimer les préférences d'un client de
 * l'établissement B en devinant son identifiant.
 */
final class GuestPreferenceIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;
    private Establishment $establishmentA;
    private Establishment $establishmentB;
    private Guest $guestB;

    protected function setUp(): void
    {
        parent::setUp();

        // `Tests\TestCase::setUp()` binds `tenancy.disabled = true` so
        // ordinary factory-driven tests don't need a TenancyContext —
        // which would make `BelongsToTenant`'s global scope a no-op
        // and defeat the very isolation this test exists to prove.
        // Re-enabled here to match how the scope actually runs outside
        // tests (never disabled).
        $this->app->instance('tenancy.disabled', false);

        $this->establishmentA = Establishment::factory()->withMember()->create();
        $this->userA = $this->establishmentA->members()->first()->user;

        $this->establishmentB = Establishment::factory()->create();
        $this->guestB = Guest::factory()->forEstablishment($this->establishmentB)->create();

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
    public function listing_a_foreign_guests_preferences_returns_not_found(): void
    {
        GuestPreference::factory()->forGuest($this->guestB)->create();

        $this->actingAs($this->userA)
            ->getJson("/api/v1/establishment/guests/{$this->guestB->id}/preferences")
            ->assertNotFound();
    }

    #[Test]
    public function deleting_a_foreign_guests_preference_returns_not_found_and_does_not_delete(): void
    {
        $pref = GuestPreference::factory()->forGuest($this->guestB)->create(['key' => 'pillow-type']);

        $this->actingAs($this->userA)
            ->deleteJson("/api/v1/establishment/guests/{$this->guestB->id}/preferences/pillow-type")
            ->assertNotFound();

        $this->assertDatabaseHas('guest_preferences', ['id' => $pref->id]);
    }

    #[Test]
    public function upserting_a_preference_for_a_foreign_guest_returns_not_found(): void
    {
        $this->actingAs($this->userA)
            ->postJson("/api/v1/establishment/guests/{$this->guestB->id}/preferences", [
                'category' => GuestPreference::CATEGORY_PILLOW,
                'key' => 'pillow-type',
                'value' => 'firm',
            ])
            ->assertNotFound();
    }

    #[Test]
    public function upserting_a_preference_ignores_a_spoofed_establishment_id_in_the_body(): void
    {
        $guestA = Guest::factory()->forEstablishment($this->establishmentA)->create();

        $this->actingAs($this->userA)
            ->postJson("/api/v1/establishment/guests/{$guestA->id}/preferences", [
                'category' => GuestPreference::CATEGORY_PILLOW,
                'key' => 'pillow-type',
                'value' => 'firm',
                'establishment_id' => $this->establishmentB->id,
            ])
            ->assertOk();

        $this->assertDatabaseHas('guest_preferences', [
            'guest_id' => $guestA->id,
            'establishment_id' => $this->establishmentA->id,
        ]);
        $this->assertDatabaseMissing('guest_preferences', [
            'guest_id' => $guestA->id,
            'establishment_id' => $this->establishmentB->id,
        ]);
    }
}
