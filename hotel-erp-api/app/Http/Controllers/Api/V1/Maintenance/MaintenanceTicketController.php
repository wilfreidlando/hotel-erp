<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Maintenance;

use App\Domain\Maintenance\Actions\CancelMaintenanceTicketAction;
use App\Domain\Maintenance\Actions\CloseMaintenanceTicketAction;
use App\Domain\Maintenance\Actions\Inputs\CloseMaintenanceTicketInput;
use App\Domain\Maintenance\Actions\Inputs\OpenMaintenanceTicketInput;
use App\Domain\Maintenance\Actions\OpenMaintenanceTicketAction;
use App\Domain\Maintenance\Actions\ResolveMaintenanceTicketAction;
use App\Domain\Maintenance\Actions\StartMaintenanceTicketAction;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Maintenance\CloseMaintenanceTicketRequest;
use App\Http\Requests\Api\V1\Maintenance\OpenMaintenanceTicketRequest;
use App\Http\Resources\MaintenanceTicketResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vol.1 §Module 16 — Maintenance ticket endpoints.
 *
 * State machine (see {@see \App\Domain\Maintenance\Models\MaintenanceTicketStatus::canTransitionTo()}):
 *
 *   OPEN  ─start→  IN_PROGRESS  ─resolve→  RESOLVED  ─close→  CLOSED
 *     ╲           ╲                ╲
 *      ╲cancel     ╲cancel          ╲cancel
 *       ╲           ╲                ╲
 *        ╲           ╲                ╲
 *         → ──── CANCELLED (terminal) ← ──
 *
 *   CLOSED and CANCELLED are terminal (no further transitions).
 */
final class MaintenanceTicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = MaintenanceTicket::query();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($roomId = $request->query('room_id')) {
            $query->where('room_id', $roomId);
        }
        if ($priority = $request->query('priority')) {
            $query->where('priority', $priority);
        }

        $perPage = (int) $request->query('per_page', '25');
        $perPage = max(1, min($perPage, 100));

        $tickets = $query->orderByDesc('opened_at')->paginate($perPage);

        return MaintenanceTicketResource::collection($tickets)->response();
    }

    public function show(string $id): JsonResponse
    {
        $ticket = MaintenanceTicket::findOrFail($id);
        return (new MaintenanceTicketResource($ticket))->response();
    }

    public function store(OpenMaintenanceTicketRequest $request, OpenMaintenanceTicketAction $action): JsonResponse
    {
        $input = OpenMaintenanceTicketInput::fromRequest($request);
        $ticket = $action->execute($input);

        return (new MaintenanceTicketResource($ticket))
            ->response()
            ->setStatusCode(201);
    }

    public function close(
        CloseMaintenanceTicketRequest $request,
        string $id,
        CloseMaintenanceTicketAction $action,
    ): JsonResponse {
        $ticket = MaintenanceTicket::findOrFail($id);
        $input = CloseMaintenanceTicketInput::fromRequest($request);
        $closed = $action->execute($ticket, $input);

        return (new MaintenanceTicketResource($closed))->response();
    }

    /**
     * POST /api/v1/maintenance-tickets/{id}/start
     * OPEN → IN_PROGRESS. Allowed only from OPEN.
     */
    public function start(
        string $id,
        Request $request,
        StartMaintenanceTicketAction $action,
    ): JsonResponse {
        $ticket = MaintenanceTicket::findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $updated = $action->execute($ticket, $actorId);

        return (new MaintenanceTicketResource($updated))->response();
    }

    /**
     * POST /api/v1/maintenance-tickets/{id}/resolve
     * IN_PROGRESS → RESOLVED. Stamps `resolved_at`.
     */
    public function resolve(
        string $id,
        Request $request,
        ResolveMaintenanceTicketAction $action,
    ): JsonResponse {
        $ticket = MaintenanceTicket::findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $note = $request->input('resolution_note');
        $partsUsed = $request->input('parts_used', []);
        $updated = $action->execute(
            $ticket,
            $actorId,
            is_string($note) ? $note : null,
            is_array($partsUsed) ? $partsUsed : [],
        );

        return (new MaintenanceTicketResource($updated))->response();
    }

    /**
     * POST /api/v1/maintenance-tickets/{id}/cancel
     * Any non-terminal → CANCELLED. Optionally accepts `{ reason }`.
     */
    public function cancel(
        string $id,
        Request $request,
        CancelMaintenanceTicketAction $action,
    ): JsonResponse {
        $ticket = MaintenanceTicket::findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $reason = $request->input('reason');
        $updated = $action->execute($ticket, $actorId, is_string($reason) ? $reason : null);

        return (new MaintenanceTicketResource($updated))->response();
    }
}

