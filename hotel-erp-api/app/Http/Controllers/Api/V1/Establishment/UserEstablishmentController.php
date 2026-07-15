<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Establishment\Actions\AttachUserEstablishmentAction;
use App\Domain\Establishment\Actions\DetachUserEstablishmentAction;
use App\Domain\Establishment\Actions\Inputs\AttachUserEstablishmentInput;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Establishment\AttachUserEstablishmentRequest;
use App\Http\Resources\Establishment\UserEstablishmentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;

/**
 * UserEstablishment API — pivot: who belongs to which establishment
 * (and with what role).
 *
 * Attaching is idempotent. Detaching is a soft close (`active=false`,
 * `left_at=now()`) so the audit trail is preserved.
 */
final class UserEstablishmentController extends Controller
{
public function index(Request $request): JsonResponse
    {
        $query = UserEstablishment::query()
            ->when($request->query('role'), fn ($q, $r) => $q->where('role', $r))
            ->when($request->query('active') !== null, fn ($q) => $q->where('active', (bool) $request->query('active')))
            ->when($request->query('department_id'), fn ($q, $did) => $q->where('department_id', $did))
            ->orderByDesc('updated_at');

        return UserEstablishmentResource::collection($query->cursorPaginate(100))->response();
    }

    /**
     * Attach a user to an establishment.
     */
    public function attach(AttachUserEstablishmentRequest $request, AttachUserEstablishmentAction $action): JsonResponse
    {
        Gate::authorize('attach', UserEstablishment::class);

        $input = AttachUserEstablishmentInput::fromRequest(
            $request,
            App::make(\App\Support\Tenancy\Contracts\TenancyContext::class)
        );

        // Cross-check the user is not already attached to a different
        // group (sanity guard for the platform-admin attaching path).
        $establishment = Establishment::findOrFail($input->establishment_id);
        $existingOnOtherGroup = UserEstablishment::query()
            ->where('user_id', $input->user_id)
            ->where('active', true)
            ->whereNull('left_at')
            ->where('establishment_id', '!=', $establishment->id)
            ->exists();

        if ($existingOnOtherGroup) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'USER_ALREADY_ATTACHED',
                    'message' => 'User is already attached to an establishment in a different group.',
                ]],
                'meta' => ['request_id' => $request->headers->get('X-Request-Id')],
            ], 409);
        }

        $membership = $action->execute($input);

        return (new UserEstablishmentResource($membership))->response()->setStatusCode(201);
    }

    /**
     * Detach (soft) a user from an establishment.
     */
    public function detach(Request $request, string $userId, string $establishmentId, DetachUserEstablishmentAction $action): JsonResponse
    {
        Gate::authorize('detach', UserEstablishment::class);

        $actorId = (string) $request->user()?->getAuthIdentifier();
        $membership = $action->execute($userId, $establishmentId, $actorId);

        return (new UserEstablishmentResource($membership))->response();
    }
}
