<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Establishment\Actions\IssuePowerSyncTokenAction;
use App\Domain\Establishment\Actions\RegisterTerminalAction;
use App\Domain\Establishment\Actions\Inputs\RegisterTerminalInput;
use App\Domain\Establishment\Actions\RevokeTerminalAction;
use App\Domain\Establishment\Models\Terminal;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Establishment\RegisterTerminalRequest;
use App\Http\Resources\TerminalResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Carbon;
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

    /**
     * Sprint B4 — GET /terminals/{id}/state — live terminal snapshot.
     *
     * Returns the data the reception / maintenance terminal needs to
     * render its home screen:
     *  - establishment summary (name, room count)
     *  - rooms-by-status counts (occupancy snapshot)
     *  - today's expected check-ins (sorted by arrival)
     *  - today's expected check-outs
     *  - currently in-house reservations (CHECKED_IN)
     *  - alerts (open maintenance tickets past SLA, folios > 0 balance
     *    past expected check-out, etc.)
     *
     * Designed to be polled every 5 s by the terminal UI. Cached
     * client-side via TanStack Query (staleTime: 30 s).
     */
    public function state(string $id): JsonResponse
    {
        $terminal = Terminal::query()->findOrFail($id);
        Gate::authorize('view', $terminal);

        $establishmentId = $terminal->establishment_id;
        $today = Carbon::today()->toDateString();

        // Room occupancy snapshot — one COUNT query per status.
        $roomCount = Room::query()->where('establishment_id', $establishmentId)->count();
        $roomsByStatus = Room::query()
            ->where('establishment_id', $establishmentId)
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        // Today's arrivals — CONFIRMED or GUARANTEED with check-in today.
        $arrivals = Reservation::query()
            ->where('establishment_id', $establishmentId)
            ->whereDate('check_in_date', $today)
            ->whereIn('status', [
                ReservationStatus::CONFIRMED->value,
                ReservationStatus::GUARANTEED->value,
            ])
            ->with('guest')
            ->orderBy('check_in_date')
            ->limit(20)
            ->get()
            ->map(fn (Reservation $r) => [
                'id' => $r->id,
                'reference' => $r->reference,
                'guest_name' => $r->guest_full_name,
                'check_in_date' => $r->check_in_date->toDateString(),
                'status' => $r->status->value,
                'nights' => $r->nights,
                'vip' => false, // TODO: derive from guest.vip_status
            ])
            ->all();

        // Today's departures — CHECKED_IN with check-out today.
        $departures = Reservation::query()
            ->where('establishment_id', $establishmentId)
            ->whereDate('check_out_date', $today)
            ->where('status', ReservationStatus::CHECKED_IN->value)
            ->with('guest')
            ->orderBy('check_out_date')
            ->limit(20)
            ->get()
            ->map(fn (Reservation $r) => [
                'id' => $r->id,
                'reference' => $r->reference,
                'guest_name' => $r->guest_full_name,
                'check_out_date' => $r->check_out_date->toDateString(),
                'nights' => $r->nights,
            ])
            ->all();

        // In-house — currently CHECKED_IN.
        $inHouse = Reservation::query()
            ->where('establishment_id', $establishmentId)
            ->where('status', ReservationStatus::CHECKED_IN->value)
            ->count();

        $isOnline = $terminal->last_seen_at
            && $terminal->last_seen_at->gt(Carbon::now()->subMinutes(5));

        return response()->json([
            'data' => [
                'terminal' => [
                    'id' => $terminal->id,
                    'name' => $terminal->name,
                    'type' => $terminal->type,
                    'is_online' => $isOnline,
                    'last_seen_at' => $terminal->last_seen_at?->toIso8601String(),
                ],
                'establishment' => [
                    'id' => $establishmentId,
                    'room_count' => $roomCount,
                    'rooms_by_status' => $roomsByStatus,
                ],
                'today' => [
                    'date' => $today,
                    'arrivals' => $arrivals,
                    'departures' => $departures,
                    'arrivals_count' => count($arrivals),
                    'departures_count' => count($departures),
                ],
                'in_house' => $inHouse,
            ],
            'meta' => [
                'request_id' => request()->headers->get('X-Request-Id', (string) \Illuminate\Support\Str::ulid()),
                'server_time' => Carbon::now()->toIso8601String(),
            ],
        ]);
    }
}
