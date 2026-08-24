<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Support\Actions\ChangeSupportTicketStatusAction;
use App\Domain\Support\Actions\Inputs\ReplySupportTicketInput;
use App\Domain\Support\Actions\ReplySupportTicketAction;
use App\Domain\Support\Enums\SupportTicketStatus;
use App\Domain\Support\Models\SupportMessage;
use App\Domain\Support\Models\SupportTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Support\ChangeSupportTicketStatusRequest;
use App\Http\Requests\Api\V1\Support\ReplySupportTicketRequest;
use App\Http\Resources\Support\SupportMessageResource;
use App\Http\Resources\Support\SupportTicketResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vendor-side support console (Sprint 6B-3 — /api/v1/platform/support/*).
 *
 * Chantier 26 : le docblock citait un middleware `vendor:*`
 * (`EnsureVendorRole`) déjà retiré — les routes sont gardées par
 * `require.permission:platform.support.ticket.*` (`routes/api.platform.php`).
 * The vendor team can list every ticket across all tenants, view,
 * reply (including internal notes) and change status.
 */
final class PlatformSupportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // SupportTicket utilise BelongsToTenant (global scope
        // establishment_id). En contexte plateforme cross-tenant,
        // on bypasse le scope pour voir tous les tickets.
        $tickets = SupportTicket::withoutTenancy()
            ->with(['createdBy', 'group'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('priority'), fn ($q, $p) => $q->where('priority', $p))
            ->when($request->query('group_id'), fn ($q, $g) => $q->where('group_id', $g))
            ->when(
                $request->query('sla_breached'),
                fn ($q) => $q->whereNull('first_response_at')->where('created_at', '<', now()->subDay()),
            )
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderByDesc('last_message_at')
            ->cursorPaginate(50);

        return SupportTicketResource::collection($tickets)->response();
    }

    public function show(string $id): JsonResponse
    {
        // SupportTicket utilise BelongsToTenant (global scope
        // establishment_id). En contexte plateforme, on est cross-tenant :
        // on bypasse le scope pour que findOrFail voie le ticket.
        $ticket = SupportTicket::withoutTenancy()
            ->with(['createdBy', 'group', 'establishment', 'messages' => fn ($q) => $q->orderBy('created_at')])
            ->findOrFail($id);

        return (new SupportTicketResource($ticket))->response();
    }

    public function reply(
        string $id,
        ReplySupportTicketRequest $request,
        ReplySupportTicketAction $action,
    ): JsonResponse {
        $input = ReplySupportTicketInput::fromRequest($request, $id);
        $message = $action->execute($input);

        return (new SupportMessageResource($message))->response()->setStatusCode(201);
    }

    public function changeStatus(
        string $id,
        ChangeSupportTicketStatusRequest $request,
        ChangeSupportTicketStatusAction $action,
    ): JsonResponse {
        $newStatus = SupportTicketStatus::from((string) $request->validated('status'));
        $ticket = $action->execute(
            ticketId: $id,
            newStatus: $newStatus,
            actorId: (string) $request->user()->getAuthIdentifier(),
        );

        return (new SupportTicketResource($ticket))->response();
    }
}
