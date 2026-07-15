<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\Inputs\RevokeSessionInput;
use App\Domain\Identity\Actions\RevokeSessionAction;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserSession;
use App\Http\Controllers\Controller;
use App\Http\Resources\Identity\SessionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

/**
 * Sessions API (Module 4 — active sessions + revoke).
 *
 *   - GET    /sessions              — list the current user's
 *     active sessions.
 *   - DELETE /sessions/{id}         — revoke a specific session.
 *   - POST   /sessions/revoke-others — revoke all sessions except
 *     the current one.
 */
final class SessionController extends Controller
{
public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $sessions = UserSession::query()
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity_at')
            ->cursorPaginate(50);

        return SessionResource::collection($sessions)->response();
    }

    public function destroy(string $id, Request $request, RevokeSessionAction $action): JsonResponse
    {
        $user = $request->user();
        $session = UserSession::query()->findOrFail($id);

        if ($session->user_id !== $user->id && ! $user->isPlatformAdmin()) {
            abort(403, 'Cannot revoke another user\'s session.');
        }

        $action->execute(new RevokeSessionInput(
            session_id: (string) $session->id,
            actor_id: (string) $user->getAuthIdentifier(),
            reason: $request->input('reason') ?? 'user_revoked',
        ));

        return response()->json(null, 204);
    }

    public function revokeOthers(Request $request, \App\Domain\Identity\Actions\LogoutAction $action): JsonResponse
    {
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()?->id;

        $count = $action->execute(new \App\Domain\Identity\Actions\Inputs\LogoutInput(
            user_id: (string) $user->id,
            session_id: $currentTokenId !== null ? (string) $currentTokenId : null,
            revoke_all_sessions: true,
            actor_id: (string) $user->id,
            reason: 'revoke_others',
        ));

        return response()->json(['data' => ['revoked' => $count]]);
    }
}
