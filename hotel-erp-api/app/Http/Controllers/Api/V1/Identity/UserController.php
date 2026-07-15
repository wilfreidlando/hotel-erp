<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\CreateUserAction;
use App\Domain\Identity\Actions\DeleteUserAction;
use App\Domain\Identity\Actions\Inputs\ChangePasswordInput;
use App\Domain\Identity\Actions\Inputs\CreateUserInput;
use App\Domain\Identity\Actions\Inputs\DeleteUserInput;
use App\Domain\Identity\Actions\Inputs\UpdateUserInput;
use App\Domain\Identity\Actions\ChangePasswordAction;
use App\Domain\Identity\Actions\UpdateUserAction;
use App\Domain\Identity\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Identity\ChangePasswordRequest;
use App\Http\Requests\Api\V1\Identity\CreateUserRequest;
use App\Http\Requests\Api\V1\Identity\UpdateUserRequest;
use App\Http\Resources\Identity\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Gate;

/**
 * Users API (Module 4 — CRUD + password reset).
 *
 * Thin controller. Pattern: FormRequest → Input DTO → Action → Resource.
 */
final class UserController extends Controller
{
public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query()
            ->with(['userRoles.role', 'establishments'])
            ->when($request->query('email'), fn ($q, $e) => $q->where('email', 'ILIKE', "%{$e}%"))
            ->when($request->query('is_platform_admin') !== null, fn ($q) => $q->where('is_platform_admin', (bool) $request->query('is_platform_admin')))
            ->orderBy('name');

        return UserResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        $user = User::query()
            ->with(['userRoles.role', 'establishments'])
            ->findOrFail($id);

        Gate::authorize('view', $user);

        return (new UserResource($user))->response();
    }

    public function store(CreateUserRequest $request, CreateUserAction $action): JsonResponse
    {
        Gate::authorize('create', User::class);

        $input = CreateUserInput::fromRequest($request);
        $user = $action->execute($input);

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, string $id, UpdateUserAction $action): JsonResponse
    {
        $user = User::query()->findOrFail($id);

        Gate::authorize('update', $user);

        $input = UpdateUserInput::fromRequest($request);
        $result = $action->execute($user, $input);

        return (new UserResource($result['user']))->response();
    }

    public function destroy(string $id, Request $request, DeleteUserAction $action): JsonResponse
    {
        $user = User::query()->findOrFail($id);

        Gate::authorize('delete', $user);

        $action->execute(new DeleteUserInput(
            user_id: (string) $user->id,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            hard_delete: $request->boolean('hard_delete'),
        ));

        return response()->json(null, 204);
    }

    public function changePassword(
        ChangePasswordRequest $request,
        string $id,
        ChangePasswordAction $action,
    ): JsonResponse {
        $user = User::query()->findOrFail($id);

        Gate::authorize('resetPassword', $user);

        $input = ChangePasswordInput::fromRequest($request, $id);
        $action->execute($input);

        return response()->json(['data' => ['changed' => true]]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing(['userRoles.role', 'establishments']);

        return (new UserResource($user))->response();
    }
}
