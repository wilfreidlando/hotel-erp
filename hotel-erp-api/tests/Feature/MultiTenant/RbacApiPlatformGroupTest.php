<?php

declare(strict_types=1);

/**
 * Vague 0.11 — Tests d'intégration API RBAC groupe + plateforme.
 *
 * Couvre :
 *   V59 — GET /platform/permissions retourne la matrice plateforme
 *   V60 — GET /platform/roles retourne les 5 rôles plateforme
 *   V61 — GET /platform/vendor-roles reflète l'enum
 *   V62 — POST /group/roles crée un rôle custom groupe
 *   V63 — DELETE /group/roles refuse un rôle catalogue
 *   V64 — POST /group/roles sans group.role.create est refusé (403)
 *   V65 — DR-1 — la plateforme ne permet PAS de CRUD sur les rôles
 *                  plateforme (catalogue fermé)
 *
 * Source : ADR-0032 §2.4, D-021.
 */

use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Identity\Models\UserRole;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);
uses()->beforeEach(function () {
    $this->seed(RoleAndPermissionCatalogSeeder::class);
    // Garantir que les seeds/factories peuvent écrire malgré RLS.
    \Illuminate\Support\Facades\DB::statement("SET app.bypass_rls = 'true'");
});

// =====================================================================
// Tests Plateforme
// =====================================================================

it('V59 — GET /platform/permissions retourne la matrice plateforme', function (): void {
    $superAdmin = User::factory()->create([
        'email' => 'super@plateforme.test',
        'is_platform_admin' => true,
    ]);

    Sanctum::actingAs($superAdmin, [], 'sanctum');

    $response = $this->getJson('/api/v1/platform/permissions');
    $response->assertOk();
    $data = $response->json('data');
    expect($data['total'])->toBe(28); // 28 permissions plateforme
    expect($data['grouped'])->toBeArray();
});

it('V60 — GET /platform/roles retourne les 5 rôles plateforme', function (): void {
    $superAdmin = User::factory()->create([
        'email' => 'super@plateforme.test',
        'is_platform_admin' => true,
    ]);

    Sanctum::actingAs($superAdmin, [], 'sanctum');

    $response = $this->getJson('/api/v1/platform/roles');
    $response->assertOk();
    $data = $response->json('data');
    expect(count($data))->toBe(5);
    // Ils correspondent à l'enum VendorRole.
    $slugs = array_column($data, 'slug');
    expect($slugs)->toContain(VendorRole::SUPER_ADMIN->value);
    expect($slugs)->toContain(VendorRole::SUPPORT_PLATFORM->value);
});

it('V61 — GET /platform/vendor-roles reflète l\'enum VendorRole', function (): void {
    $superAdmin = User::factory()->create([
        'email' => 'super@plateforme.test',
        'is_platform_admin' => true,
    ]);

    Sanctum::actingAs($superAdmin, [], 'sanctum');

    $response = $this->getJson('/api/v1/platform/vendor-roles');
    $response->assertOk();
    $data = $response->json('data');
    expect(count($data))->toBe(5);
});

it('V65 — la plateforme n\'expose AUCUN endpoint de CRUD sur les rôles (catalogue fermé)', function (): void {
    // La plateforme expose seulement des GET (lecture/audit).
    // Aucun POST/PATCH/DELETE sur /platform/roles.
    $routes = collect(\Illuminate\Support\Facades\Route::getRoutes())
        ->filter(fn ($r) => str_starts_with($r->uri(), 'api/v1/platform/roles'))
        ->map(fn ($r) => $r->methods())
        ->all();

    foreach ($routes as $methods) {
        $writeMethods = array_intersect($methods, ['POST', 'PUT', 'PATCH', 'DELETE']);
        expect($writeMethods)
            ->toBeEmpty(
                'Aucun write method ne doit apparaître sur /platform/roles. '
                . 'Trouvé : ' . implode(',', $writeMethods),
            );
    }
});

// =====================================================================
// Tests Groupe
// =====================================================================

it('V62 — POST /group/roles crée un rôle custom groupe', function (): void {
    $groupResp = User::factory()->create([
        'email' => 'responsable@groupe.test',
        'is_platform_admin' => false,
    ]);

    $group = \App\Domain\Establishment\Models\Group::factory()->create();
    $groupAdminRole = Role::query()
        ->where('slug', GroupRole::GROUP_ADMIN->value)
        ->where('scope', 'group')
        ->firstOrFail();

    // Le pivot user_roles est ce que lit PermissionChecker.
    // On utilise la factory avec bypass RLS déjà actif.
    \Illuminate\Support\Facades\DB::table('user_roles')->insert([
        'user_id' => $groupResp->id,
        'role_id' => $groupAdminRole->id,
        'group_id' => $group->id,
        'establishment_id' => null,
        'granted_at' => now(),
        'id' => \Illuminate\Support\Str::uuid()->toString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Sanctum::actingAs($groupResp, [], 'sanctum');

    $response = $this->withHeaders(['X-Group-Id' => $group->id])
        ->postJson('/api/v1/group/roles', [
            'name' => 'Contrôleur de gestion',
            'description' => 'Rôle custom pour les contrôleurs',
            'base_on_slug' => GroupRole::GROUP_CONTROLLER->value,
            'remove_permissions' => [
                PermissionEnum::GROUP_MEMBER_REVOKE->value,
            ],
        ]);

    $response->assertCreated();
    $role = Role::query()->find($response->json('data.id'));
    expect($role)->not->toBeNull();
    expect($role->is_custom)->toBeTrue();
    expect($role->owner_group_id)->toBe($group->id);
});

it('V63 — DELETE /group/roles/{id} refuse un rôle catalogue', function (): void {
    $groupResp = User::factory()->create(['email' => 'r@g.test']);
    $group = \App\Domain\Establishment\Models\Group::factory()->create();
    $groupAdminRole = Role::query()
        ->where('slug', GroupRole::GROUP_ADMIN->value)
        ->where('scope', 'group')
        ->firstOrFail();
    UserRole::create([
        'user_id' => $groupResp->id,
        'role_id' => $groupAdminRole->id,
        'group_id' => $group->id,
        'establishment_id' => null,
        'granted_at' => now(),
    ]);

    Sanctum::actingAs($groupResp, [], 'sanctum');

    $catalogueRole = Role::query()
        ->where('slug', GroupRole::GROUP_CONTROLLER->value)
        ->where('is_custom', false)
        ->firstOrFail();

    $response = $this->withHeaders(['X-Group-Id' => $group->id])
        ->deleteJson("/api/v1/group/roles/{$catalogueRole->id}");

    $response->assertStatus(422);
    expect(Role::query()->find($catalogueRole->id))->not->toBeNull();
});

it('V64 — POST /group/roles sans group.role.create est refusé (403)', function (): void {
    $auditor = User::factory()->create(['email' => 'a@g.test']);
    $group = \App\Domain\Establishment\Models\Group::factory()->create();
    $auditorRole = Role::query()
        ->where('slug', GroupRole::GROUP_AUDITOR->value)
        ->where('scope', 'group')
        ->firstOrFail();
    UserRole::create([
        'user_id' => $auditor->id,
        'role_id' => $auditorRole->id,
        'group_id' => $group->id,
        'establishment_id' => null,
        'granted_at' => now(),
    ]);

    Sanctum::actingAs($auditor, [], 'sanctum');

    $response = $this->withHeaders(['X-Group-Id' => $group->id])
        ->postJson('/api/v1/group/roles', [
            'name' => 'Tentative non autorisée',
        ]);

    $response->assertStatus(403);
});
