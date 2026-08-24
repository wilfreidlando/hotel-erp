<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Identity\Actions\CreateCustomRoleAction;
use App\Domain\Identity\Actions\DeleteCustomRoleAction;
use App\Domain\Identity\Actions\ForkOrEditSystemRoleAction;
use App\Domain\Identity\Actions\Inputs\CreateCustomRoleInput;
use App\Domain\Identity\Actions\Inputs\UpdateRolePermissionsInput;
use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Services\PermissionChecker;
use App\Http\Controllers\Controller;
use App\Http\Exceptions\PermissionDeniedException;
use App\Http\Requests\Api\V1\Identity\Rbac\CreateRoleRequest;
use App\Http\Requests\Api\V1\Identity\Rbac\UpdateRolePermissionsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Gestion des rôles au périmètre établissement.
 *
 * ADR-0032 — Catalogue fermé (D-021) MAIS rôles custom autorisés
 * dans la limite du périmètre établissement (max 50).
 *
 * Toutes les opérations passent par les Actions du domaine
 * (`CreateCustomRoleAction`, `UpdateRolePermissionsAction`,
 * `DeleteCustomRoleAction`). Le contrôleur ne fait que :
 *   1. Vérifier le périmètre + la permission.
 *   2. Construire l'Input depuis la Request.
 *   3. Appeler l'Action.
 *   4. Renvoyer la réponse.
 *
 * Endpoints exposés (sous /api/v1/establishment/...) :
 *   GET    /roles                       : liste (catalogue + customs)
 *   GET    /roles/{id}                  : détail avec permissions
 *   POST   /roles                       : crée un rôle custom
 *   PATCH  /roles/{id}/permissions      : retire des permissions
 *   DELETE /roles/{id}                  : supprime un rôle custom
 */
final class EstablishmentRoleController extends Controller
{
    public function __construct(
        private readonly PermissionChecker $checker,
        private readonly CreateCustomRoleAction $createRole,
        private readonly ForkOrEditSystemRoleAction $updatePermissions,
        private readonly DeleteCustomRoleAction $deleteRole,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $establishmentId = $this->resolveEstablishmentId($request);
        if ($establishmentId === null) {
            return $this->error('establishment_context_missing', 403);
        }

        // Catalogue (is_custom = false, owner_establishment_id IS NULL),
        // sauf un rôle catalogue déjà forké pour cet établissement —
        // le fork (même nom affiché) le remplace dans la liste
        // (ADR-0059 §3.4 : jamais les deux en double) — + customs de
        // cet établissement (owner_establishment_id = X).
        $roles = Role::query()
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->where(function ($q) use ($establishmentId) {
                $q->where(function ($q2) use ($establishmentId) {
                    $q2->where('is_custom', false)
                        ->whereNull('owner_establishment_id')
                        ->whereNotExists(function ($sub) use ($establishmentId) {
                            $sub->selectRaw('1')
                                ->from('roles as forks')
                                ->whereColumn('forks.forked_from_role_id', 'roles.id')
                                ->where('forks.owner_establishment_id', $establishmentId);
                        });
                })->orWhere('owner_establishment_id', $establishmentId);
            })
            ->withCount('permissions')
            ->with('permissions:id') // Chantier 26 : évite le N+1 côté front (un GET par rôle)
            ->orderBy('is_custom')
            ->orderBy('priority', 'desc')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $roles]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $establishmentId = $this->resolveEstablishmentId($request);
        if ($establishmentId === null) {
            return $this->error('establishment_context_missing', 403);
        }

        $role = $this->findRoleInEstablishment($id, $establishmentId);
        if ($role === null) {
            return $this->error('role_not_found', 404);
        }

        $role->load('permissions');

        return response()->json([
            'data' => [
                'role' => $role,
                'permissions' => $role->permissions,
            ],
        ]);
    }

    public function store(CreateRoleRequest $request): JsonResponse
    {
        $establishmentId = $this->resolveEstablishmentId($request);
        if ($establishmentId === null) {
            return $this->error('establishment_context_missing', 403);
        }

        $this->assertCan($request, PermissionEnum::ESTABLISHMENT_ROLE_CREATE);

        $input = CreateCustomRoleInput::fromRequest($request);
        $role = $this->createRole->execute($input);

        return response()->json(['data' => $role->load('permissions')], 201);
    }

    public function updatePermissions(
        UpdateRolePermissionsRequest $request,
        string $id,
    ): JsonResponse {
        $establishmentId = $this->resolveEstablishmentId($request);
        if ($establishmentId === null) {
            return $this->error('establishment_context_missing', 403);
        }

        $this->assertCan($request, PermissionEnum::ESTABLISHMENT_ROLE_UPDATE);

        $input = UpdateRolePermissionsInput::fromRequest($request);
        $role = $this->updatePermissions->execute($input);

        return response()->json(['data' => $role]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $establishmentId = $this->resolveEstablishmentId($request);
        if ($establishmentId === null) {
            return $this->error('establishment_context_missing', 403);
        }

        $this->assertCan($request, PermissionEnum::ESTABLISHMENT_ROLE_DELETE);

        $role = $this->findRoleInEstablishment($id, $establishmentId);
        if ($role === null) {
            return $this->error('role_not_found', 404);
        }

        $this->deleteRole->execute(
            role: $role,
            actorId: (string) $request->user()?->getAuthIdentifier(),
        );

        return response()->json(['data' => ['deleted' => true]]);
    }

    private function findRoleInEstablishment(string $id, string $establishmentId): ?Role
    {
        return Role::query()
            ->where('id', $id)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->where(function ($q) use ($establishmentId) {
                $q->where(function ($q2) {
                    $q2->where('is_custom', false)->whereNull('owner_establishment_id');
                })->orWhere('owner_establishment_id', $establishmentId);
            })
            ->first();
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
