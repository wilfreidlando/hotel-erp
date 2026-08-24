<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Guest;

use App\Domain\Guest\Actions\BlacklistGuestAction;
use App\Domain\Guest\Actions\CreateGuestAction;
use App\Domain\Guest\Actions\GetGuestListAction;
use App\Domain\Guest\Actions\Inputs\CreateGuestInput;
use App\Domain\Guest\Actions\LiftGuestBlacklistAction;
use App\Domain\Guest\Models\Guest;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Guest\CreateGuestRequest;
use App\Http\Resources\GuestResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GuestController extends Controller
{
    public function index(Request $request, GetGuestListAction $action): JsonResponse
    {
        $filters = [
            'search' => $request->query('search'),
            'blacklisted' => $request->query('blacklisted'),
            'vip' => $request->query('vip'),
        ];
        $perPage = (int) $request->query('per_page', 20);

        return GuestResource::collection($action->execute($filters, $perPage))->response();
    }

    public function search(Request $request): JsonResponse
    {
        $q = Guest::query()
            ->with('blacklists')
            ->when($request->query('email'), fn ($qb, $e) => $qb->where('email', 'ILIKE', '%' . $e . '%'))
            ->when($request->query('phone'), fn ($qb, $p) => $qb->where('phone', 'LIKE', '%' . $p . '%'))
            ->when($request->query('last_name'), fn ($qb, $l) => $qb->where('last_name', 'ILIKE', $l . '%'))
            ->orderBy('last_name')
            ->limit(20);
        return GuestResource::collection($q->get())->response();
    }

    public function show(string $id): JsonResponse
    {
        return (new GuestResource(Guest::with('blacklists')->findOrFail($id)))->response();
    }

    public function create(CreateGuestRequest $request, CreateGuestAction $action): JsonResponse
    {
        $guest = $action->execute(CreateGuestInput::fromArray($request->validated()));
        return (new GuestResource($guest))->response()->setStatusCode(201);
    }

    public function blacklist(string $id, Request $request, BlacklistGuestAction $action): JsonResponse
    {
        $guest = $action->execute(
            $id,
            (string) $request->input('reason'),
            $request->user()->getAuthIdentifier(),
        );
        return (new GuestResource($guest))->response();
    }

    public function liftBlacklist(string $id, Request $request, LiftGuestBlacklistAction $action): JsonResponse
    {
        $guest = $action->execute(
            $id,
            (string) $request->input('reason'),
            (string) $request->user()->getAuthIdentifier(),
        );
        return (new GuestResource($guest))->response();
    }
}
