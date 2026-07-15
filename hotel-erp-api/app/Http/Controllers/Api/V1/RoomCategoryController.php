<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Room\Models\Room;
use App\Domain\RoomCategory\Actions\ChangeRoomCategoryAction;
use App\Domain\RoomCategory\Actions\CreateCategoryAction;
use App\Domain\RoomCategory\Actions\CreateUpgradeRuleAction;
use App\Domain\RoomCategory\Actions\DeleteCategoryAction;
use App\Domain\RoomCategory\Actions\GetCategoriesAction;
use App\Domain\RoomCategory\Actions\Inputs\ChangeRoomCategoryInput;
use App\Domain\RoomCategory\Actions\Inputs\CreateCategoryInput;
use App\Domain\RoomCategory\Actions\Inputs\CreateUpgradeRuleInput;
use App\Domain\RoomCategory\Actions\Inputs\UpdateCategoryInput;
use App\Domain\RoomCategory\Actions\UpdateCategoryAction;
use App\Domain\RoomCategory\Models\CategoryUpgradeRule;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RoomCategory\ChangeRoomCategoryRequest;
use App\Http\Requests\Api\V1\RoomCategory\CreateRoomCategoryRequest;
use App\Http\Requests\Api\V1\RoomCategory\CreateUpgradeRuleRequest;
use App\Http\Requests\Api\V1\RoomCategory\UpdateRoomCategoryRequest;
use App\Http\Resources\Room\RoomResource;
use App\Http\Resources\RoomCategory\RoomCategoryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Room category CRUD — thin controller, all logic in Actions.
 */
final class RoomCategoryController extends Controller
{
public function index(Request $request, GetCategoriesAction $action): JsonResponse
    {
        $status = $request->query('status');
        $perPage = (int) $request->query('per_page', 20);

        $paginator = $action->execute($status, min($perPage, 100));

        return RoomCategoryResource::collection($paginator)->response();
    }

    public function show(string $id): JsonResponse
    {
        $category = RoomCategory::with(['equipment', 'photos'])->findOrFail($id);

        return (new RoomCategoryResource($category))->response();
    }

    public function store(CreateRoomCategoryRequest $request, CreateCategoryAction $action): JsonResponse
    {
        $input = CreateCategoryInput::fromRequest($request);
        $category = $action->execute($input);

        return (new RoomCategoryResource($category->load(['equipment', 'photos'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateRoomCategoryRequest $request, string $id, UpdateCategoryAction $action): JsonResponse
    {
        $category = RoomCategory::findOrFail($id);
        $input = UpdateCategoryInput::fromRequest($request);
        $updated = $action->execute($category, $input);

        return (new RoomCategoryResource($updated->load(['equipment', 'photos'])))->response();
    }

    public function destroy(Request $request, string $id, DeleteCategoryAction $action): JsonResponse
    {
        $category = RoomCategory::findOrFail($id);
        $action->execute($category, (string) $request->user()?->getAuthIdentifier());

        return response()->json(null, 204);
    }

    // ─── Room ↔ Category assignment (Vol.1 §Module 3) ──────────────────

    /**
     * POST /api/v1/room-categories/change-room
     * Moves a room from one category to another, preserving the
     * rate history (Vol.1 Règle de gestion).
     */
    public function changeRoomCategory(
        ChangeRoomCategoryRequest $request,
        ChangeRoomCategoryAction $action,
    ): JsonResponse {
        $input = ChangeRoomCategoryInput::fromRequest($request);
        $room = $action->execute($input);

        return (new RoomResource($room->load('category')))->response();
    }

    // ─── Upgrade rules (Vol.1 §Module 3) ─────────────────────────────────

    /**
     * GET /api/v1/room-categories/{id}/upgrade-rules
     */
    public function listUpgradeRules(string $id): JsonResponse
    {
        $rules = CategoryUpgradeRule::query()
            ->where('from_category_id', $id)
            ->with('toCategory')
            ->orderByDesc('priority')
            ->get();
        return response()->json(['data' => $rules]);
    }

    /**
     * POST /api/v1/room-categories/{id}/upgrade-rules
     */
    public function createUpgradeRule(
        CreateUpgradeRuleRequest $request,
        string $id,
        CreateUpgradeRuleAction $action,
    ): JsonResponse {
        $request->merge(['from_category_id' => $id]);
        $input = CreateUpgradeRuleInput::fromRequest($request);
        $rule = $action->execute($input);

        return response()->json(['data' => $rule], 201);
    }

    /**
     * DELETE /api/v1/room-categories/upgrade-rules/{rule_id}
     */
    public function deleteUpgradeRule(string $ruleId): JsonResponse
    {
        $rule = CategoryUpgradeRule::findOrFail($ruleId);
        $rule->delete();
        return response()->json(null, 204);
    }
}
