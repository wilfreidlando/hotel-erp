<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Identity\Actions\GrantPermissionOverrideAction;
use App\Domain\Identity\Actions\Inputs\GrantPermissionOverrideInput;
use App\Domain\Identity\Actions\RevokePermissionOverrideAction;
use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Models\UserRolePermissionOverride;
use App\Domain\Identity\Services\PermissionChecker;
use App\Http\Controllers\Controller;
use App\Http\Exceptions\PermissionDeniedException;
use App\Http\Requests\Api\V1\Identity\Rbac\GrantPermissionOverrideRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Override par utilisateur (D-021 §3).
 *
 * Toutes les opérations passent par les Actions du domaine
 * (`GrantPermissionOverrideAction`, `RevokePermissionOverrideAction`).
 *
 * ADR-0032 — On retire des permissions du set effectif d'un user_role
 * précis. JAMAIS on n'en ajoute (règle A6, D-021).
 */
final class EstablishmentPermissionOverrideController extends Controller
{
    public function __construct(
        private readonly PermissionChecker $checker,
        private readonly GrantPermissionOverrideAction $grant,
        private readonly RevokePermissionOverrideAction $revoke,
    ) {}

    public function index(Request $request, string $userId): JsonResponse
    {
        $establishmentId = $this->resolveEstablishmentId($request);
        if ($establishmentId === null) {
            return $this->error('establishment_context_missing', 403);
        }

        $this->assertCan($request, PermissionEnum::ESTABLISHMENT_PERMISSION_OVERRIDE);

        $userRoleIds = UserRole::query()
            ->where('user_id', $userId)
            ->where('establishment_id', $establishmentId)
            ->pluck('id');

        $overrides = UserRolePermissionOverride::query()
            ->whereIn('user_role_id', $userRoleIds)
            ->with('permission:id,slug,name')
            ->orderBy('granted_at', 'desc')
            ->get();

        return response()->json(['data' => $overrides]);
    }

    public function store(GrantPermissionOverrideRequest $request, string $userId): JsonResponse
    {
        $establishmentId = $this->resolveEstablishmentId($request);
        if ($establishmentId === null) {
            return $this->error('establishment_context_missing', 403);
        }

        $this->assertCan($request, PermissionEnum::ESTABLISHMENT_PERMISSION_OVERRIDE);

        $input = GrantPermissionOverrideInput::fromRequest($request);
        $override = $this->grant->execute($input);

        return response()->json(['data' => $override], 201);
    }

    public function destroy(Request $request, string $userId, string $overrideId): JsonResponse
    {
        $establishmentId = $this->resolveEstablishmentId($request);
        if ($establishmentId === null) {
            return $this->error('establishment_context_missing', 403);
        }

        $this->assertCan($request, PermissionEnum::ESTABLISHMENT_PERMISSION_OVERRIDE);

        $userRoleIds = UserRole::query()
            ->where('user_id', $userId)
            ->where('establishment_id', $establishmentId)
            ->pluck('id');

        $override = UserRolePermissionOverride::query()
            ->whereIn('user_role_id', $userRoleIds)
            ->where('id', $overrideId)
            ->whereNull('revoked_at')
            ->first();

        if ($override === null) {
            return $this->error('override_not_found', 404);
        }

        $this->revoke->execute(
            override: $override,
            establishmentId: $establishmentId,
            actorId: (string) $request->user()?->getAuthIdentifier(),
        );

        return response()->json(['data' => ['revoked' => true]]);
    }

    private function resolveEstablishmentId(Request $request): ?string
    {
        $attr = $request->attributes->get('current_establishment_id');
        return $attr !== null ? (string) $attr : null;
    }

    private function assertCan(Request $request, PermissionEnum $permission): void
    {
        $user = $request->user();
        if ($user === null) {
            abort(401);
        }
        $establishmentId = $this->resolveEstablishmentId($request);
        if (! $this->checker->can($user, $permission, $establishmentId)) {
            throw new PermissionDeniedException($permission->value);
        }
    }

    private function error(string $code, int $status, ?string $message = null): JsonResponse
    {
        return response()->json([
            'data' => null,
            'errors' => [[
                'code' => $code,
                'message' => $message ?? $code,
            ]],
        ], $status);
    }
}
