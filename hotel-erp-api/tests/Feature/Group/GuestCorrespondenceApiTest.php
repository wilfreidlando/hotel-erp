<?php

declare(strict_types=1);

namespace Tests\Feature\Group;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Guest\Actions\ProposeGuestCorrespondenceAction;
use App\Domain\Guest\Models\Guest;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Identity\Models\UserRole;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 7 — Module 24, annuaire de correspondance (D-009, D-035).
 * `GET/POST /api/v1/group/directory*` — même patron d'authentification
 * que `GroupDashboardApiTest`.
 */
final class GuestCorrespondenceApiTest extends TestCase
{
    use RefreshDatabase;

    private Group $group;
    private Establishment $establishmentA;
    private Establishment $establishmentB;
    private User $groupAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionCatalogSeeder::class);
        DB::statement("SET app.bypass_rls = 'true'");

        $this->group = Group::factory()->create();
        $this->establishmentA = Establishment::factory()->create(['group_id' => $this->group->id]);
        $this->establishmentB = Establishment::factory()->create(['group_id' => $this->group->id]);
        $this->groupAdmin = User::factory()->create();

        $groupAdminRole = Role::query()
            ->where('slug', GroupRole::GROUP_ADMIN->value)
            ->where('scope', 'group')
            ->firstOrFail();
        UserRole::create([
            'user_id' => $this->groupAdmin->id,
            'role_id' => $groupAdminRole->id,
            'group_id' => $this->group->id,
            'establishment_id' => null,
            'granted_at' => now(),
        ]);
        UserEstablishmentGroup::create([
            'user_id' => $this->groupAdmin->id,
            'group_id' => $this->group->id,
            'role_slug' => GroupRole::GROUP_ADMIN->value,
            'active' => true,
            'joined_at' => now(),
        ]);
    }

    private function actingAsGroupAdmin(): \Illuminate\Testing\TestResponse|self
    {
        return $this->actingAs($this->groupAdmin, 'sanctum')
            ->withHeaders(['X-Group-Id' => $this->group->id]);
    }

    #[Test]
    public function lists_proposed_clusters_with_member_guest_names_across_establishments(): void
    {
        $guestA = Guest::factory()->forEstablishment($this->establishmentA)->create([
            'email' => 'shared@example.com',
            'first_name' => 'Amara',
        ]);
        $guestB = Guest::factory()->forEstablishment($this->establishmentB)->create([
            'email' => 'shared@example.com',
            'first_name' => 'Amara',
        ]);
        app(ProposeGuestCorrespondenceAction::class)->execute($guestB);

        $response = $this->actingAsGroupAdmin()->getJson('/api/v1/group/directory');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('PROPOSED', $data[0]['status']);
        $names = collect($data[0]['members'])->pluck('guest_name')->all();
        $this->assertContains('Amara ' . $guestA->last_name, $names);
    }

    #[Test]
    public function validates_a_proposed_cluster(): void
    {
        $guestA = Guest::factory()->forEstablishment($this->establishmentA)->create(['email' => 'v@example.com']);
        $guestB = Guest::factory()->forEstablishment($this->establishmentB)->create(['email' => 'v@example.com']);
        $cluster = app(ProposeGuestCorrespondenceAction::class)->execute($guestB);

        $response = $this->actingAsGroupAdmin()
            ->postJson("/api/v1/group/directory/{$cluster->id}/validate");

        $response->assertOk()->assertJsonPath('data.status', 'CONFIRMED');
    }

    #[Test]
    public function outsider_without_group_habilitation_is_refused(): void
    {
        $outsider = User::factory()->create();

        $response = $this->actingAs($outsider, 'sanctum')->getJson('/api/v1/group/directory');

        $response->assertForbidden();
    }
}
