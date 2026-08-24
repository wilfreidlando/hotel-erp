<?php

declare(strict_types=1);

/**
 * Vague 0.9 — RBAC granulaire à trois périmètres (ADR-0032).
 *
 * Neuf vérifications sur :
 *   - Le catalogue des permissions est aligné avec l'enum.
 *   - Chaque rôle catalogue a ses permissions par défaut.
 *   - Le scope des permissions est respecté.
 *   - L'ajout d'une permission au-delà du rôle est refusé (A6, D-021).
 *   - L'override est tracable et révocable.
 *   - Le service PermissionChecker résout correctement.
 *
 * Source : ADR-0032, D-021, A4–A7, permissions.md.
 */

use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Models\UserRolePermissionOverride;
use App\Domain\Identity\Services\PermissionChecker;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Correction du 9 août 2026 (audit chantier 7) : ce fichier importait
// RoleAndPermissionCatalogSeeder sans jamais l'invoquer. V41, V45,
// V46 et V48 échouaient donc sur un catalogue vide (0 rôle en base),
// pas sur un défaut du moteur RBAC — voir plan.md, vague 0.9.
uses(RefreshDatabase::class);
uses()->beforeEach(function () {
    $this->seed(RoleAndPermissionCatalogSeeder::class);
});

/**
 * V39 — L'enum Permission est la source unique du catalogue.
 * Aucune permission seedée ne doit avoir un slug hors enum.
 */
it('V39 — toutes les permissions en base ont un slug enum', function (): void {
    $slugs = Permission::query()->pluck('slug')->all();
    $enumSlugs = array_map(fn (PermissionEnum $p) => $p->value, PermissionEnum::cases());

    $extra = array_diff($slugs, $enumSlugs);

    expect(
        $extra,
        'V39 — permissions en base hors enum : ' . implode(', ', $extra),
    )->toEqual([]);
});

/**
 * V40 — Le scope dérivé du slug correspond à la colonne scope.
 */
it('V40 — la colonne scope est cohérente avec le slug de la permission', function (): void {
    $permissions = Permission::query()->get(['slug', 'scope']);

    $offenders = [];
    foreach ($permissions as $permission) {
        $enum = PermissionEnum::tryFrom($permission->slug);
        if ($enum === null) {
            continue; // skip les slugs hors enum (déjà testé V39)
        }
        $expected = $enum->scope()->value;
        if ($permission->scope !== $expected) {
            $offenders[] = sprintf('%s: scope=%s, attendu=%s', $permission->slug, $permission->scope, $expected);
        }
    }

    expect(
        $offenders,
        'V40 — incohérence scope entre slug et colonne :' . "\n  - "
        . implode("\n  - ", $offenders),
    )->toEqual([]);
});

/**
 * V41 — Les 39 rôles catalogue existent en base.
 *
 * Chantier 26 : le décompte (31 = 5+5+21) datait d'avant l'ajout des
 * alias français aux trois enums catalogue — `VendorRole` reste à 5,
 * mais `GroupRole` porte 9 (5 rôles métier + 4 alias) et
 * `EstablishmentRole` porte 25 (21 + 4 alias) — total réel 5+9+25=39,
 * confirmé par exécution (le test échouait sur ce chiffre, pas sur un
 * défaut de seedage).
 */
it('V41 — les 39 rôles catalogue (5+9+25) sont seedés', function (): void {
    $count = Role::query()->where('is_custom', false)->count();

    expect(
        $count,
        'V41 — 39 rôles catalogue attendus (5 platform + 9 group + 25 establishment), '
        . $count . ' trouvés.',
    )->toBe(39);
});

/**
 * V42 — Chaque rôle catalogue a au moins une permission par défaut.
 */
it('V42 — chaque rôle catalogue a des permissions', function (): void {
    $roles = Role::query()->where('is_custom', false)->get();
    $offenders = [];

    foreach ($roles as $role) {
        $count = $role->permissions()->count();
        if ($count === 0) {
            $offenders[] = $role->slug;
        }
    }

    expect(
        $offenders,
        'V42 — rôles catalogue sans aucune permission :' . "\n  - "
        . implode("\n  - ", $offenders),
    )->toEqual([]);
});

/**
 * V43 — Aucun rôle catalogue ne contient une permission hors
 * de son scope. P4 (non-transitivité).
 *
 * Exception documentée : le super_admin hérite de permissions
 * `*.read` sur les autres périmètres pour le support encadré
 * (D-008, D-012, A12). Cette exception est traçable et n'est
 * PAS une élévation de privilège — c'est une vue lecture seule.
 */
it('V43 — un rôle plateforme ne contient aucune permission établissement/groupe hors lecture', function (): void {
    $platformRoles = Role::query()
        ->where('scope', RoleScope::PLATFORM->value)
        ->where('is_custom', false)
        ->get();

    $offenders = [];
    foreach ($platformRoles as $role) {
        $isSuperAdmin = $role->slug === VendorRole::SUPER_ADMIN->value;

        $query = DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('role_permissions.role_id', $role->id)
            ->whereIn('permissions.scope', ['group', 'establishment']);

        if (! $isSuperAdmin) {
            // Les rôles non-super-admin n'ont AUCUNE permission hors scope.
            $badSlugs = $query->pluck('permissions.slug')->all();
        } else {
            // super_admin a accès aux permissions plateforme + groupe
            // (qui sont ses outils de gestion) + lecture établissement
            // (support). On rejette les permissions établissement qui
            // sont des écritures (pas .read/.list/.view).
            $badSlugs = DB::table('role_permissions')
                ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->where('role_permissions.role_id', $role->id)
                ->where('permissions.scope', 'establishment')
                ->whereNot('permissions.slug', 'like', '%.read')
                ->whereNot('permissions.slug', 'like', '%.list')
                ->whereNot('permissions.slug', 'like', '%.view')
                ->pluck('permissions.slug')
                ->all();
        }

        if ($badSlugs !== []) {
            $offenders[] = sprintf('%s : %s', $role->slug, implode(', ', $badSlugs));
        }
    }

    expect(
        $offenders,
        'V43 — rôles plateforme avec permissions hors scope (hors lecture support) :' . "\n  - "
        . implode("\n  - ", $offenders),
    )->toEqual([]);
});

/**
 * V44 — Un rôle établissement ne contient pas de permission
 * plateforme ou groupe (P4).
 */
it('V44 — un rôle établissement ne contient aucune permission plateforme/groupe', function (): void {
    $estRoles = Role::query()
        ->where('scope', RoleScope::ESTABLISHMENT->value)
        ->where('is_custom', false)
        ->get();

    $offenders = [];
    foreach ($estRoles as $role) {
        $badSlugs = DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('role_permissions.role_id', $role->id)
            ->whereIn('permissions.scope', ['platform', 'group'])
            ->pluck('permissions.slug')
            ->all();

        if ($badSlugs !== []) {
            $offenders[] = sprintf('%s : %s', $role->slug, implode(', ', $badSlugs));
        }
    }

    expect(
        $offenders,
        'V44 — rôles établissement avec permissions hors scope :' . "\n  - "
        . implode("\n  - ", $offenders),
    )->toEqual([]);
});

/**
 * V45 — Le service PermissionChecker résout correctement une
 * permission acquise par rôle.
 */
it('V45 — le service PermissionChecker résout les permissions effectives', function (): void {
    // On crée un établissement, un utilisateur, un user_roles avec
    // le rôle receptionist, et on vérifie que la permission
    // establishment.reservation.create est présente.
    $group = \App\Domain\Establishment\Models\Group::factory()->create();
    $est = \App\Domain\Establishment\Models\Establishment::factory()->for($group)->create();
    $user = User::factory()->create();
    $receptionistRole = Role::query()
        ->where('slug', EstablishmentRole::RECEPTIONIST->value)
        ->where('scope', RoleScope::ESTABLISHMENT->value)
        ->whereNull('owner_establishment_id') // catalogue global
        ->firstOrFail();

    $userRole = UserRole::create([
        'user_id' => $user->id,
        'role_id' => $receptionistRole->id,
        'establishment_id' => $est->id,
        'granted_at' => now(),
    ]);

    $checker = app(PermissionChecker::class);

    expect($checker->can($user, PermissionEnum::ESTABLISHMENT_RESERVATION_CREATE, $est->id))
        ->toBeTrue('Le réceptionniste devrait avoir reservation.create');
    expect($checker->can($user, PermissionEnum::ESTABLISHMENT_INVOICE_CREDIT_NOTE, $est->id))
        ->toBeFalse('Le réceptionniste ne devrait PAS avoir invoice.credit_note');
});

/**
 * V46 — L'override par utilisateur retire effectivement la permission.
 */
it('V46 — un override retire la permission du set effectif (D-021)', function (): void {
    $group = \App\Domain\Establishment\Models\Group::factory()->create();
    $est = \App\Domain\Establishment\Models\Establishment::factory()->for($group)->create();
    $user = User::factory()->create();
    $receptionistRole = Role::query()
        ->where('slug', EstablishmentRole::RECEPTIONIST->value)
        ->where('scope', RoleScope::ESTABLISHMENT->value)
        ->whereNull('owner_establishment_id')
        ->firstOrFail();

    $userRole = UserRole::create([
        'user_id' => $user->id,
        'role_id' => $receptionistRole->id,
        'establishment_id' => $est->id,
        'granted_at' => now(),
    ]);

    $reservationCreatePermission = Permission::query()
        ->where('slug', PermissionEnum::ESTABLISHMENT_RESERVATION_CREATE->value)
        ->firstOrFail();

    $checker = app(PermissionChecker::class);

    // Avant override : la permission est présente.
    expect($checker->can($user, PermissionEnum::ESTABLISHMENT_RESERVATION_CREATE, $est->id))
        ->toBeTrue('Avant override : permission attendue.');

    // On retire la permission pour cet utilisateur.
    UserRolePermissionOverride::create([
        'user_id' => $user->id,
        'user_role_id' => $userRole->id,
        'permission_id' => $reservationCreatePermission->id,
        'reason' => 'Test d\'override',
        'granted_by' => $user->id,
        'granted_at' => now(),
    ]);

    $checker->invalidate($user, $est->id);

    expect($checker->can($user, PermissionEnum::ESTABLISHMENT_RESERVATION_CREATE, $est->id))
        ->toBeFalse('Après override : la permission doit être retirée.');
});

/**
 * V47 — Un rôle custom peut être créé par client (établissement).
 */
it('V47 — création de rôle custom établissement via API métier', function (): void {
    // Le modèle Role doit permettre is_custom=true avec un
    // owner_establishment_id non-null.
    $group = \App\Domain\Establishment\Models\Group::factory()->create();
    $est = \App\Domain\Establishment\Models\Establishment::factory()->for($group)->create();

    $customRole = Role::create([
        'slug' => 'receptionist_soir_' . substr(md5(random_bytes(8)), 0, 8),
        'scope' => RoleScope::ESTABLISHMENT->value,
        'name' => 'Réceptionniste soir',
        'is_custom' => true,
        'owner_establishment_id' => $est->id,
        'is_system' => false,
        'priority' => 40,
    ]);

    expect($customRole->isCustom())->toBeTrue();
    expect($customRole->owner_establishment_id)->toBe($est->id);
});

/**
 * V48 — Les permissions `is_sensitive` sont marquées.
 */
it('V48 — les permissions sensibles sont correctement flaggées', function (): void {
    $sensitiveInEnum = array_filter(
        PermissionEnum::cases(),
        fn (PermissionEnum $p) => $p->isSensitive(),
    );
    $sensitiveSlugs = array_map(fn (PermissionEnum $p) => $p->value, $sensitiveInEnum);

    $sensitiveInDb = Permission::query()
        ->where('is_sensitive', true)
        ->pluck('slug')
        ->all()
    ;

    $missing = array_diff($sensitiveSlugs, $sensitiveInDb);
    $extra = array_diff($sensitiveInDb, $sensitiveSlugs);

    $offenders = [];
    if ($missing !== []) {
        $offenders[] = 'Sensibles enum non flaggées en base : ' . implode(', ', $missing);
    }
    if ($extra !== []) {
        $offenders[] = 'Permissions flaggées sensibles en base mais pas en enum : ' . implode(', ', $extra);
    }

    expect(
        $offenders,
        'V48 — désynchronisation is_sensitive enum/base :' . "\n  - "
        . implode("\n  - ", $offenders),
    )->toEqual([]);
});

/**
 * V49 — Le CHECK sur user_roles interdit group_id ET establishment_id
 * non-null ensemble.
 */
it('V49 — la CHECK user_roles_perimeter_check interdit group+etablissement', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Contrainte PostgreSQL.');
    }

    // Tenter d'insérer une ligne avec les deux périmètres doit
    // échouer.
    $group = \App\Domain\Establishment\Models\Group::factory()->create();
    $est = \App\Domain\Establishment\Models\Establishment::factory()->for($group)->create();
    $user = User::factory()->create();
    $role = Role::query()->where('is_custom', false)->first();

    $threw = false;
    try {
        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'group_id' => $group->id,
            'establishment_id' => $est->id,
            'granted_at' => now(),
        ]);
    } catch (\Throwable $e) {
        $threw = true;
    }

    expect($threw)->toBeTrue(
        'V49 — la CHECK user_roles_perimeter_check aurait dû refuser '
        . 'un user_roles avec group_id ET establishment_id.',
    );
});
