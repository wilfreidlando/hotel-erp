<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Establishment\Actions\GetGroupDashboardAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Establishment\GroupDashboardResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Group-level dashboard endpoint (Sprint "Chain Dashboard").
 *
 * The route is mounted OUTSIDE the tenant-scope middleware group
 * (`ScopeToCurrentEstablishment`) because it's a group-level
 * operation — the establishment context is irrelevant. We still
 * require the user to be a member of the group (authorization).
 */
final class GroupDashboardController extends Controller
{
    public function show(
        string $id,
        Request $request,
        GetGroupDashboardAction $action,
    ): JsonResponse {
        $user = $request->user();
        $isMember = $user->establishments()
            ->wherePivot('active', true)
            ->whereNull('establishments.deleted_at')
            ->where('establishments.group_id', $id)
            ->exists();
        abort_unless($isMember, 403, "Vous n'avez pas accès à ce groupe.");

        $data = $action->execute($id);
        return (new GroupDashboardResource($data))->response();
    }
}
