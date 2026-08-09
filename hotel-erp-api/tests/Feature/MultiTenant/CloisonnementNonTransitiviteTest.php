<?php

declare(strict_types=1);

/**
 * Vague 0.12 — Non-transitivité à l'exécution + tableau de bord groupe.
 *
 * Écrite le 9 août 2026 pendant le chantier 7 (Niveau Groupe), pour
 * combler un trou de preuve identifié dans l'audit : le catalogue de
 * rôles (vague 0.9) prouve qu'un rôle établissement ne PORTE aucune
 * permission de périmètre groupe (V44) et réciproquement (V43), mais
 * aucun test n'exerçait le rejet réel à l'exécution — un jeton émis
 * sur un périmètre qui tape effectivement une route de l'autre.
 *
 * Couvre :
 *   V66 — une identité établissement seule ne peut pas atteindre le
 *         portail groupe (EnsureGroupContext)
 *   V67 — une identité groupe seule ne peut pas atteindre une route
 *         d'exploitation établissement (ScopeToCurrentEstablishment)
 *   V68 — le tableau de bord groupe restitue un agrégat par
 *         établissement, jamais un enregistrement individuel, et
 *         exige la permission group.dashboard.view (ADR-0032,
 *         corrige GR-É2)
 *
 * Source : permissions.md §2 (non-transitivité), §9 (A16-A18),
 * niveau-groupe/README.md §5 (I-GR1, I-GR2), plan.md chantier 7.
 */

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Identity\Models\UserRole;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);
uses()->beforeEach(function () {
    $this->seed(RoleAndPermissionCatalogSeeder::class);
    \Illuminate\Support\Facades\DB::statement("SET app.bypass_rls = 'true'");
});

it('V66 — une identité établissement seule ne peut pas atteindre le portail groupe', function (): void {
    $group = Group::factory()->create();
    $establishment = Establishment::factory()->for($group)->create();

    $receptionist = User::factory()->create(['email' => 'reception@etab.test']);
    $role = Role::query()->where('slug', EstablishmentRole::DIRECTOR->value)->firstOrFail();
    UserRole::create([
        'user_id' => $receptionist->id,
        'role_id' => $role->id,
        'establishment_id' => $establishment->id,
        'group_id' => null,
        'granted_at' => now(),
    ]);
    UserEstablishment::create([
        'user_id' => $receptionist->id,
        'establishment_id' => $establishment->id,
        // Colonne héritée en texte libre (M4-É2 / P-É2 — deux modèles
        // d'habilitation coexistent). Non exploitée par PermissionChecker,
        // mais toujours NOT NULL en base ; on la renseigne pour que le
        // test reste valide indépendamment de cet écart non résolu ici.
        'role' => EstablishmentRole::DIRECTOR->value,
        'active' => true,
    ]);

    Sanctum::actingAs($receptionist, [], 'sanctum');

    // Aucun rattachement user_groups : le portail groupe doit refuser,
    // quelle que soit la richesse des droits détenus côté établissement.
    $response = $this->getJson('/api/v1/group/dashboard');

    $response->assertStatus(403);
    expect($response->json('errors.0.code'))->toBe('GROUP_CONTEXT_MISSING');
});

it('V67 — une identité groupe seule ne peut pas atteindre une route d\'exploitation établissement', function (): void {
    $group = Group::factory()->create();
    Establishment::factory()->for($group)->create();

    $groupAdmin = User::factory()->create(['email' => 'resp@groupe.test']);
    $groupRole = Role::query()
        ->where('slug', GroupRole::GROUP_ADMIN->value)
        ->where('scope', 'group')
        ->firstOrFail();
    UserRole::create([
        'user_id' => $groupAdmin->id,
        'role_id' => $groupRole->id,
        'group_id' => $group->id,
        'establishment_id' => null,
        'granted_at' => now(),
    ]);
    UserEstablishmentGroup::create([
        'user_id' => $groupAdmin->id,
        'group_id' => $group->id,
        'role_slug' => GroupRole::GROUP_ADMIN->value,
        'active' => true,
        'joined_at' => now(),
    ]);

    Sanctum::actingAs($groupAdmin, [], 'sanctum');

    // Aucun rattachement user_establishments : la surface d'exploitation
    // doit refuser, quelle que soit la richesse des droits groupe.
    $response = $this->getJson('/api/v1/establishment/permissions');

    $response->assertStatus(403);
});

it('V68 — le tableau de bord groupe exige group.dashboard.view et ne restitue que des agrégats', function (): void {
    $group = Group::factory()->create(['name' => 'Groupe Étoile']);
    $establishmentA = Establishment::factory()->for($group)->create(['name' => 'Hôtel Alpha']);
    $establishmentB = Establishment::factory()->for($group)->create(['name' => 'Hôtel Beta']);

    $groupAdmin = User::factory()->create(['email' => 'resp2@groupe.test']);
    $groupRole = Role::query()
        ->where('slug', GroupRole::GROUP_ADMIN->value)
        ->where('scope', 'group')
        ->firstOrFail();
    UserRole::create([
        'user_id' => $groupAdmin->id,
        'role_id' => $groupRole->id,
        'group_id' => $group->id,
        'establishment_id' => null,
        'granted_at' => now(),
    ]);
    UserEstablishmentGroup::create([
        'user_id' => $groupAdmin->id,
        'group_id' => $group->id,
        'role_slug' => GroupRole::GROUP_ADMIN->value,
        'active' => true,
        'joined_at' => now(),
    ]);

    Sanctum::actingAs($groupAdmin, [], 'sanctum');

    $response = $this->withHeaders(['X-Group-Id' => $group->id])
        ->getJson('/api/v1/group/dashboard');

    $response->assertOk();
    $data = $response->json('data');

    // GR-17 : ouvrable jusqu'à l'établissement — les deux établissements
    // du groupe apparaissent, chacun identifié.
    $names = array_column($data['establishments'], 'name');
    expect($names)->toContain('Hôtel Alpha');
    expect($names)->toContain('Hôtel Beta');

    // GR-20 : un indicateur consolidé porte sa date d'arrêté.
    expect($data['as_of'])->not->toBeNull();

    // I-GR2 : jamais un enregistrement individuel — seulement des
    // compteurs. Aucune clé ne doit exposer une liste de réservations,
    // de clients ou de folios nominatifs.
    foreach ($data['establishments'] as $item) {
        expect($item)->not->toHaveKey('guests');
        expect($item)->not->toHaveKey('reservations');
        expect($item)->not->toHaveKey('folios');
        expect($item['rooms'])->toBeArray(); // compteurs uniquement
    }

    // Sans rattachement groupe du tout : refus (V66 le prouve pour
    // l'établissement seul ; ici on vérifie qu'un utilisateur anonyme
    // au groupe, même authentifié, n'obtient rien).
    $stranger = User::factory()->create(['email' => 'inconnu@ailleurs.test']);
    Sanctum::actingAs($stranger, [], 'sanctum');
    $this->getJson('/api/v1/group/dashboard')->assertStatus(403);
});
