<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Establishment\Actions\ActivateEstablishmentAction;
use App\Domain\Establishment\Actions\PauseEstablishmentAction;
use App\Domain\Establishment\Models\Establishment;
use App\Http\Controllers\Controller;
use App\Http\Resources\Group\EstablishmentSetupResource;
use App\Http\Responses\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Chantier 16 — Vague 3 (UI premium).
 *
 * API de la page « Mise en exploitation ». Trois endpoints :
 *
 *  - GET  /establishment/{id}/setup    — vue agrégée établissement + checklist
 *  - POST /establishment/{id}/activate — bascule draft|paused → active
 *  - POST /establishment/{id}/pause    — bascule active → paused (motif + date)
 *
 * Référence : ADR-0043 §3.3.
 */
final class EstablishmentSetupController extends Controller
{
    public function show(
        string $id,
        Request $request,
        EstablishmentSetupResource $resource,
    ): JsonResponse {
        $establishment = Establishment::query()->findOrFail($id);

        $view = $resource->build($establishment);

        return response()->json([
            'data' => $view,
            'meta' => [
                'request_id' => $request->headers->get(
                    'X-Request-Id',
                    (string) \Illuminate\Support\Str::ulid(),
                ),
                'fetched_at' => now()->toIso8601String(),
            ],
        ]);
    }

    public function activate(
        string $id,
        Request $request,
        ActivateEstablishmentAction $action,
    ): JsonResponse {
        $establishment = Establishment::query()->findOrFail($id);

        try {
            $activated = $action->execute(
                establishment: $establishment,
                actorId: (string) $request->user()?->getAuthIdentifier(),
            );
        } catch (\App\Domain\Establishment\Exceptions\EstablishmentNotReadyException $e) {
            throw ValidationException::withMessages([
                'establishment' => [$e->getMessage()],
            ])->status(422);
        }

        return response()->json([
            'data' => [
                'id' => $activated->id,
                'status' => $activated->status,
            ],
        ]);
    }

    public function pause(
        string $id,
        Request $request,
        PauseEstablishmentAction $action,
    ): JsonResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:512'],
            'reopen_at' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $establishment = Establishment::query()->findOrFail($id);

        $paused = $action->execute(
            establishment: $establishment,
            actorId: (string) $request->user()?->getAuthIdentifier(),
            reason: $validated['reason'],
            reopenAt: isset($validated['reopen_at'])
                ? \Carbon\Carbon::parse($validated['reopen_at'])
                : null,
        );

        if (isset($validated['reopen_at'])) {
            $paused->reopen_at = \Carbon\Carbon::parse($validated['reopen_at']);
            $paused->save();
        }

        return response()->json([
            'data' => [
                'id' => $paused->id,
                'status' => $paused->status,
            ],
        ]);
    }
}
