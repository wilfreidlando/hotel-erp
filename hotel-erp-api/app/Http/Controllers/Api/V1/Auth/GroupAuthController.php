<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Identity\Actions\LoginAction;
use App\Domain\Identity\Actions\Inputs\LoginInput;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Identity\Services\PermissionChecker;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Identity\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Authentification du portail Groupe (siège client).
 *
 * Source : ADR-0031 (Trois portails structurellement séparés) +
 * P4 (non-transitivité) + permissions §2 (périmètre groupe).
 *
 * Différences avec l'auth établissement :
 *   - accepte uniquement les comptes détenant un rattachement
 *     `user_groups` actif (responsable de groupe, etc.)
 *   - redirige vers le portail `/group` après succès
 *   - le token Sanctum NE DONNE PAS accès à l'exploitation d'un
 *     établissement (P4, G3 — un rôle groupe n'accorde aucun droit
 *     opérationnel). Pour exploiter, l'utilisateur doit détenir
 *     un rattachement établissement distinct.
 *
 * Règle appliquée :
 *   - Un échec sur ce portail ne doit pas confirmer l'existence
 *     d'un compte utilisateur.
 */
final class GroupAuthController extends Controller
{
    public function __construct(
        private readonly LoginAction $login,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $payload = $request->validated();

        /** @var User|null $user */
        $user = User::query()->where('email', $payload['email'])->first();

        // Le compte doit exister ET avoir un rattachement de
        // périmètre groupe actif.
        if (! $user) {
            throw ValidationException::withMessages([
                'email' => __('Identifiants invalides.'),
            ]);
        }

        // Bypass nécessaire : pas encore de group_id de contexte à ce
        // stade (voir M-EX-05, même écart que User::groupContextId()).
        $hasGroupRole = DB::transaction(function () use ($user): bool {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("SET LOCAL app.bypass_rls = 'true'");
            }

            return UserEstablishmentGroup::query()
                ->where('user_id', $user->id)
                ->where('active', true)
                ->whereNull('left_at')
                ->whereNull('revoked_at')
                ->exists();
        });

        if (! $hasGroupRole) {
            throw ValidationException::withMessages([
                'email' => __('Identifiants invalides.'),
            ]);
        }

        $token = $this->login->execute(new LoginInput(
            email: $payload['email'],
            password: $payload['password'],
            device_name: $request->userAgent() ?? 'group-portal',
            establishment_id: null,
            ip_address: $request->ip(),
            user_agent: $request->userAgent(),
        ));

        if (! isset($token['token'])) {
            throw ValidationException::withMessages([
                'email' => __('Identifiants invalides.'),
            ]);
        }

        $groupContextId = $user->groupContextId();

        return response()->json([
            'data' => [
                'token' => $token['token'],
                'portal' => 'group',
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'is_platform_admin' => false,
                    'group_id' => $groupContextId,
                ],
            ],
            'meta' => [
                'redirect_to' => '/group',
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        // Même écart et même correction que PlatformAuthController
        // (M-EX-04) : portail stateless, le token doit être révoqué
        // explicitement, pas une session HTTP qui n'existe pas ici.
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['data' => ['logged_out' => true]]);
    }

    public function me(Request $request, PermissionChecker $checker): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        // Bypass nécessaire : voir M-EX-05.
        $pivot = DB::transaction(function () use ($user): ?UserEstablishmentGroup {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("SET LOCAL app.bypass_rls = 'true'");
            }

            return UserEstablishmentGroup::query()
                ->where('user_id', $user->id)
                ->where('active', true)
                ->whereNull('left_at')
                ->whereNull('revoked_at')
                ->first();
        });

        if ($pivot === null) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'GROUP_ONLY', 'message' => 'Portail groupe requis.']],
            ], 403);
        }

        $groupId = (string) $pivot->group_id;

        // Correction du 21 août 2026 (GR-É18) — cf. le même correctif
        // dans `AuthController::me()` pour le contexte complet (c'est
        // ce dernier point d'entrée, réellement câblé au front, qui
        // porte le correctif principal). Appliqué ici aussi par souci
        // de cohérence architecturale : ce contrôleur reste la
        // ressource « portail groupe » canonique côté API même si le
        // front ne l'utilise pas encore.
        $effectivePermissions = $checker->effectivePermissions($user, $groupId, RoleScope::GROUP);

        return response()->json([
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'portal' => 'group',
                'group_id' => $groupId,
                'role_slug' => $pivot->role_slug,
                'permissions' => $effectivePermissions,
                'scope' => RoleScope::GROUP->value,
            ],
        ]);
    }
}
