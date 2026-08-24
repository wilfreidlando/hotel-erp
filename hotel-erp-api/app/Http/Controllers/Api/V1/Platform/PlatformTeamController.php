<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Identity\Actions\Inputs\InviteVendorStaffInput;
use App\Domain\Identity\Actions\Inputs\UpdateVendorStaffInput;
use App\Domain\Identity\Actions\VendorStaffAction;
use App\Domain\Identity\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Platform\InviteVendorStaffRequest;
use App\Http\Requests\Api\V1\Platform\UpdateVendorStaffRequest;
use App\Http\Resources\Identity\VendorStaffResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * /api/v1/platform/team — vendor staff management (Sprint 6B-2).
 *
 * SA-É13 (ADR-0037 §3.3) : chaque route est désormais gardée par
 * `require.permission:platform.team.*` (`routes/api.platform.php`),
 * pas par l'ancien middleware `vendor:super_admin` (`EnsureVendorRole`,
 * supprimé — mort, plus aucune route ne le référençait). Les Request
 * classes (`InviteVendorStaffRequest`/`UpdateVendorStaffRequest`)
 * ré-affirment la même permission dans `authorize()`, en défense en
 * profondeur — plus la comparaison figée à `vendor_role === super_admin`
 * qui bloquait un membre détenant `platform.team.*` via un rôle
 * personnalisé.
 */
final class PlatformTeamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $staff = User::query()
            ->where('is_platform_admin', true)
            ->whereNotNull('vendor_role')
            ->orderBy('name')
            ->get();

        return VendorStaffResource::collection($staff)->response();
    }

    public function store(InviteVendorStaffRequest $request, VendorStaffAction $action): JsonResponse
    {
        $input = InviteVendorStaffInput::fromRequest($request);
        $user = $action->invite($input);

        return (new VendorStaffResource($user))->response()->setStatusCode(201);
    }

    public function update(
        UpdateVendorStaffRequest $request,
        string $id,
        VendorStaffAction $action,
    ): JsonResponse {
        $input = UpdateVendorStaffInput::fromRequest($request, $id);
        $user = $action->updateRole($input);

        return (new VendorStaffResource($user))->response();
    }

    public function destroy(string $id, Request $request, VendorStaffAction $action): JsonResponse
    {
        $action->revoke($id, (string) $request->user()->getAuthIdentifier());

        return response()->json(null, 204);
    }
}
