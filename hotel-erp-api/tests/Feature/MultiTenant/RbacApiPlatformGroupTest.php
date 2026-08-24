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
 *   V65 — D-046/ADR-0037 — composition libre d'un rôle plateforme
 *         personnalisé : création, ajout+retrait de permissions,
 *         rejet d'une permission hors périmètre, catalogue protégé
 *         (ni modifiable ni supprimable), suppression du custom
 *
 * Source : ADR-0032 §2.4, D-021, D-046, ADR-0037.
 *
 * V65 vérifiait jusqu'au 17 août 2026 l'inverse (« aucun write
 * method sur /platform/roles ») — assertion devenue fausse par
 * construction depuis D-046, qui ouvre la composition libre de
 * rôles personnalisés aux trois périmètres. Remplacée ci-dessous
 * par la preuve du nouveau comportement, garde-fous inclus.
 */

use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\Permission;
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

/**
 * `add_permissions`/`remove_permissions`/`add`/`remove` portent des
 * IDs de permission (UUID), pas des slugs — Chantier 26 (bug réel :
 * `whereIn('slug', ...)` sur un UUID ne matchait jamais rien côté
 * vrai front, qui envoie toujours des IDs). Chaque test résout l'ID
 * à la volée via `Permission::where('slug', ...)->value('id')`.
 */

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
    // D-046/ADR-0037 — +4 platform.role.{create,read,update,delete},
    // -2 platform.support.{grant,revoke}_access (obsolètes, D-045).
    expect($data['total'])->toBe(count(array_filter(
        PermissionEnum::cases(),
        fn (PermissionEnum $p) => $p->scope() === \App\Domain\Identity\Enums\RoleScope::PLATFORM,
    )));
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

it('V65a — POST /platform/roles compose librement un rôle personnalisé (ajout à la création)', function (): void {
    $superAdmin = User::factory()->create([
        'email' => 'super@plateforme.test',
        'is_platform_admin' => true,
        'vendor_role' => VendorRole::SUPER_ADMIN->value,
    ]);
    $superAdminRole = Role::query()
        ->where('slug', VendorRole::SUPER_ADMIN->value)
        ->where('scope', 'platform')
        ->firstOrFail();
    UserRole::create([
        'user_id' => $superAdmin->id,
        'role_id' => $superAdminRole->id,
        'group_id' => null,
        'establishment_id' => null,
        'granted_at' => now(),
    ]);

    Sanctum::actingAs($superAdmin, [], 'sanctum');

    $response = $this->postJson('/api/v1/platform/roles', [
        'name' => 'Support senior',
        'add_permissions' => [
            Permission::where('slug', PermissionEnum::PLATFORM_SUPPORT_TICKET_READ->value)->value('id'),
            Permission::where('slug', PermissionEnum::PLATFORM_SUBSCRIPTION_INVOICE_READ->value)->value('id'),
        ],
    ]);

    $response->assertStatus(201);
    $role = $response->json('data');
    expect($role['is_custom'])->toBeTrue();
    expect($role['scope'])->toBe('platform');
    expect($role['owner_group_id'] ?? null)->toBeNull();
    expect($role['owner_establishment_id'] ?? null)->toBeNull();

    $permSlugs = array_column($role['permissions'] ?? [], 'slug');
    expect($permSlugs)->toContain(PermissionEnum::PLATFORM_SUPPORT_TICKET_READ->value);
    expect($permSlugs)->toContain(PermissionEnum::PLATFORM_SUBSCRIPTION_INVOICE_READ->value);
});

it('V65b — POST /platform/roles rejette une permission hors du périmètre plateforme', function (): void {
    $superAdmin = User::factory()->create(['is_platform_admin' => true]);
    $superAdminRole = Role::query()->where('slug', VendorRole::SUPER_ADMIN->value)->where('scope', 'platform')->firstOrFail();
    UserRole::create([
        'user_id' => $superAdmin->id, 'role_id' => $superAdminRole->id,
        'group_id' => null, 'establishment_id' => null, 'granted_at' => now(),
    ]);
    Sanctum::actingAs($superAdmin, [], 'sanctum');

    // GROUP_ROLE_CREATE est une permission de périmètre groupe — ne
    // doit jamais pouvoir atterrir sur un rôle plateforme.
    $response = $this->postJson('/api/v1/platform/roles', [
        'name' => 'Tentative de fuite inter-périmètre',
        'add_permissions' => [Permission::where('slug', PermissionEnum::GROUP_ROLE_CREATE->value)->value('id')],
    ]);

    $response->assertStatus(422);
});

it('V65c — le rôle admin de chaque portail (protégé) ne peut ni être modifié ni supprimé (ADR-0059/D-076)', function (): void {
    $superAdmin = User::factory()->create(['is_platform_admin' => true]);
    $superAdminRole = Role::query()->where('slug', VendorRole::SUPER_ADMIN->value)->where('scope', 'platform')->firstOrFail();
    UserRole::create([
        'user_id' => $superAdmin->id, 'role_id' => $superAdminRole->id,
        'group_id' => null, 'establishment_id' => null, 'granted_at' => now(),
    ]);
    Sanctum::actingAs($superAdmin, [], 'sanctum');

    // super_admin est le rôle protégé du portail plateforme
    // (ADR-0059 §3.2) — jamais forkable, même hors admin lui-même.
    $this->patchJson("/api/v1/platform/roles/{$superAdminRole->id}/permissions", [
        'add' => [Permission::where('slug', PermissionEnum::PLATFORM_AUDIT_LOG_READ->value)->value('id')],
    ])->assertStatus(422);

    $this->deleteJson("/api/v1/platform/roles/{$superAdminRole->id}")->assertStatus(404);

    // Aucun fork n'a été créé pour un rôle protégé.
    expect(Role::query()->where('forked_from_role_id', $superAdminRole->id)->exists())->toBeFalse();
});

it('V65e — un rôle catalogue plateforme non protégé se personnalise par copie transparente (fork, ADR-0059/D-076)', function (): void {
    $superAdmin = User::factory()->create(['is_platform_admin' => true]);
    $superAdminRole = Role::query()->where('slug', VendorRole::SUPER_ADMIN->value)->where('scope', 'platform')->firstOrFail();
    UserRole::create([
        'user_id' => $superAdmin->id, 'role_id' => $superAdminRole->id,
        'group_id' => null, 'establishment_id' => null, 'granted_at' => now(),
    ]);
    Sanctum::actingAs($superAdmin, [], 'sanctum');

    $catalogRole = Role::query()
        ->where('slug', VendorRole::SUPPORT_PLATFORM->value)
        ->where('scope', 'platform')
        ->firstOrFail();
    $catalogPermissionCountBefore = $catalogRole->permissions()->count();

    // Un porteur actuel du rôle catalogue — doit basculer vers le fork.
    $holder = User::factory()->create(['is_platform_admin' => false]);
    UserRole::create([
        'user_id' => $holder->id, 'role_id' => $catalogRole->id,
        'group_id' => null, 'establishment_id' => null, 'granted_at' => now(),
    ]);

    $this->patchJson("/api/v1/platform/roles/{$catalogRole->id}/permissions", [
        'add' => [Permission::where('slug', PermissionEnum::PLATFORM_AUDIT_LOG_READ->value)->value('id')],
    ])->assertOk();

    $fork = Role::query()->where('forked_from_role_id', $catalogRole->id)->where('scope', 'platform')->first();
    expect($fork)->not->toBeNull();
    expect($fork->is_custom)->toBeTrue();
    expect($fork->permissions()->where('slug', PermissionEnum::PLATFORM_AUDIT_LOG_READ->value)->exists())->toBeTrue();

    // Le catalogue lui-même n'a pas bougé (isolation, ADR-0059 §4.1).
    expect($catalogRole->fresh()->permissions()->count())->toBe($catalogPermissionCountBefore);

    // Le porteur existant a basculé vers le fork.
    expect(UserRole::where('user_id', $holder->id)->whereNull('revoked_at')->value('role_id'))
        ->toBe($fork->id);

    // Une deuxième édition réutilise le même fork (idempotent).
    $this->patchJson("/api/v1/platform/roles/{$catalogRole->id}/permissions", [
        'remove' => [Permission::where('slug', PermissionEnum::PLATFORM_AUDIT_LOG_READ->value)->value('id')],
    ])->assertOk();
    expect(Role::query()->where('forked_from_role_id', $catalogRole->id)->count())->toBe(1);
});

it('V65d — un rôle plateforme personnalisé se compose (add/remove) puis se supprime', function (): void {
    $superAdmin = User::factory()->create(['is_platform_admin' => true]);
    $superAdminRole = Role::query()->where('slug', VendorRole::SUPER_ADMIN->value)->where('scope', 'platform')->firstOrFail();
    UserRole::create([
        'user_id' => $superAdmin->id, 'role_id' => $superAdminRole->id,
        'group_id' => null, 'establishment_id' => null, 'granted_at' => now(),
    ]);
    Sanctum::actingAs($superAdmin, [], 'sanctum');

    $this->postJson('/api/v1/platform/roles', [
        'name' => 'Rôle composable',
        'add_permissions' => [Permission::where('slug', PermissionEnum::PLATFORM_AUDIT_LOG_READ->value)->value('id')],
    ])->assertStatus(201);

    $custom = Role::query()->where('scope', 'platform')->where('is_custom', true)
        ->where('name', 'Rôle composable')->firstOrFail();

    $this->patchJson("/api/v1/platform/roles/{$custom->id}/permissions", [
        'add' => [Permission::where('slug', PermissionEnum::PLATFORM_CONFIG_READ->value)->value('id')],
        'remove' => [Permission::where('slug', PermissionEnum::PLATFORM_AUDIT_LOG_READ->value)->value('id')],
    ])->assertOk();

    $custom->refresh();
    $slugs = $custom->permissions()->pluck('slug')->all();
    expect($slugs)->toContain(PermissionEnum::PLATFORM_CONFIG_READ->value);
    expect($slugs)->not->toContain(PermissionEnum::PLATFORM_AUDIT_LOG_READ->value);

    $this->deleteJson("/api/v1/platform/roles/{$custom->id}")->assertOk();
    expect(Role::find($custom->id))->toBeNull();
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
                Permission::where('slug', PermissionEnum::GROUP_MEMBER_REVOKE->value)->value('id'),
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

it('V63b — le rôle admin de groupe (protégé) ne peut ni être modifié ni supprimé (ADR-0059/D-076)', function (): void {
    $groupResp = User::factory()->create(['email' => 'r2@g.test']);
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

    $response = $this->withHeaders(['X-Group-Id' => $group->id])
        ->patchJson("/api/v1/group/roles/{$groupAdminRole->id}/permissions", [
            'add' => [Permission::where('slug', PermissionEnum::GROUP_MEMBER_REVOKE->value)->value('id')],
        ]);

    $response->assertStatus(422);
    expect(Role::query()->where('forked_from_role_id', $groupAdminRole->id)->exists())->toBeFalse();
});

it('V63c — un rôle catalogue groupe non protégé se personnalise par copie transparente (fork, ADR-0059/D-076)', function (): void {
    $groupResp = User::factory()->create(['email' => 'r3@g.test']);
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

    $catalogRole = Role::query()
        ->where('slug', GroupRole::GROUP_CONTROLLER->value)
        ->where('scope', 'group')
        ->where('is_custom', false)
        ->firstOrFail();
    $catalogPermissionCountBefore = $catalogRole->permissions()->count();

    // Un porteur actuel du rôle catalogue — doit basculer vers le fork.
    $holder = User::factory()->create(['email' => 'holder@g.test']);
    UserRole::create([
        'user_id' => $holder->id,
        'role_id' => $catalogRole->id,
        'group_id' => $group->id,
        'establishment_id' => null,
        'granted_at' => now(),
    ]);

    $removeId = Permission::where('slug', PermissionEnum::GROUP_MEMBER_REVOKE->value)->value('id');

    $this->withHeaders(['X-Group-Id' => $group->id])
        ->patchJson("/api/v1/group/roles/{$catalogRole->id}/permissions", [
            'remove' => [$removeId],
        ])->assertOk();

    $fork = Role::query()
        ->where('forked_from_role_id', $catalogRole->id)
        ->where('owner_group_id', $group->id)
        ->first();
    expect($fork)->not->toBeNull();
    expect($fork->is_custom)->toBeTrue();
    expect($fork->permissions()->where('slug', PermissionEnum::GROUP_MEMBER_REVOKE->value)->exists())->toBeFalse();

    // Le catalogue lui-même n'a pas bougé (isolation, ADR-0059 §4.1).
    expect($catalogRole->fresh()->permissions()->count())->toBe($catalogPermissionCountBefore);

    // Le porteur existant a basculé vers le fork.
    expect(UserRole::where('user_id', $holder->id)->whereNull('revoked_at')->value('role_id'))
        ->toBe($fork->id);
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
