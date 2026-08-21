<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Group;

use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Identity\Models\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\Group\GroupMemberResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Gestion des rattachements utilisateur → groupe (périmètre 2).
 *
 * Avant cette migration, le code ne connaissait que les rattachements
 * utilisateur → établissement. Le périmètre groupe (responsable de
 * groupe, contrôleur de gestion groupe, etc.) ne pouvait pas être
 * représenté — c'est l'écart bloquant P-É1.
 *
 * Source : ADR-0031 (Trois portails structurellement séparés) +
 * permissions §2 + D-021 (catalogue fermé de rôles groupe).
 *
 * Invariants :
 *   - G3 — Nul ne s'auto-attribue une habilitation (cf. permissions).
 *   - G4 — Seul un rôle habilité à accorder un rôle groupe peut le
 *         faire (`GroupRole::canGrantGroupRoles()`, aujourd'hui
 *         limité au responsable de groupe).
 *   - P4 — Un rôle groupe n'accorde aucun droit d'exploitation.
 *
 * Correction du 21 août 2026 (audit sécurité portail groupe,
 * GR-É15/GR-É16 — cf. docs/01-metier/niveau-groupe/README.md §11) :
 *
 *   1. `attach()` ne vérifiait AUCUNE permission — ni middleware de
 *      route, ni contrôle inline — et ne comparait jamais l'email
 *      ciblé à l'utilisateur courant (contrairement à `detach()`).
 *      N'importe quel utilisateur authentifié pouvait s'inviter
 *      lui-même dans n'importe quel groupe avec le rôle
 *      `group_admin`. Corrigé : vérification `canGrantGroupRoles()`
 *      + refus d'auto-attribution (G3).
 *
 *   2. `attach()`/`detach()` n'écrivaient QUE le pivot `user_groups`
 *      (habilitation de périmètre, utilisée par `EnsureGroupContext`
 *      et l'authentification portail groupe) et JAMAIS `user_roles`
 *      (moteur RBAC lu par `PermissionChecker` — cf.
 *      `require.permission:group.*` sur `establishments/add-hotel`,
 *      `dashboard`, etc.). Ces deux tables sont deux modèles
 *      d'habilitation distincts et NE SE SYNCHRONISAIENT JAMAIS en
 *      dehors des tests (qui les créent manuellement toutes les
 *      deux — voir `GroupDashboardApiTest`,
 *      `EstablishmentAddHotelRoutingTest`). Conséquence en
 *      production : un responsable de groupe réellement invité via
 *      cet endpoint n'obtenait JAMAIS la moindre permission RBAC de
 *      périmètre groupe — chaque route gardée par
 *      `require.permission:group.*` (ou par `PermissionChecker`
 *      dans une policy) lui répondait 403, quel que soit son rôle.
 *      Corrigé : `attach()`/`detach()` synchronisent désormais un
 *      rattachement `user_roles` (group_id-scopé) miroir du pivot
 *      `user_groups`, sur le même modèle que
 *      `AcceptInvitationAction` côté établissement.
 */
final class GroupMemberController extends Controller
{
    /**
     * Liste les rattachements actifs du groupe courant.
     */
    public function index(Request $request): JsonResponse
    {
        $groupId = $request->attributes->get('current_group_id');
        if (! $groupId) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'GROUP_CONTEXT_MISSING', 'message' => 'Contexte groupe manquant.']],
            ], 403);
        }

        $members = UserEstablishmentGroup::query()
            ->where('group_id', $groupId)
            ->where('active', true)
            ->whereNull('left_at')
            ->whereNull('revoked_at')
            ->with('user:id,email')
            ->get([
                'id', 'user_id', 'group_id', 'role_slug',
                'joined_at', 'granted_by', 'active',
                'left_at', 'revoked_at', 'revoked_by', 'revoked_reason',
            ]);

        return GroupMemberResource::collection($members)->response();
    }

    /**
     * Attache un utilisateur au groupe avec un rôle.
     *
     * Body: { email, role_slug, ... }
     */
    public function attach(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'email' => 'required|email',
            'role_slug' => ['required', 'string', Rule::enum(GroupRole::class)],
        ]);

        // Le rôle est résolu via l'enum — JAMAIS de slug en clair.
        $role = GroupRole::from($payload['role_slug']);

        $groupId = $request->attributes->get('current_group_id');
        if (! $groupId) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'GROUP_CONTEXT_MISSING', 'message' => 'Contexte groupe manquant.']],
            ], 403);
        }

        /** @var User $actor */
        $actor = $request->user();

        // G4/G2 — seul un rôle habilité à accorder un rôle groupe
        // (aujourd'hui : le responsable de groupe uniquement, cf.
        // GroupRole::canGrantGroupRoles()) peut inviter un membre.
        // AVANT CORRECTION : aucune vérification n'existait ici —
        // n'importe quel utilisateur authentifié, même sans le
        // moindre rattachement à ce groupe, pouvait s'attribuer
        // n'importe quel rôle, y compris group_admin.
        if (! $this->actorCanGrantGroupRoles((string) $actor->id, (string) $groupId)) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'PERMISSION_DENIED', 'message' => "Vous n'êtes pas habilité à attribuer un rôle groupe."]],
            ], 403);
        }

        $user = User::query()->where('email', $payload['email'])->first();
        if (! $user) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'USER_NOT_FOUND', 'message' => 'Utilisateur introuvable.']],
            ], 404);
        }

        // G3 — Nul ne s'auto-attribue une habilitation. Même logique
        // que `detach()` applique déjà pour la révocation (ligne
        // ~155), appliquée ici symétriquement à l'attribution.
        if ((string) $user->id === (string) $actor->id) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'SELF_ATTACH_FORBIDDEN', 'message' => 'Auto-attribution interdite (G3).']],
            ], 422);
        }

        // Idempotent : si le pivot existe, on le réactive.
        $pivot = UserEstablishmentGroup::query()
            ->where('user_id', $user->id)
            ->where('group_id', $groupId)
            ->where('role_slug', $role->value)
            ->first();

        if ($pivot) {
            $pivot->update([
                'active' => true,
                'left_at' => null,
                'revoked_at' => null,
                'revoked_by' => null,
                'revoked_reason' => null,
                'joined_at' => now(),
            ]);
        } else {
            $pivot = UserEstablishmentGroup::create([
                'user_id' => $user->id,
                'group_id' => $groupId,
                'role_slug' => $role->value,
                'active' => true,
                'joined_at' => now(),
                'granted_by' => $actor->id,
            ]);
        }

        // Miroir RBAC — sans cette étape, le moteur `PermissionChecker`
        // (lu par toutes les routes `require.permission:group.*`)
        // n'a jamais connaissance de ce rattachement (voir docblock
        // de classe).
        $this->syncUserRole((string) $user->id, (string) $groupId, $role, (string) $actor->id);

        return (new GroupMemberResource($pivot->fresh()->load('user:id,email')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Révoque un rattachement utilisateur → groupe (soft-revoke).
     */
    public function detach(Request $request, string $userId): JsonResponse
    {
        $groupId = $request->attributes->get('current_group_id');
        if (! $groupId) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'GROUP_CONTEXT_MISSING', 'message' => 'Contexte groupe manquant.']],
            ], 403);
        }

        // G3 — Un utilisateur ne peut pas se révoquer lui-même.
        if ($request->user()?->id === $userId) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'SELF_REVOKE_FORBIDDEN', 'message' => 'Auto-révocation interdite (G3).']],
            ], 422);
        }

        $pivot = UserEstablishmentGroup::query()
            ->where('user_id', $userId)
            ->where('group_id', $groupId)
            ->where('active', true)
            ->whereNull('left_at')
            ->whereNull('revoked_at')
            ->first();

        if (! $pivot) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'NOT_FOUND', 'message' => 'Rattachement introuvable.']],
            ], 404);
        }

        $reason = $request->input('reason');

        $pivot->update([
            'revoked_at' => now(),
            'revoked_by' => $request->user()?->id,
            'revoked_reason' => $reason,
        ]);

        // Miroir RBAC — révoque le rattachement `user_roles`
        // correspondant, symétrique de `syncUserRole()` dans `attach()`.
        $role = GroupRole::tryFrom($pivot->role_slug);
        if ($role !== null) {
            $this->revokeUserRole($userId, (string) $groupId, $role, $request->user()?->id, is_string($reason) ? $reason : null);
        }

        return (new GroupMemberResource($pivot->fresh()->load('user:id,email')))->response();
    }

    /**
     * Le rôle groupe actif de `$actorId` sur `$groupId` (s'il en a
     * un) l'habilite-t-il à accorder un rôle groupe ?
     *
     * G4/G2 — aujourd'hui limité au responsable de groupe
     * (`GroupRole::canGrantGroupRoles()`).
     */
    private function actorCanGrantGroupRoles(string $actorId, string $groupId): bool
    {
        return UserEstablishmentGroup::query()
            ->where('user_id', $actorId)
            ->where('group_id', $groupId)
            ->where('active', true)
            ->whereNull('left_at')
            ->whereNull('revoked_at')
            ->get(['role_slug'])
            ->contains(function (UserEstablishmentGroup $pivot): bool {
                $role = GroupRole::tryFrom($pivot->role_slug);

                return $role !== null && $role->canGrantGroupRoles();
            });
    }

    /**
     * Crée ou réactive le rattachement RBAC (`user_roles`,
     * group_id-scopé) miroir du pivot `user_groups`.
     *
     * Si le rôle catalogue n'existe pas encore en base (défaut de
     * seed), on n'échoue pas l'invitation pour autant — le
     * rattachement de périmètre reste posé, seul le RBAC fin restera
     * indisponible tant que le catalogue n'est pas seedé.
     */
    private function syncUserRole(string $userId, string $groupId, GroupRole $role, string $actorId): void
    {
        $roleModel = Role::query()
            ->where('slug', $role->value)
            ->where('scope', RoleScope::GROUP->value)
            ->first();

        if ($roleModel === null) {
            return;
        }

        $userRole = UserRole::query()
            ->where('user_id', $userId)
            ->where('role_id', $roleModel->id)
            ->where('group_id', $groupId)
            ->first();

        if ($userRole) {
            $userRole->update([
                'revoked_at' => null,
                'revoked_by' => null,
                'revoked_reason' => null,
                'granted_by' => $actorId,
                'granted_at' => now(),
            ]);

            return;
        }

        UserRole::create([
            'user_id' => $userId,
            'role_id' => $roleModel->id,
            'group_id' => $groupId,
            'establishment_id' => null,
            'granted_by' => $actorId,
            'granted_at' => now(),
        ]);
    }

    /**
     * Révoque le rattachement RBAC miroir — symétrique de
     * `syncUserRole()`.
     */
    private function revokeUserRole(string $userId, string $groupId, GroupRole $role, ?string $actorId, ?string $reason): void
    {
        $roleModel = Role::query()
            ->where('slug', $role->value)
            ->where('scope', RoleScope::GROUP->value)
            ->first();

        if ($roleModel === null) {
            return;
        }

        UserRole::query()
            ->where('user_id', $userId)
            ->where('role_id', $roleModel->id)
            ->where('group_id', $groupId)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
                'revoked_by' => $actorId,
                'revoked_reason' => $reason,
            ]);
    }
}
