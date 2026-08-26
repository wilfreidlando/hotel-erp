<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reservation\Actions\CancelReservationAction;
use App\Domain\Reservation\Actions\ConfirmReservationAction;
use App\Domain\Reservation\Actions\CreateGroupReservationAction;
use App\Domain\Reservation\Actions\CreateReservationAction;
use App\Domain\Reservation\Actions\ExtendStayAction;
use App\Domain\Reservation\Actions\Inputs\CreateGroupReservationInput;
use App\Domain\Reservation\Actions\Inputs\CreateReservationInput;
use App\Domain\Reservation\Actions\MarkNoShowAction;
use App\Domain\Reservation\Actions\QuoteReservationAction;
use App\Domain\Reservation\Actions\Inputs\QuoteRequestInput;
use App\Domain\Reservation\Actions\ShortenStayAction;
use App\Domain\Reservation\Actions\TakeGuaranteeAction;
use App\Domain\Reservation\Actions\TransferRoomAction;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Reservation\CreateGroupReservationRequest;
use App\Http\Requests\Api\V1\Reservation\CreateReservationRequest;
use App\Http\Requests\Api\V1\Reservation\QuoteReservationRequest;
use App\Http\Requests\Api\V1\Reservation\UpdateReservationRequest;
use App\Http\Resources\Reservation\AvailabilityResource;
use App\Http\Resources\Reservation\QuoteResource;
use App\Http\Resources\Reservation\ReservationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reservation controller — thin orchestration only.
 *
 * All business rules live in `app/Domain/Reservation/Actions/`. The
 * controller validates the payload, builds the DTO, dispatches the
 * action and shapes the response envelope.
 */
final class ReservationController extends Controller
{
    public function __construct(
        private readonly CreateReservationAction $createAction,
        private readonly QuoteReservationAction $quoteAction,
    ) {}

    // ─── Collection ───────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 20);
        $query = Reservation::query()->with('lines');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($guestId = $request->query('guest_id')) {
            $query->where('guest_id', $guestId);
        }
        if ($from = $request->query('check_in_from')) {
            $query->where('check_in_date', '>=', $from);
        }
        if ($to = $request->query('check_in_to')) {
            $query->where('check_in_date', '<=', $to);
        }
        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search): void {
                $q->where('reference', 'ILIKE', '%'.$search.'%')
                    ->orWhere('guest_full_name', 'ILIKE', '%'.$search.'%')
                    ->orWhere('guest_email', 'ILIKE', '%'.$search.'%');
            });
        }

        $paginator = $query->orderByDesc('check_in_date')->paginate($perPage);

        return ReservationResource::collection($paginator)->response();
    }

    public function store(CreateReservationRequest $request): JsonResponse
    {
        $input = CreateReservationInput::fromRequest($request);
        $reservation = $this->createAction->execute($input);

        return (new ReservationResource($reservation->load('lines')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * POST /establishment/reservations/group — ADR-0063.
     * Crée une réservation mère + une réservation fille par chambre
     * demandée. Retourne la mère avec ses filles chargées.
     */
    public function storeGroup(
        CreateGroupReservationRequest $request,
        CreateGroupReservationAction $action,
    ): JsonResponse {
        $data = $request->validated();
        $data['created_by_user_id'] = (string) $request->user()?->getAuthIdentifier();

        $input = CreateGroupReservationInput::fromArray($data);
        $master = $action->execute($input);

        return (new ReservationResource($master->load('childReservations.lines')))
            ->response()
            ->setStatusCode(201);
    }

    // ─── Show ─────────────────────────────────────────────────────────────────

    public function show(string $id): JsonResponse
    {
        $reservation = Reservation::with(['lines', 'ratePlan', 'roomCategory'])->findOrFail($id);

        return (new ReservationResource($reservation))->response();
    }

    public function showByReference(string $reference): JsonResponse
    {
        $reservation = Reservation::query()
            ->where('reference', $reference)
            ->with('lines')
            ->firstOrFail();

        return (new ReservationResource($reservation))->response();
    }

    public function update(UpdateReservationRequest $request, string $id): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);
        $reservation->update($request->validated());

        return (new ReservationResource($reservation->fresh('lines')))->response();
    }

    // ─── State transitions ────────────────────────────────────────────────────

    public function confirm(string $id, ConfirmReservationAction $action): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);
        $updated = $action->execute($reservation, (string) request()->user()?->getAuthIdentifier());

        return (new ReservationResource($updated))->response();
    }

    public function cancel(Request $request, string $id, CancelReservationAction $action): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);
        $reason = $request->input('reason');
        $updated = $action->execute($reservation, (string) $request->user()?->getAuthIdentifier(), $reason);

        return (new ReservationResource($updated))->response();
    }

    public function markNoShow(Request $request, string $id, MarkNoShowAction $action): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);
        $reason = $request->input('reason');
        $updated = $action->execute($reservation, (string) $request->user()?->getAuthIdentifier(), $reason);

        return (new ReservationResource($updated))->response();
    }

    public function extend(Request $request, string $id, ExtendStayAction $action): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);
        // Sprint A3 — HOTFIX-CHECKLIST.md#c4.2.
        // Canonical field is `additional_nights` (the backend pushes
        // check_out_date forward by N nights). We accept either
        // `additional_nights` (preferred) or `new_check_out_date`
        // (legacy/awkward) for backward-compat. If the caller sent a
        // date string we compute the delta server-side.
        $additionalNights = $request->input('additional_nights');
        if ($additionalNights === null && $request->has('new_check_out_date')) {
            $newCheckout = \Carbon\CarbonImmutable::parse($request->input('new_check_out_date'));
            // Sans lien avec `NightCalculator` (audit du 21 août
            // 2026, chantier M9) : ce diff répond à une question
            // différente de « combien de nuitées comporte ce séjour »
            // (la règle heures-aware que porte `NightCalculator`,
            // déjà appliquée en aval par `ExtendStayAction::execute()`
            // pour recalculer `nights`/`total_amount` sur le SÉJOUR
            // COMPLET). Ici on traduit un champ client historique
            // (`new_check_out_date`, une date cible) vers le champ
            // canonique (`additional_nights`, un delta de JOURS
            // calendaires entre l'ancien et le nouveau départ) — un
            // simple décalage de date, pas une durée de séjour bornée
            // par des heures d'arrivée/départ. `ExtendStayAction`
            // applique `NightCalculator` une seule fois, correctement,
            // sur le résultat de ce décalage.
            //
            // Carbon's `diffInDays($a, $b)` returns the absolute
            // difference by default; passing `false` makes it
            // signed (positive if $a > $b, negative if $a < $b).
            // Since $newCheckout is the future and we want the
            // count of nights to ADD, we want abs($new - $current).
            $delta = (int) $reservation->check_out_date->diffInDays($newCheckout, true);
            $additionalNights = max(1, $delta);
        }
        $nights = max(1, (int) ($additionalNights ?? 1));
        $updated = $action->execute($reservation, $nights, (string) $request->user()?->getAuthIdentifier());

        return (new ReservationResource($updated))->response();
    }

    /**
     * POST /establishment/reservations/{id}/shorten — départ anticipé
     * décidé avant le check-out (« suspension », M6-É1/D-082).
     * Body: { fewer_nights }
     */
    public function shorten(Request $request, string $id, ShortenStayAction $action): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);
        $fewerNights = max(1, (int) ($request->input('fewer_nights') ?? 1));
        $updated = $action->execute($reservation, $fewerNights, (string) $request->user()?->getAuthIdentifier());

        return (new ReservationResource($updated))->response();
    }

    public function transfer(Request $request, string $id, TransferRoomAction $action): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);
        // Sprint A3 — HOTFIX-CHECKLIST.md#c4.1.
        // The frontend sends `to_room_id` (semantically clearer); the
        // legacy backend expected `new_room_id`. We accept both for
        // backward-compat and prefer `to_room_id`.
        $toRoomId = $request->input('to_room_id') ?? $request->input('new_room_id');
        if ($toRoomId === null || $toRoomId === '') {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'VALIDATION_FAILED',
                    'message' => 'The to_room_id field is required.',
                    'field' => 'to_room_id',
                ]],
                'meta' => [
                    'request_id' => $request->headers->get(
                        'X-Request-Id',
                        (string) \Illuminate\Support\Str::ulid(),
                    ),
                ],
            ], \Symfony\Component\HttpFoundation\Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $reason = $request->input('reason');
        $updated = $action->execute($reservation, (string) $toRoomId, (string) $request->user()?->getAuthIdentifier(), $reason);

        return (new ReservationResource($updated->load('lines')))->response();
    }

    public function takeGuarantee(Request $request, string $id, TakeGuaranteeAction $action): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);
        // Sprint A3 — HOTFIX-CHECKLIST.md#c4.3.
        // Canonical fields are `guarantee_type` (CARD/DEPOSIT/AGENCY)
        // and `guarantee_reference` (the opaque token / slip number).
        // For backward-compat we also accept `amount` + `provider_reference`
        // (legacy) — if those are sent without the canonical fields, we
        // synthesise a DEPOSIT kind with `provider_reference`.
        $type = $request->input('guarantee_type');
        $reference = $request->input('guarantee_reference');
        if ($type === null && $request->has('provider_reference')) {
            $type = TakeGuaranteeAction::TYPE_DEPOSIT;
            $reference = $request->input('provider_reference');
        }
        if ($type === null || $type === '') {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'VALIDATION_FAILED',
                    'message' => 'The guarantee_type field is required (CARD|DEPOSIT|AGENCY).',
                    'field' => 'guarantee_type',
                ]],
                'meta' => [
                    'request_id' => $request->headers->get(
                        'X-Request-Id',
                        (string) \Illuminate\Support\Str::ulid(),
                    ),
                ],
            ], \Symfony\Component\HttpFoundation\Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $updated = $action->execute(
            $reservation,
            (string) $type,
            $reference !== null ? (string) $reference : null,
            (string) $request->user()?->getAuthIdentifier(),
        );

        return (new ReservationResource($updated))->response();
    }

    // ─── Audit ────────────────────────────────────────────────────────────────

    /**
     * Read the audit log rows for this reservation. Delegates to the
     * global audit_logs table (ADR-0007) — append-only, never updated.
     */
    public function audit(Request $request, string $id): JsonResponse
    {
        $reservation = Reservation::findOrFail($id);
        $limit = (int) $request->query('limit', 50);

        $rows = DB::table('audit_logs')
            ->where('auditable_type', Reservation::class)
            ->where('auditable_id', $reservation->id)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return response()->json([
            'data' => $rows,
            'meta' => [
                'count' => $rows->count(),
            ],
        ]);
    }

    // ─── Quote & availability ─────────────────────────────────────────────────

    public function quote(QuoteReservationRequest $request): JsonResponse
    {
        $input = new QuoteRequestInput(
            rate_plan_id: (string) $request->validated('rate_plan_id'),
            room_category_id: (string) $request->validated('room_category_id'),
            check_in_date: \Carbon\CarbonImmutable::parse((string) $request->validated('check_in_date')),
            check_out_date: \Carbon\CarbonImmutable::parse((string) $request->validated('check_out_date')),
            adults: (int) $request->validated('adults', 1),
            children: (int) $request->validated('children', 0),
        );

        $result = $this->quoteAction->execute($input);

        return (new QuoteResource($result))->response();
    }

    /**
     * Count free rooms per category for the requested date range.
     *
     * "Free" = total physical rooms in category − rooms already
     * reserved (CONFIRMED/GUARANTEED/CHECKED_IN lines overlapping
     * the date range) − rooms blocked by maintenance (status in
     * BLOCKED/OOS/OOO).
     */
    public function availability(Request $request): JsonResponse
    {
        $request->validate([
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'room_category_id' => ['nullable', 'uuid'],
        ]);

        $checkIn = \Carbon\CarbonImmutable::parse((string) $request->query('check_in_date'));
        $checkOut = \Carbon\CarbonImmutable::parse((string) $request->query('check_out_date'));
        $categoryFilter = $request->query('room_category_id');

        $categories = RoomCategory::query()
            ->when($categoryFilter, fn ($q) => $q->where('id', $categoryFilter))
            ->get();

        $result = [];
        foreach ($categories as $category) {
            $total = Room::query()
                ->where('room_category_id', $category->id)
                ->count();

            $blocked = Room::query()
                ->where('room_category_id', $category->id)
                ->where(function ($q): void {
                    $q->whereIn('status', [
                        RoomStatus::BLOCKED->value,
                        RoomStatus::OUT_OF_SERVICE->value,
                        RoomStatus::OUT_OF_ORDER->value,
                    ]);
                })
                ->count();

            // Sold = lines that overlap the date range and whose
            // reservation holds the room. Chantier 24 — M9-É19 :
            // déléguée à Reservation::scopeHoldingRoom(), la même
            // source unique de statuts qu'utilise désormais
            // CheckReservationAvailabilityAction (qui fait autorité à
            // la création) — l'ancienne liste en dur ici (manquant
            // PENDING_REALLOCATION) pouvait afficher une chambre comme
            // vendable alors que la création l'aurait refusée.
            $sold = ReservationLine::query()
                ->where('room_category_id', $category->id)
                ->where('check_in_date', '<', $checkOut)
                ->where('check_out_date', '>', $checkIn)
                ->whereHas('reservation', function ($q): void {
                    $q->holdingRoom();
                })
                ->count();

            $result[] = [
                'room_category_id' => $category->id,
                'room_category_name' => $category->name,
                'total_rooms' => $total,
                'blocked_rooms' => $blocked,
                'sold' => $sold,
                'available' => max(0, $total - $blocked - $sold),
            ];
        }

        return (new AvailabilityResource($result))->response();
    }
}
