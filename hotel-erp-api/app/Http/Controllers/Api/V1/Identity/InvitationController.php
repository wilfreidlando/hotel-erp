<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\Inputs\InviteUserInput;
use App\Domain\Identity\Actions\InviteUserAction;
use App\Domain\Identity\Models\UserInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Identity\InviteUserRequest;
use App\Http\Resources\Identity\InvitationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Gate;

/**
 * Invitations API (Module 4).
 *
 *   - GET    /invitations              — list invitations for the
 *     bound establishment (RLS does the filtering).
 *   - POST   /invitations              — invite a new user.
 *   - GET    /invitations/{id}         — show one.
 *   - DELETE /invitations/{id}         — revoke.
 *
 *   The "accept" flow lives on AuthController (public endpoint).
 */
final class InvitationController extends Controller
{
public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', UserInvitation::class);

        $query = UserInvitation::query()
            ->with(['role', 'inviter'])
            ->when($request->query('email'), fn ($q, $e) => $q->where('email', 'ILIKE', "%{$e}%"))
            ->when($request->query('establishment_id'), fn ($q, $id) => $q->where('establishment_id', $id))
            ->when($request->query('pending') !== null, fn ($q) => $q->whereNull('accepted_at')->whereNull('revoked_at'))
            ->orderByDesc('created_at');

        return InvitationResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        $invitation = UserInvitation::query()->with(['role', 'inviter'])->findOrFail($id);

        Gate::authorize('view', $invitation);

        return (new InvitationResource($invitation))->response();
    }

    public function store(InviteUserRequest $request, InviteUserAction $action): JsonResponse
    {
        Gate::authorize('create', UserInvitation::class);

        $input = InviteUserInput::fromRequest($request);
        $invitation = $action->execute($input);

        return (new InvitationResource($invitation->refresh()->load(['role', 'inviter'])))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(string $id, Request $request): JsonResponse
    {
        $invitation = UserInvitation::query()->findOrFail($id);

        Gate::authorize('revoke', $invitation);

        $invitation->update([
            'revoked_at' => now(),
            'revoked_by' => (string) $request->user()?->getAuthIdentifier(),
            'revoked_reason' => $request->input('reason'),
        ]);

        return response()->json(null, 204);
    }
}
