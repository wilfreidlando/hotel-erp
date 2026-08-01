<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Complaint;

use App\Domain\Complaint\Enums\ComplaintSeverity;
use App\Domain\Complaint\Enums\ComplaintStatus;
use App\Domain\Complaint\Models\Complaint;
use App\Http\Controllers\Controller;
use App\Http\Resources\ComplaintResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * M28 — Réclamations controller.
 *
 *   GET /complaints?status=OPEN&severity=CRITICAL
 *   POST /complaints        (open a new complaint)
 *   PATCH /complaints/{id}/status   (state transition)
 *   POST /complaints/{id}/assign  (assign to a manager)
 *   POST /complaints/{id}/resolve (mark RESOLVED + notes)
 */
final class ComplaintController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $complaints = Complaint::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('severity'), fn ($q, $s) => $q->where('severity', $s))
            ->when(
                $request->query('overdue'),
                fn ($q) => $q->where('sla_deadline_at', '<', now())->where('status', '!=', 'CLOSED'),
            )
            ->orderByDesc('sla_deadline_at')
            ->get();
        return ComplaintResource::collection($complaints)->response();
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'establishment_id' => ['required', 'uuid'],
            'guest_id' => ['required', 'uuid'],
            'reservation_id' => ['nullable', 'uuid'],
            'category' => ['required', 'string', 'max:64'],
            'severity' => ['required', 'string'],
            'description' => ['required', 'string'],
            'assigned_to_user_id' => ['nullable', 'uuid'],
        ]);

        $severity = ComplaintSeverity::from($validated['severity']);
        $slaDeadline = now()->addHours($severity->slaHours());

        $complaint = Complaint::create([
            ...$validated,
            'severity' => $severity->value,
            'status' => ComplaintStatus::OPEN->value,
            'sla_deadline_at' => $slaDeadline,
        ]);

        return (new ComplaintResource($complaint))->response();
    }

    public function transition(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string'],
            'resolution_notes' => ['nullable', 'string'],
        ]);

        $complaint = Complaint::findOrFail($id);
        $target = ComplaintStatus::from($validated['status']);
        try {
            $complaint->transitionTo($target);
        } catch (RuntimeException $e) {
            return response()->json(['errors' => [['code' => 'INVALID_TRANSITION', 'message' => $e->getMessage()]]], 422);
        }
        if ($target === ComplaintStatus::RESOLVED && isset($validated['resolution_notes'])) {
            $complaint->update(['resolution_notes' => $validated['resolution_notes']]);
        }
        return (new ComplaintResource($complaint->fresh()))->response();
    }

    public function assign(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'assigned_to_user_id' => ['required', 'uuid'],
        ]);
        $complaint = Complaint::findOrFail($id);
        $complaint->update([
            'assigned_to_user_id' => $validated['assigned_to_user_id'],
            'status' => ComplaintStatus::INVESTIGATING->value,
        ]);
        return (new ComplaintResource($complaint->fresh()))->response();
    }

    public function resolve(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'resolution_notes' => ['required', 'string', 'max:2048'],
        ]);
        $complaint = Complaint::findOrFail($id);
        $complaint->transitionTo(ComplaintStatus::RESOLVED);
        $complaint->update(['resolution_notes' => $validated['resolution_notes']]);
        return (new ComplaintResource($complaint->fresh()))->response();
    }
}