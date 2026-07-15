<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Maintenance;

use App\Domain\Maintenance\Actions\CloseMaintenanceTicketAction;
use App\Domain\Maintenance\Actions\Inputs\CloseMaintenanceTicketInput;
use App\Domain\Maintenance\Actions\Inputs\OpenMaintenanceTicketInput;
use App\Domain\Maintenance\Actions\OpenMaintenanceTicketAction;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Maintenance\CloseMaintenanceTicketRequest;
use App\Http\Requests\Api\V1\Maintenance\OpenMaintenanceTicketRequest;
use App\Http\Resources\MaintenanceTicketResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vol.1 §Module 16 — Maintenance ticket endpoints.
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
}
