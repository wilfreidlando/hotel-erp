<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Support;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\Actions\CreateSupportTicketAction;
use App\Domain\Support\Actions\Inputs\CreateSupportTicketInput;
use App\Domain\Support\Actions\Inputs\ReplySupportTicketInput;
use App\Domain\Support\Actions\ReplySupportTicketAction;
use App\Domain\Support\Models\SupportTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Support\CreateSupportTicketRequest;
use App\Http\Requests\Api\V1\Support\ReplySupportTicketRequest;
use App\Http\Resources\Support\SupportTicketResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Customer-facing support API (Sprint 6B-3 — /api/v1/support/*).
 *
 * Scoped by the regular `ScopeToCurrentEstablishment` middleware:
 *   - The customer sees only the tickets of the current
 *     establishment.
 *   - The customer can only create tickets for the current
 *     establishment (or, if they're a group_admin, for the group).
 */
final class SupportTicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tickets = SupportTicket::query()
            ->with(['createdBy'])
            ->when(
                $request->query('status'),
                fn ($q, $s) => $q->where('status', $s),
            )
            ->orderByDesc('last_message_at')
            ->cursorPaginate(50);

        return SupportTicketResource::collection($tickets)->response();
    }

    public function show(string $id): JsonResponse
    {
        $ticket = SupportTicket::query()
            ->with(['createdBy', 'messages' => fn ($q) => $q->orderBy('created_at')])
            ->findOrFail($id);
        Gate::authorize('view', $ticket);

        return (new SupportTicketResource($ticket))->response();
    }

    public function store(
        CreateSupportTicketRequest $request,
        CreateSupportTicketAction $action,
    ): JsonResponse {
        $input = CreateSupportTicketInput::fromRequest($request);
        $ticket = $action->execute($input);

        return (new SupportTicketResource($ticket->load('createdBy', 'messages')))
            ->response()
            ->setStatusCode(201);
    }

    public function reply(
        string $id,
        ReplySupportTicketRequest $request,
        ReplySupportTicketAction $action,
    ): JsonResponse {
        $input = ReplySupportTicketInput::fromRequest($request, $id);
        $message = $action->execute($input);

        return response()->json([
            'data' => [
                'id' => $message->id,
                'ticket_id' => $message->ticket_id,
                'body' => $message->body,
                'is_internal_note' => $message->is_internal_note,
                'author_kind' => $message->author_kind?->value,
                'created_at' => $message->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}
