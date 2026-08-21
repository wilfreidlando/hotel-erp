<?php

declare(strict_types=1);

namespace Tests\Feature\MultiTenant;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Chantier 16 — Outillage M1 — bug runtime `add-hotel` + GR-É12
 * (21 août 2026).
 *
 * L'endpoint `POST /group/establishments/add-hotel` n'était branché à
 * aucune route avant le 17 août 2026 — l'UI appelait un chemin mort.
 * Référence ADR-0043 §3.2.
 *
 * Réécrit le 21 août 2026 en câblant GR-É12 :
 *   1. Le test d'origine (`actingAs('group_admin')`) passait une
 *      chaîne à `Pest\Laravel\actingAs()`, qui attend un
 *      `Authenticatable` — `TypeError` systématique, jamais exécuté
 *      pour de vrai contre une base de données.
 *   2. En construisant un scénario réel, l'action lisait `group_id`
 *      depuis le corps de la requête plutôt que depuis le contexte
 *      posé par `EnsureGroupContext` — un utilisateur habilité sur
 *      SON groupe pouvait viser n'importe quel autre groupe (I-GR
 *      — cloisonnement). Corrigé dans
 *      `EstablishmentController::addHotel` (source désormais
 *      `current_group_id`, jamais le payload).
 */
final class EstablishmentAddHotelRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionCatalogSeeder::class);
    }

    private function subscribeGroup(Group $group, int $includedEstablishments = 5): void
    {
        $plan = Plan::create([
            // ULID : les premiers caractères sont un horodatage, donc
            // partagés par des groupes créés dans la même seconde —
            // `uniqid()` garantit un code de plan distinct par appel.
            'code' => 'test-plan-' . uniqid(),
            'name' => 'Plan de test',
            'status' => Plan::STATUS_ACTIVE,
            'billing_period' => Plan::PERIOD_MONTHLY,
            'price' => 65_000,
            'currency' => 'XAF',
            'included_notifications_per_period' => 0,
            'included_storage_bytes' => 0,
            'included_users' => 10,
            'included_establishments' => $includedEstablishments,
            'overage_policy' => Plan::OVERAGE_BLOCK,
            'overage_unit_price' => 0,
            'features' => [],
            'trial_days' => 0,
        ]);
        Subscription::withoutGroupScope()->create([
            'plan_id' => $plan->id,
            'group_id' => $group->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonth(),
        ]);
    }

    private function groupAdmin(Group $group): User
    {
        $user = User::factory()->create();

        UserEstablishmentGroup::create([
            'user_id' => $user->id,
            'group_id' => $group->id,
            'role_slug' => GroupRole::GROUP_ADMIN->value,
            'active' => true,
            'joined_at' => now(),
        ]);

        $role = Role::query()
            ->where('slug', GroupRole::GROUP_ADMIN->value)
            ->where('scope', RoleScope::GROUP->value)
            ->firstOrFail();
        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'group_id' => $group->id,
            'granted_at' => now(),
        ]);

        return $user;
    }

    public function test_routes_post_add_hotel_to_establishment_controller(): void
    {
        $group = Group::factory()->create();
        $this->subscribeGroup($group);
        $user = $this->groupAdmin($group);

        Sanctum::actingAs($user, [], 'sanctum');

        $response = $this->postJson('/api/v1/group/establishments/add-hotel', [
            'name' => 'Hôtel test',
            'country_code' => 'CM',
            'currency' => 'XAF',
            'timezone' => 'Africa/Douala',
            'star_rating' => 4,
        ]);

        // On ne veut **jamais** un 404 « méthode non trouvée » (bug
        // d'origine) ni un 405.
        expect($response->status())->not->toBe(404);
        expect($response->status())->not->toBe(405);
        $response->assertCreated();
        $response->assertJsonPath('data.establishment.group_id', $group->id);
    }

    public function test_le_groupe_cible_est_celui_du_contexte_jamais_celui_du_payload(): void
    {
        // GR-É12 (21 août 2026) — un responsable de groupe habilité
        // sur SON groupe ne doit jamais pouvoir créer un
        // établissement dans un AUTRE groupe en manipulant le corps
        // de la requête. Avant correction, `group_id` venait du
        // payload client et était utilisé tel quel.
        $ownGroup = Group::factory()->create();
        $otherGroup = Group::factory()->create();
        $this->subscribeGroup($ownGroup);
        $this->subscribeGroup($otherGroup);

        $user = $this->groupAdmin($ownGroup);
        Sanctum::actingAs($user, [], 'sanctum');

        $response = $this->postJson('/api/v1/group/establishments/add-hotel', [
            // Tentative de détournement : viser le groupe d'un tiers.
            'group_id' => $otherGroup->id,
            'name' => 'Hôtel détourné',
            'country_code' => 'CM',
            'currency' => 'XAF',
        ]);

        $response->assertCreated();
        // L'établissement atterrit dans le groupe du CONTEXTE
        // (celui de l'utilisateur authentifié), jamais dans celui
        // fourni par le client.
        $response->assertJsonPath('data.establishment.group_id', $ownGroup->id);

        $this->assertDatabaseHas('establishments', [
            'name' => 'Hôtel détourné',
            'group_id' => $ownGroup->id,
        ]);
        $this->assertDatabaseMissing('establishments', [
            'name' => 'Hôtel détourné',
            'group_id' => $otherGroup->id,
        ]);
    }
}
