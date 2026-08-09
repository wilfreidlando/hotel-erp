<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Group;

use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
 *   - G4 — Seul le responsable de groupe peut attribuer un rôle
 *         groupe ; tous les autres rôles groupe sont attribués par
 *         le responsable.
 *   - P4 — Un rôle groupe n'accorde aucun droit d'exploitation.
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
            ->get(['id', 'user_id', 'group_id', 'role_slug', 'joined_at', 'granted_by']);

        return response()->json(['data' => $members]);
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

        $user = User::query()->where('email', $payload['email'])->first();
        if (! $user) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'USER_NOT_FOUND', 'message' => 'Utilisateur introuvable.']],
            ], 404);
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
                'granted_by' => $request->user()?->id,
            ]);
        }

        return response()->json(['data' => $pivot->fresh()], 201);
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

        $pivot->update([
            'revoked_at' => now(),
            'revoked_by' => $request->user()?->id,
            'revoked_reason' => $request->input('reason'),
        ]);

        return response()->json(['data' => $pivot->fresh()]);
    }
}
