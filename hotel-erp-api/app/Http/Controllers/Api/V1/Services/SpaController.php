<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Services;

use App\Domain\Services\Actions\CreateSpaBookingAction;
use App\Domain\Services\Actions\Inputs\CreateSpaBookingInput;
use App\Domain\Services\Models\SpaBooking;
use App\Domain\Services\Models\SpaPractitioner;
use App\Domain\Services\Models\SpaResource;
use App\Domain\Services\Models\SpaService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Services\CreateSpaBookingRequest;
use App\Http\Resources\SpaBookingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SpaController extends Controller
{
    public function listResources(Request $request): JsonResponse
    {
        $rows = SpaResource::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('is_active', true)
            ->cursorPaginate(50);
        return response()->json(['data' => $rows->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'kind' => $r->kind,
            'capacity' => $r->capacity,
            'is_active' => (bool) $r->is_active,
        ])->all()]);
    }

    public function listPractitioners(Request $request): JsonResponse
    {
        $rows = SpaPractitioner::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('is_active', true)
            ->cursorPaginate(50);
        return response()->json(['data' => $rows->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'role' => $r->role,
            'available_from' => $r->available_from,
            'available_until' => $r->available_until,
        ])->all()]);
    }

    public function listServices(Request $request): JsonResponse
    {
        $rows = SpaService::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('is_active', true)
            ->cursorPaginate(50);
        return response()->json(['data' => $rows->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'description' => $r->description,
            'duration_minutes' => (int) $r->duration_minutes,
            'resource_kind' => $r->resource_kind,
            'required_role' => $r->required_role,
            'price' => (string) $r->price,
            'tax_id' => $r->tax_id,
            'tax_rate' => (string) $r->tax_rate,
        ])->all()]);
    }

    public function listBookings(Request $request): JsonResponse
    {
        $rows = SpaBooking::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('practitioner_id'), fn ($q, $p) => $q->where('practitioner_id', $p))
            ->when($request->query('date'), fn ($q, $d) => $q->whereDate('scheduled_at', $d))
            ->orderBy('scheduled_at')
            ->cursorPaginate(50);
        return SpaBookingResource::collection($rows)->response();
    }

    public function createBooking(
        CreateSpaBookingRequest $request,
        CreateSpaBookingAction $action,
    ): JsonResponse {
        $booking = $action->execute(CreateSpaBookingInput::fromArray($request->validated()));
        return (new SpaBookingResource($booking))->response()->setStatusCode(201);
    }
}
