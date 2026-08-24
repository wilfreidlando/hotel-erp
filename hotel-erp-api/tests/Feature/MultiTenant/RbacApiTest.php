<?php

declare(strict_types=1);

/**
 * Vague 0.10 — Tests d'intégration de l'API RBAC établissement.
 *
 * Source : ADR-0032 §2.4, D-021 §3.
 *
 * Couvre :
 *   V50 — GET /establishment/permissions retourne la matrice
 *   V51 — POST /establishment/roles crée un rôle custom
 *   V52 — DELETE /establishment/roles/{id} supprime un custom (refuse catalogue)
 *   V53 — PATCH retire des permissions (D-021 §3)
 *   V54 — POST /users/{id}/permission-overrides retire une permission
 *   V55 — DELETE .../permission-overrides/{id} révoque l'override
 *   V56 — G3 : pas d'auto-attribution (HTTP 422)
 *   V57 — A6 : l'override ne peut que RETIRER une permission du rôle
 *   V58 — L'autorisation par permission est respectée (403 sans perm)
 */

use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Models\UserRolePermissionOverride;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);
uses()->beforeEach(function () {
    // Initialise le catalogue RBAC pour chaque test.
    $this->seed(RoleAndPermissionCatalogSeeder::class);
});

beforeEach(function (): void {
    // Crée un établissement avec un admin (director) pour les tests.
    $this->group = \App\Domain\Establishment\Models\Group::factory()->create();
    $this->establishment = \App\Domain\Establishment\Models\Establishment::factory()
        ->for($this->group)
        ->create();

    $this->directorRole = Role::query()
        ->where('slug', EstablishmentRole::ADMINISTRATOR->value)
        ->where('scope', 'establishment')
        ->firstOrFail();

    $this->adminUser = User::factory()->create([
        'email' => 'admin@etablissement-a.test',
        'password' => Hash::make('password123456789'),
    ]);

    // Pivot formel (RBAC ADR-0032)
    UserRole::create([
        'user_id' => $this->adminUser->id,
        'role_id' => $this->directorRole->id,
        'establishment_id' => $this->establishment->id,
        'granted_at' => now(),
    ]);

    // Pivot legacy (ScopeToCurrentEstablishment lit ce pivot)
    \Illuminate\Support\Facades\DB::table('user_establishment')->insert([
        'user_id' => $this->adminUser->id,
        'establishment_id' => $this->establishment->id,
        'role' => 'admin',
        'active' => true,
        'joined_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
});

/**
 * V50 — La matrice des permissions est listable.
 */
it('V50 — GET /establishment/permissions retourne la matrice des permissions', function (): void {
    Sanctum::actingAs($this->adminUser, [], 'sanctum');

    $response = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->getJson('/api/v1/establishment/permissions');

    $response->assertOk();
    $data = $response->json('data');
    expect($data['total'])->toBeGreaterThan(50); // au moins 50 permissions
    expect($data['grouped'])->toBeArray();
    expect($data['grouped'])->not->toBeEmpty();
});

/**
 * V51 — Création d'un rôle custom via POST.
 */
it('V51 — POST /establishment/roles crée un rôle custom', function (): void {
    Sanctum::actingAs($this->adminUser, [], 'sanctum');

    // Chantier 26 : `remove_permissions` porte des IDs de permission
    // (UUID), pas des slugs — corrige un test qui encodait par erreur
    // le bug (`whereIn('slug', ...)` sur des UUID ne matchait jamais
    // rien côté vrai front, mais matchait ici par coïncidence car ce
    // test envoyait des slugs).
    $cancelId = Permission::where('slug', PermissionEnum::ESTABLISHMENT_RESERVATION_CANCEL->value)->value('id');
    $paymentId = Permission::where('slug', PermissionEnum::ESTABLISHMENT_PAYMENT_RECORD->value)->value('id');

    $response = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->postJson('/api/v1/establishment/roles', [
            'name' => 'Réceptionniste soir',
            'description' => 'Rôle custom pour le shift du soir',
            'base_on_slug' => 'receptionist',
            'remove_permissions' => [$cancelId, $paymentId],
        ]);

    $response->assertCreated();
    $role = Role::query()->find($response->json('data.id'));
    expect($role)->not->toBeNull();
    expect($role->is_custom)->toBeTrue();
    expect($role->owner_establishment_id)->toBe($this->establishment->id);
    // Vérifie que le retrait a été appliqué.
    $hasCancelled = $role->permissions()
        ->where('slug', PermissionEnum::ESTABLISHMENT_RESERVATION_CANCEL->value)
        ->exists();
    expect($hasCancelled)->toBeFalse('La permission cancel doit être retirée.');
});

/**
 * V52 — DELETE refuse un rôle catalogue.
 */
it('V52 — DELETE /establishment/roles/{id} refuse un rôle catalogue', function (): void {
    Sanctum::actingAs($this->adminUser, [], 'sanctum');

    $catalogueRole = Role::query()
        ->where('slug', EstablishmentRole::RECEPTIONIST->value)
        ->where('is_custom', false)
        ->firstOrFail();

    $response = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->deleteJson("/api/v1/establishment/roles/{$catalogueRole->id}");

    $response->assertStatus(422);
    // L'action DeleteCustomRoleAction throw ValidationException
    // qui est rendu en {"errors":[{"field":"id","message":"..."}]}.
    $response->assertJsonPath('errors.0.field', 'id');

    // Le rôle existe toujours.
    expect(Role::query()->find($catalogueRole->id))->not->toBeNull();
});

/**
 * V53 — PATCH retire des permissions (D-021 §3).
 */
it('V53 — PATCH /roles/{id}/permissions retire des permissions du rôle', function (): void {
    Sanctum::actingAs($this->adminUser, [], 'sanctum');

    // Chantier 26 : `remove` porte des IDs de permission (UUID), pas
    // des slugs — voir V51 ci-dessus pour le contexte du correctif.
    // Le rôle director étant un rôle CATALOGUE (is_custom=false),
    // `UpdateRolePermissionsAction::findRole()` ne le trouve jamais
    // (D-046 : un rôle catalogue ne se modifie pas directement) — ce
    // test doit donc cibler un rôle personnalisé, pas `directorRole`.
    $paymentId = Permission::where('slug', PermissionEnum::ESTABLISHMENT_PAYMENT_RECORD->value)->value('id');
    $cancelId = Permission::where('slug', PermissionEnum::ESTABLISHMENT_RESERVATION_CANCEL->value)->value('id');

    // Rôle personnalisé créé avec les deux permissions explicitement
    // (déterministe — n'assume rien sur le contenu hérité d'un
    // `base_on_slug`), pour ensuite prouver leur retrait.
    $created = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->postJson('/api/v1/establishment/roles', [
            'name' => 'V53 test role',
            'add_permissions' => [$paymentId, $cancelId],
        ])->json('data');
    $customRole = Role::findOrFail($created['id']);

    $response = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->patchJson("/api/v1/establishment/roles/{$customRole->id}/permissions", [
            'remove' => [$paymentId, $cancelId],
        ]);

    $response->assertOk();

    // Vérifie que ces deux permissions sont retirées du director.
    $customRole->refresh();
    $hasPay = $customRole->permissions()
        ->where('slug', PermissionEnum::ESTABLISHMENT_PAYMENT_RECORD->value)->exists();
    $hasCancel = $customRole->permissions()
        ->where('slug', PermissionEnum::ESTABLISHMENT_RESERVATION_CANCEL->value)->exists();

    expect($hasPay)->toBeFalse();
    expect($hasCancel)->toBeFalse();
});

it('V53b — le rôle admin de l établissement (protégé) ne peut ni être modifié ni supprimé (ADR-0059/D-076)', function (): void {
    Sanctum::actingAs($this->adminUser, [], 'sanctum');

    // $this->directorRole est EstablishmentRole::ADMINISTRATOR — rôle
    // protégé du portail établissement (ADR-0059 §3.2).
    $response = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->patchJson("/api/v1/establishment/roles/{$this->directorRole->id}/permissions", [
            'add' => [Permission::where('slug', PermissionEnum::ESTABLISHMENT_PAYMENT_RECORD->value)->value('id')],
        ]);

    $response->assertStatus(422);
    expect(Role::query()->where('forked_from_role_id', $this->directorRole->id)->exists())->toBeFalse();
});

it('V53c — un rôle catalogue établissement non protégé se personnalise par copie transparente (fork, ADR-0059/D-076)', function (): void {
    Sanctum::actingAs($this->adminUser, [], 'sanctum');

    $catalogRole = Role::query()
        ->where('slug', EstablishmentRole::RECEPTIONIST->value)
        ->where('scope', 'establishment')
        ->where('is_custom', false)
        ->firstOrFail();
    $catalogPermissionCountBefore = $catalogRole->permissions()->count();

    // Un porteur actuel du rôle catalogue — doit basculer vers le fork.
    $holder = User::factory()->create();
    UserRole::create([
        'user_id' => $holder->id,
        'role_id' => $catalogRole->id,
        'establishment_id' => $this->establishment->id,
        'granted_at' => now(),
    ]);

    $addId = Permission::where('slug', PermissionEnum::ESTABLISHMENT_PAYMENT_RECORD->value)->value('id');

    $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->patchJson("/api/v1/establishment/roles/{$catalogRole->id}/permissions", [
            'add' => [$addId],
        ])->assertOk();

    $fork = Role::query()
        ->where('forked_from_role_id', $catalogRole->id)
        ->where('owner_establishment_id', $this->establishment->id)
        ->first();
    expect($fork)->not->toBeNull();
    expect($fork->is_custom)->toBeTrue();
    expect($fork->permissions()->where('slug', PermissionEnum::ESTABLISHMENT_PAYMENT_RECORD->value)->exists())->toBeTrue();

    // Le catalogue lui-même n'a pas bougé (isolation, ADR-0059 §4.1).
    expect($catalogRole->fresh()->permissions()->count())->toBe($catalogPermissionCountBefore);

    // Le porteur existant a basculé vers le fork.
    expect(UserRole::where('user_id', $holder->id)->whereNull('revoked_at')->value('role_id'))
        ->toBe($fork->id);

    // La liste des rôles de l'établissement n'affiche plus le
    // catalogue en double du fork (ADR-0059 §3.4).
    $listResponse = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->getJson('/api/v1/establishment/roles');
    $listedIds = array_column($listResponse->json('data'), 'id');
    expect($listedIds)->toContain($fork->id);
    expect($listedIds)->not->toContain($catalogRole->id);
});

/**
 * V54 — Création d'un override par utilisateur.
 */
it('V54 — POST retire une permission à un utilisateur (override)', function (): void {
    Sanctum::actingAs($this->adminUser, [], 'sanctum');

    $targetUser = User::factory()->create(['email' => 'target@test.test']);
    // Le target user a le rôle receptionist (qui inclut RESERVATION_CONFIRM).
    $receptionistRole = Role::query()
        ->where('slug', EstablishmentRole::RECEPTIONIST->value)
        ->where('scope', 'establishment')
        ->firstOrFail();
    $userRole = UserRole::create([
        'user_id' => $targetUser->id,
        'role_id' => $receptionistRole->id,
        'establishment_id' => $this->establishment->id,
        'granted_at' => now(),
    ]);

    $response = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->postJson("/api/v1/establishment/users/{$targetUser->id}/permission-overrides", [
            'user_role_id' => $userRole->id,
            'permission_slug' => PermissionEnum::ESTABLISHMENT_RESERVATION_CONFIRM->value,
            'reason' => 'Audit log trop volumineux',
        ]);

    $response->assertCreated();
    expect(UserRolePermissionOverride::query()->count())->toBe(1);
});

/**
 * V55 — DELETE révoque un override.
 */
it('V55 — DELETE révoque un override (soft-revoke)', function (): void {
    Sanctum::actingAs($this->adminUser, [], 'sanctum');

    $targetUser = User::factory()->create();
    $receptionistRole = Role::query()
        ->where('slug', EstablishmentRole::RECEPTIONIST->value)
        ->where('scope', 'establishment')
        ->firstOrFail();
    $userRole = UserRole::create([
        'user_id' => $targetUser->id,
        'role_id' => $receptionistRole->id,
        'establishment_id' => $this->establishment->id,
        'granted_at' => now(),
    ]);
    $override = UserRolePermissionOverride::create([
        'user_id' => $targetUser->id,
        'user_role_id' => $userRole->id,
        'permission_id' => Permission::query()->where('slug', PermissionEnum::ESTABLISHMENT_RESERVATION_CONFIRM->value)->first()->id,
        'granted_by' => $this->adminUser->id,
        'granted_at' => now(),
    ]);

    $response = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->deleteJson("/api/v1/establishment/users/{$targetUser->id}/permission-overrides/{$override->id}");

    $response->assertOk();
    $override->refresh();
    expect($override->revoked_at)->not->toBeNull();
});

/**
 * V56 — G3 : pas d'auto-attribution (HTTP 422).
 */
it('V56 — l auto-override par soi-même est interdit (G3)', function (): void {
    Sanctum::actingAs($this->adminUser, [], 'sanctum');

    $userRole = UserRole::query()
        ->where('user_id', $this->adminUser->id)
        ->where('establishment_id', $this->establishment->id)
        ->firstOrFail();

    $response = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->postJson("/api/v1/establishment/users/{$this->adminUser->id}/permission-overrides", [
            'user_role_id' => $userRole->id,
            'permission_slug' => PermissionEnum::ESTABLISHMENT_USER_INVITE->value,
            'reason' => 'Test G3',
        ]);

    $response->assertStatus(422);
    $response->assertJsonPath('errors.0', fn ($e) => str_contains($e['message'] ?? '', 'G3'));
});

/**
 * V57 — A6 : l'override ne peut que RETIRER une permission du rôle.
 */
it('V57 — l override ne peut pas ajouter une permission hors du rôle (A6)', function (): void {
    Sanctum::actingAs($this->adminUser, [], 'sanctum');

    $targetUser = User::factory()->create();
    // ROLE_DELETE : n'est PAS dans le rôle receptionist (Permission du test A6).
    // On vérifie que tenter de "retirer" une permission absente du rôle
    // est refusé : A6 interdit d'ajouter une permission au-delà du rôle.
    $receptionistRole = Role::query()
        ->where('slug', EstablishmentRole::RECEPTIONIST->value)
        ->where('scope', 'establishment')
        ->firstOrFail();
    $userRole = UserRole::create([
        'user_id' => $targetUser->id,
        'role_id' => $receptionistRole->id,
        'establishment_id' => $this->establishment->id,
        'granted_at' => now(),
    ]);

    // ROLE_DELETE n'est PAS dans receptionist (cf. seeder).
    $response = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->postJson("/api/v1/establishment/users/{$targetUser->id}/permission-overrides", [
            'user_role_id' => $userRole->id,
            'permission_slug' => PermissionEnum::ESTABLISHMENT_ROLE_DELETE->value,
            'reason' => 'Test A6',
        ]);

    $response->assertStatus(422);
    $response->assertJsonPath('errors.0', fn ($e) => str_contains($e['message'] ?? '', 'A6'));
});

/**
 * V58 — L'autorisation fine : sans la permission, 403.
 */
it('V58 — POST /roles sans establishment.role.create est refusé (403)', function (): void {
    // Crée un utilisateur SANS la permission role.create.
    $limitedUser = User::factory()->create();
    $receptionistRole = Role::query()
        ->where('slug', EstablishmentRole::RECEPTIONIST->value)
        ->firstOrFail();
    UserRole::create([
        'user_id' => $limitedUser->id,
        'role_id' => $receptionistRole->id,
        'establishment_id' => $this->establishment->id,
        'granted_at' => now(),
    ]);
    // Pivot legacy requis par ScopeToCurrentEstablishment.
    \Illuminate\Support\Facades\DB::table('user_establishment')->insert([
        'user_id' => $limitedUser->id,
        'establishment_id' => $this->establishment->id,
        'role' => 'receptionist',
        'active' => true,
        'joined_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Sanctum::actingAs($limitedUser, [], 'sanctum');

    $response = $this->withHeaders(['X-Establishment-Id' => $this->establishment->id])
        ->postJson('/api/v1/establishment/roles', [
            'name' => 'Tentative non autorisée',
        ]);

    $response->assertStatus(403);
});
