<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cash;

use App\Domain\Cash\Actions\DeclareCashCountAction;
use App\Domain\Cash\Actions\DeclareCashMovementAction;
use App\Domain\Cash\Actions\Inputs\DeclareCashCountInput;
use App\Domain\Cash\Models\CashSession;
use App\Domain\Settlement\Actions\ComputeRoundedChangeAction;
use App\Domain\Settlement\Exceptions\InactivePaymentMethodException;
use App\Domain\Settlement\Exceptions\UnresolvedSettlementTargetException;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Cash session workspace endpoints — thin HTTP layer.
 *
 * All business logic lives in the underlying Actions (declared via
 * constructor injection):
 *   - `DeclareCashCountAction` — M31-4 (comptage par coupure)
 *   - `DeclareCashMovementAction` — M31-5 (mouvements hors encaissement)
 *   - `ComputeRoundedChangeAction` — M31-8 / D-032 (rendu monnaie arrondi)
 *
 * The controller's only responsibilities are:
 *   - HTTP-layer input validation (`$request->validate(...)`)
 *   - actor identity resolution (`$request->user()->getAuthIdentifier()`)
 *   - status code selection (201 for create, 200 for read/compute)
 *   - error normalisation (422 for invalid currency / inactive PM)
 *
 * No business rule lives here. If you find yourself adding a `if`
 * on amounts, currencies, or thresholds, push it into an Action
 * instead — `.claude/rules/service.md`.
 *
 * Permissions (M6-C5): the write endpoints are gated by
 * `establishment.cashier.open_session`. The read endpoint and the
 * round-change calculator stay open to anyone in the establishment
 * scope — reading and computing change are not state-changing.
 */
final class CashSessionController extends Controller
{
    public function __construct(
        private readonly DeclareCashCountAction $declareCount,
        private readonly DeclareCashMovementAction $declareMovement,
        private readonly ComputeRoundedChangeAction $computeRoundedChange,
    ) {}

    public function show(string $id, Request $request, TenancyContext $tenancy): JsonResponse
    {
        $session = $this->findSessionInScope($id, $tenancy);

        return response()->json([
            'data' => [
                'id' => $session->id,
                'establishment_id' => $session->establishment_id,
                'status' => $session->status,
                'opened_at' => $session->opened_at,
                'closed_at' => $session->closed_at,
                'opening_float' => (float) $session->opening_float,
                'closing_theoretical' => (float) $session->closing_theoretical,
                'closing_actual' => (float) $session->closing_actual,
                'discrepancy' => (float) $session->discrepancy,
                'currency' => $session->establishment->currency ?? 'XAF',
                'rounding_adjustment_cents' => (int) $session->rounding_adjustment_cents,
                'denominations' => $session->denominations()->get()->map(fn ($d) => [
                    'id' => $d->id,
                    'denomination_value' => (float) $d->denomination_value,
                    'count' => (int) $d->count,
                    'subtotal' => (float) $d->denomination_value * (int) $d->count,
                ])->all(),
                'movements' => $session->movements()->get()->map(fn ($m) => [
                    'id' => $m->id,
                    'direction' => $m->direction,
                    'kind' => $m->kind,
                    'amount' => (float) $m->amount,
                    'reason' => $m->reason,
                    'declared_at' => $m->declared_at,
                    'declared_by_user_id' => $m->declared_by_user_id,
                ])->all(),
            ],
        ]);
    }

    public function declareCounts(string $id, Request $request, TenancyContext $tenancy): JsonResponse
    {
        $session = $this->findSessionInScope($id, $tenancy);
        $validated = $request->validate([
            'counts' => ['required', 'array', 'min:1'],
            'counts.*.denomination_value' => ['required', 'numeric', 'min:0'],
            'counts.*.count' => ['required', 'integer', 'min:0'],
            'counts.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $session = $this->declareCount->execute(
            new DeclareCashCountInput(
                session_id: $session->id,
                counts: $validated['counts'],
            ),
            (string) $request->user()?->getAuthIdentifier(),
        );

        return response()->json([
            'data' => [
                'id' => $session->id,
                'counted_total' => $session->denominations()->get()->reduce(
                    fn ($carry, $d) => $carry + ((float) $d->denomination_value * (int) $d->count),
                    0.0,
                ),
            ],
        ])->setStatusCode(201);
    }

    public function declareMovement(string $id, Request $request, TenancyContext $tenancy): JsonResponse
    {
        $session = $this->findSessionInScope($id, $tenancy);
        $validated = $request->validate([
            'direction' => ['required', 'string', 'in:IN,OUT'],
            'kind' => ['required', 'string', 'in:TOPUP,WITHDRAWAL,SAFE_DROP,SAFE_PICKUP,ADJUSTMENT'],
            'currency' => ['required', 'string', 'size:3'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $movement = $this->declareMovement->execute(
            sessionId: $session->id,
            input: $validated,
            actorUserId: (string) $request->user()?->getAuthIdentifier(),
        );

        return response()->json([
            'data' => [
                'id' => $movement->id,
                'direction' => $movement->direction,
                'kind' => $movement->kind,
                'amount' => (float) $movement->amount,
                'currency' => $movement->currency,
                'declared_at' => $movement->declared_at,
            ],
        ])->setStatusCode(201);
    }

    public function roundChange(string $id, Request $request, TenancyContext $tenancy): JsonResponse
    {
        $session = $this->findSessionInScope($id, $tenancy);
        $validated = $request->validate([
            'exact_total' => ['required', 'numeric', 'min:0'],
            'amount_tendered' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        $currencyCode = $validated['currency']
            ?? ($session->establishment->currency ?? 'XAF');

        try {
            $result = $this->computeRoundedChange->execute(
                establishmentId: $session->establishment_id,
                currencyCode: $currencyCode,
                exactTotal: (float) $validated['exact_total'],
                amountTendered: (float) $validated['amount_tendered'],
            );
        } catch (UnresolvedSettlementTargetException|InactivePaymentMethodException $e) {
            // D-080 §"Devise" — unrecognised ISO code or inactive
            // payment method. Pass-through as 422 for the client to
            // surface the configuration issue.
            abort(422, $e->getMessage());
        }

        return response()->json(['data' => $result]);
    }

    private function findSessionInScope(string $id, TenancyContext $tenancy): CashSession
    {
        $session = CashSession::find($id);
        if ($session === null) {
            abort(404, "Cash session {$id} not found.");
        }

        $current = $tenancy->currentEstablishmentId();
        if ($current !== null && $current !== $session->establishment_id) {
            abort(403, "Cash session belongs to another establishment.");
        }

        return $session;
    }
}
