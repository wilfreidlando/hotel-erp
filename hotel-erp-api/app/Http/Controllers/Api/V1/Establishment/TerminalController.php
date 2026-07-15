<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Establishment\Actions\IssuePowerSyncTokenAction;
use App\Domain\Establishment\Actions\RegisterTerminalAction;
use App\Domain\Establishment\Actions\Inputs\RegisterTerminalInput;
use App\Domain\Establishment\Actions\RevokeTerminalAction;
use App\Domain\Establishment\Models\Terminal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Establishment\RegisterTerminalRequest;
use App\Http\Resources\TerminalResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;

/**
 * Terminals API — device enrollment, lifecycle, and PowerSync auth.
 *
 * Each terminal holds a Sanctum token and a PowerSync identity.
 * Revoking a terminal revokes both. The full CRUD is exposed here;
 * `IssuePowerSyncTokenAction` powers the offline-first sync flow.
 */
final class TerminalController extends Controller
{
public function index(Request $request): JsonResponse
    {
        $query = Terminal::query()
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('department_id'), fn ($q, $did) => $q->where('department_id', $did))
            ->orderByDesc('last_seen_at')
            ->orderBy('name');

        return TerminalResource::collection($query->cursorPaginate(100))->response();
    }

    public function show(string $id): JsonResponse
    {
        $terminal = Terminal::findOrFail($id);

        Gate::authorize('view', $terminal);

        return (new TerminalResource($terminal))->response();
    }

    /**
     * Register a new terminal.
     */
    public function register(RegisterTerminalRequest $request, RegisterTerminalAction $action): JsonResponse
    {
        Gate::authorize('create', Terminal::class);

        $input = RegisterTerminalInput::fromRequest(
            $request,
            App::make(\App\Support\Tenancy\Contracts\TenancyContext::class)
        );

        $terminal = $action->execute($input);

        return (new TerminalResource($terminal))->response()->setStatusCode(201);
    }

    /**
     * Revoke a terminal: status = revoked, Sanctum token invalidated,
     * PowerSync bucket dropped, TerminalRevoked event emitted.
     *
     * Idempotent.
     */
    public function revoke(Request $request, string $id, RevokeTerminalAction $action): JsonResponse
    {
        $terminal = Terminal::findOrFail($id);
        Gate::authorize('revoke', $terminal);

        $reason = (string) $request->input('reason', 'manual revocation');
        $actorId = (string) ($request->user()?->getAuthIdentifier() ?? '');

        $revoked = $action->execute($terminal, $reason, $actorId);

        return (new TerminalResource($revoked->refresh()))->response();
    }

    /**
     * Issue a short-lived PowerSync JWT for a terminal.
     */
    public function issueToken(string $id, IssuePowerSyncTokenAction $action): JsonResponse
    {
        $terminal = Terminal::findOrFail($id);
        Gate::authorize('view', $terminal);

        $payload = $action->execute($terminal);

        return response()->json([
            'data' => $payload,
            'meta' => [
                'request_id' => request()->headers->get('X-Request-Id'),
            ],
        ]);
    }

    /**
     * Mark a terminal as decommissioned (end-of-life, keep for audit).
     */
    public function decommission(Request $request, string $id): JsonResponse
    {
        $terminal = Terminal::findOrFail($id);
        Gate::authorize('update', $terminal);

        $terminal->update([
            'status' => Terminal::STATUS_DECOMMISSIONED,
            'revoked_at' => now(),
            'revoked_by' => (string) $request->user()?->getAuthIdentifier(),
            'revocation_reason' => (string) $request->input('reason', 'decommissioned'),
        ]);

        return (new TerminalResource($terminal->refresh()))->response();
    }
}
