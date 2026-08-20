<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) — Vague 1 :
 * tests d'autorisation sur les routes M2 (chambres).
 *
 * Avant cette étape, **toute route exploitation M2 était ouverte
 * à tout utilisateur authentifié du tenant**, modulo
 * `ScopeToCurrentEstablishment`. La matrice RBAC catalogue
 * (RoleAndPermissionCatalogSeeder) posait les permissions, mais
 * elles n'étaient pas appliquées : un réceptionniste avait les
 * mêmes droits qu'un directeur, en dehors de la page Identité.
 *
 * Cette suite de tests verrouille la fondation : chaque route M2
 * majeure refuse un rôle qui ne porte pas la permission catalogue.
 * L'objectif est de casser toute régression qui réintroduirait un
 * bypass (par exemple un retrait de `require.permission:` dans
 * `routes/api.establishment.php`).
 *
 * Référence : audit RBAC M1/M2 du 17 août 2026, gaps G1 + G2.
 */
final class RoomApiRbacTest extends TestCase
{
    use RefreshDatabase;

    private Establishment $establishment;

    private Room $room;

    private User $housekeeper;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();

        // Catalogue RBAC complet — sans cela, les Role::query()
        // ne trouvent rien (colonnes seedées uniquement par le
        // seeder).
        $this->seed(RoleAndPermissionCatalogSeeder::class);

        $this->establishment = Establishment::factory()->create();

        $this->room = Room::factory()->create([
            'establishment_id' => $this->establishment->id,
            'status' => RoomStatus::VACANT_CLEAN,
        ]);

        // M-EX-01 — `ScopeToCurrentEstablishment` lit le pivot
        // legacy `user_establishment`. On l'insère en plus du pivot
        // RBAC (UserRole) pour que la résolution de tenant
        // fonctionne des deux côtés.
        $housekeeperRole = Role::query()
            ->where('slug', EstablishmentRole::HOUSEKEEPER->value)
            ->where('scope', 'establishment')
            ->firstOrFail();
        $this->housekeeper = User::factory()->create([
            'email' => 'housekeeper@etablissement-a.test',
            'password' => Hash::make('password123456789'),
        ]);
        UserRole::create([
            'user_id' => $this->housekeeper->id,
            'role_id' => $housekeeperRole->id,
            'establishment_id' => $this->establishment->id,
            'granted_at' => now(),
        ]);
        \Illuminate\Support\Facades\DB::table('user_establishment')->insert([
            'user_id' => $this->housekeeper->id,
            'establishment_id' => $this->establishment->id,
            'role' => 'housekeeper',
            'active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $directorRole = Role::query()
            ->where('slug', EstablishmentRole::ADMINISTRATOR->value)
            ->where('scope', 'establishment')
            ->firstOrFail();
        $this->director = User::factory()->create([
            'email' => 'director@etablissement-a.test',
            'password' => Hash::make('password123456789'),
        ]);
        UserRole::create([
            'user_id' => $this->director->id,
            'role_id' => $directorRole->id,
            'establishment_id' => $this->establishment->id,
            'granted_at' => now(),
        ]);
        \Illuminate\Support\Facades\DB::table('user_establishment')->insert([
            'user_id' => $this->director->id,
            'establishment_id' => $this->establishment->id,
            'role' => 'admin',
            'active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function actingAsRoomUser(User $user): self
    {
        Sanctum::actingAs($user, [], 'sanctum');
        return $this->withHeaders(['X-Establishment-Id' => $this->establishment->id]);
    }

    /**
     * V-M2-01 — Une gouvernante (housekeeper) ne peut PAS
     * bloquer une chambre. La permission `establishment.room.block`
     * est portée par `maintenance_lead` (matrice catalogue), pas
     * par housekeeper. C'est la règle qui protège contre un
     * nettoyage malveillant ou accidentel qui rendrait une
     * chambre non vendable.
     */
    #[Test]
    public function housekeeper_cannot_block_a_room(): void
    {
        $this->actingAsRoomUser($this->housekeeper)
            ->postJson("/api/v1/establishment/rooms/{$this->room->id}/block", [
                'reason' => 'MAINTENANCE',
                'blocked_until' => null,
                'notes' => null,
            ])
            ->assertForbidden();

        // Le statut n'a pas bougé — la garde a coupé avant l'Action.
        $this->room->refresh();
        $this->assertSame(RoomStatus::VACANT_CLEAN, $this->room->status);
    }

    /**
     * V-M2-02 — Une gouvernante ne peut PAS attribuer une chambre
     * à une réservation. La permission `establishment.room.assign`
     * est portée par `head_receptionist` / `receptionist` /
     * `night_auditor` / `director`. Une gouvernante doit
     * physiquement changer le statut, pas faire le travail du
     * réceptionniste.
     */
    #[Test]
    public function housekeeper_cannot_assign_a_room(): void
    {
        $this->actingAsRoomUser($this->housekeeper)
            ->postJson("/api/v1/establishment/rooms/{$this->room->id}/assign", [
                'reservation_id' => '00000000-0000-0000-0000-000000000000',
            ])
            ->assertForbidden();
    }

    /**
     * V-M2-03 — Une gouvernante peut changer le statut (ex :
     * marquer `vacant_clean` après ménage). C'est sa mission
     * quotidienne, conformément à la matrice catalogue.
     */
    #[Test]
    public function housekeeper_can_change_status(): void
    {
        $this->actingAsRoomUser($this->housekeeper)
            ->postJson("/api/v1/establishment/rooms/{$this->room->id}/status", [
                'status' => 'occupied_clean',
                'reason' => 'Test cycle housekeeping',
            ])
            ->assertOk();

        $this->room->refresh();
        $this->assertSame(RoomStatus::OCCUPIED_CLEAN, $this->room->status);
    }

    /**
     * V-M2-04 — Un directeur (ADMINISTRATOR) peut bloquer et
     * débloquer une chambre. Test de régression : on vérifie
     * que la matrice catalogue (director → `room.block`) est
     * effective, pas seulement déclarée.
     */
    #[Test]
    public function director_can_block_a_room(): void
    {
        $this->actingAsRoomUser($this->director)
            ->postJson("/api/v1/establishment/rooms/{$this->room->id}/block", [
                'reason' => 'MAINTENANCE',
                'blocked_until' => null,
                'notes' => null,
            ])
            ->assertOk();

        $this->room->refresh();
        $this->assertSame(RoomStatus::BLOCKED, $this->room->status);
    }

    /**
     * V-M2-05 — Une gouvernante ne peut PAS créer de chambre.
     * La permission `establishment.room.update` est cataloguée
     * mais n'est pas dans la matrice housekeeper (cf. seeder).
     * On vérifie en POST `/establishment/rooms` (création).
     */
    #[Test]
    public function housekeeper_cannot_create_a_room(): void
    {
        $this->actingAsRoomUser($this->housekeeper)
            ->postJson('/api/v1/establishment/rooms', [
                'number' => '999',
                'floor' => 1,
                'building' => 'A',
                'wing' => null,
                'area_sqm' => 20.0,
                'max_occupancy' => 2,
                'bed_type' => 'DOUBLE',
            ])
            ->assertForbidden();
    }

    /**
     * V-M2-06 — Lister les chambres est une lecture, autorisée
     * pour la gouvernante (la matrice lui donne `room.list`).
     */
    #[Test]
    public function housekeeper_can_list_rooms(): void
    {
        $this->actingAsRoomUser($this->housekeeper)
            ->getJson('/api/v1/establishment/rooms')
            ->assertOk();
    }
}
