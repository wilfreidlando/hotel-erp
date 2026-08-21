<?php

declare(strict_types=1);

namespace Tests\Feature\Group;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Identity\Models\UserRole;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Audit sécurité portail groupe (21 août 2026) — `GET /group/establishments`
 * et `GET /group/establishments/{id}`.
 *
 * Avant correction :
 *   - `EstablishmentController::index()` ne filtrait par
 *     `current_group_id` que si un `group_id` était explicitement
 *     passé en query string — sans lui, la requête retournait les
 *     établissements de TOUS les groupes de la plateforme (fuite
 *     cross-tenant).
 *   - `EstablishmentPolicy::view()` vérifiait une habilitation
 *     établissement legacy (`UserEstablishment.role`), sans rapport
 *     avec un rôle groupe : un lecteur consolidé légitime (aucune
 *     habilitation d'exploitation, par construction) se voyait
 *     refuser l'accès au détail d'un établissement de SON PROPRE
 *     groupe.
 *
 * Voir docs/01-metier/niveau-groupe/README.md §11 (GR-É16).
 */
final class GroupEstablishmentsSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionCatalogSeeder::class);
    }

    private function memberOf(Group $group, GroupRole $role): User
    {
        $user = User::factory()->create();

        UserEstablishmentGroup::create([
            'user_id' => $user->id,
            'group_id' => $group->id,
            'role_slug' => $role->value,
            'active' => true,
            'joined_at' => now(),
        ]);

        $roleModel = Role::query()
            ->where('slug', $role->value)
            ->where('scope', RoleScope::GROUP->value)
            ->firstOrFail();

        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $roleModel->id,
            'group_id' => $group->id,
            'granted_at' => now(),
        ]);

        return $user;
    }

    public function test_group_a_member_never_receives_group_b_establishments_from_the_list(): void
    {
        $groupA = Group::factory()->create();
        $groupB = Group::factory()->create();
        Establishment::factory()->count(2)->create(['group_id' => $groupA->id]);
        Establishment::factory()->count(3)->create(['group_id' => $groupB->id]);

        $memberA = $this->memberOf($groupA, GroupRole::GROUP_ADMIN);

        Sanctum::actingAs($memberA, [], 'sanctum');

        $response = $this->getJson('/api/v1/group/establishments');

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertCount(2, $ids);
        $groupBIds = Establishment::where('group_id', $groupB->id)->pluck('id')->all();
        foreach ($groupBIds as $id) {
            $this->assertNotContains($id, $ids);
        }
    }

    public function test_supplying_a_foreign_group_id_query_param_does_not_leak_other_groups(): void
    {
        // Avant correction : `?group_id=<groupB>` était appliqué tel
        // quel, sans jamais être confronté au contexte réel de
        // l'utilisateur authentifié.
        $groupA = Group::factory()->create();
        $groupB = Group::factory()->create();
        Establishment::factory()->count(2)->create(['group_id' => $groupA->id]);
        Establishment::factory()->count(3)->create(['group_id' => $groupB->id]);

        $memberA = $this->memberOf($groupA, GroupRole::GROUP_ADMIN);

        Sanctum::actingAs($memberA, [], 'sanctum');

        $response = $this->getJson('/api/v1/group/establishments?group_id=' . $groupB->id);

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertCount(2, $ids);
        $groupBIds = Establishment::where('group_id', $groupB->id)->pluck('id')->all();
        foreach ($groupBIds as $id) {
            $this->assertNotContains($id, $ids);
        }
    }

    public function test_a_consolidated_reader_can_open_the_detail_of_an_establishment_in_their_own_group(): void
    {
        // GR-É16 — un lecteur consolidé légitime (GROUP_AUDITOR),
        // sans la moindre habilitation d'exploitation, doit pouvoir
        // ouvrir le détail d'un établissement de son propre groupe.
        $group = Group::factory()->create();
        $establishment = Establishment::factory()->create(['group_id' => $group->id]);
        $reader = $this->memberOf($group, GroupRole::GROUP_AUDITOR);

        Sanctum::actingAs($reader, [], 'sanctum');

        $response = $this->getJson('/api/v1/group/establishments/' . $establishment->id);

        $response->assertOk();
        $response->assertJsonPath('data.id', $establishment->id);
    }

    public function test_group_a_member_cannot_open_the_detail_of_a_group_b_establishment(): void
    {
        $groupA = Group::factory()->create();
        $groupB = Group::factory()->create();
        $establishmentB = Establishment::factory()->create(['group_id' => $groupB->id]);
        $memberA = $this->memberOf($groupA, GroupRole::GROUP_ADMIN);

        Sanctum::actingAs($memberA, [], 'sanctum');

        $response = $this->getJson('/api/v1/group/establishments/' . $establishmentB->id);

        // 404, jamais 403 : on ne confirme pas l'existence d'un
        // établissement d'un autre groupe.
        $response->assertNotFound();
    }
}
