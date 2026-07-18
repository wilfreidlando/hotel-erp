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
 * Every route in this controller is gated by `vendor:super_admin`
 * (see {@see \App\Http\Middleware\EnsureVendorRole}). The middleware
 * ALREADY enforces that the caller is a platform admin with the
 * super_admin role; the actions and request classes add a second
 * layer of authorization as defense in depth.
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
